<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BookingEmiSchedule;
use App\Models\BookingPayment;
use App\Models\CustomerReferral;
use App\Models\DirectSaleOrder;
use App\Models\GoldBooking;
use App\Models\GstInvoice;
use App\Models\PaymentTransaction;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentProcessingService
{
    public function __construct(
        protected BookingService $bookingService,
        protected PaymentService $paymentService,
        protected InvoiceService $invoiceService,
        protected DirectSaleOrderService $directSaleOrderService,
        protected DirectSaleInvoiceService $directSaleInvoiceService
    ) {}

    public function confirmBookingPayment(PaymentTransaction $transaction, array $verification): PaymentTransaction
    {
        if ($transaction->payment_type === 'direct_sale') {
            return $this->confirmDirectSalePayment($transaction, $verification);
        }

        if ($transaction->payment_type === 'emi') {
            return $this->confirmEmiPayment($transaction, $verification);
        }

        return DB::transaction(function () use ($transaction, $verification) {
            $transaction = PaymentTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transaction->isSuccessful()) {
                return $transaction;
            }

            $booking = GoldBooking::query()
                ->whereKey($transaction->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $verification['success']) {
                $this->markFailed($transaction, $verification);

                return $transaction;
            }

            $payment = $verification['payment'] ?? [];
            $transaction->update([
                'gateway_payment_id' => $payment['cf_payment_id'] ?? $payment['payment_id'] ?? $transaction->gateway_payment_id,
                'gateway_reference' => $payment['bank_reference'] ?? $payment['auth_id'] ?? $transaction->gateway_reference,
                'payment_status' => 'Success',
                'gateway_response' => $verification,
                'failure_reason' => null,
                'verified_at' => now(),
                'paid_at' => now(),
                'updated_by_id' => auth()->id(),
            ]);

            if (str_starts_with((string) $booking->booking_number, 'DRAFT-')) {
                $booking->booking_number = $this->bookingService->generateBookingNumber();
            }

            if ($booking->status === 'Draft') {
                $booking->status = 'Booked';
                $booking->booking_date = now();
                $booking->status_change_remarks = 'Confirmed after Cashfree payment verification.';
                $booking->save();

                if ($booking->referral_code) {
                    $this->processReferralOnBookingConfirmation($booking);
                }
            }

            if (! $booking->certificate()->exists()) {
                $this->bookingService->generateCertificate($booking);
            }

            if (! BookingEmiSchedule::where('booking_id', $booking->id)->exists()) {
                $this->paymentService->generateScheduleForBooking($booking);
            }

            if (! BookingPayment::where('booking_id', $booking->id)->where('status', 'Paid')->exists()) {
                $this->paymentService->processFirstEmiPayment($booking, [
                    'payment_mode' => 'Online Gateway',
                    'transaction_reference' => $transaction->gateway_payment_id ?: $transaction->gateway_order_id,
                    'remarks' => "First EMI paid through {$transaction->gateway} transaction {$transaction->transaction_number}.",
                    'payment_date' => $transaction->paid_at ?: now(),
                ]);
            }

            if (! GstInvoice::where('booking_id', $booking->id)->exists()) {
                $receipt = BookingPayment::where('booking_id', $booking->id)
                    ->where('status', 'Paid')
                    ->latest('payment_date')
                    ->first();

                if ($receipt) {
                    $this->invoiceService->generateInvoice($receipt);
                }
            }

            $this->log('booking_payment_success', "Payment {$transaction->transaction_number} verified and booking {$booking->booking_number} confirmed.", $booking->id, $transaction->customer_id);
            $this->log('booking_confirmed', "Booking {$booking->booking_number} confirmed after successful payment.", $booking->id, $transaction->customer_id);

            return $transaction->refresh();
        });
    }

    public function confirmEmiPayment(PaymentTransaction $transaction, array $verification): PaymentTransaction
    {
        return DB::transaction(function () use ($transaction, $verification) {
            $transaction = PaymentTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transaction->isSuccessful()) {
                return $transaction;
            }

            $schedule = BookingEmiSchedule::query()
                ->whereKey($transaction->emi_schedule_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($schedule->status === 'Paid') {
                $transaction->update([
                    'payment_status' => 'Cancelled',
                    'link_status' => 'Cancelled',
                    'failure_reason' => 'EMI installment was already paid.',
                    'verified_at' => now(),
                ]);

                return $transaction->refresh();
            }

            if (! $verification['success']) {
                $this->markFailed($transaction, $verification);

                return $transaction->refresh();
            }

            $booking = $schedule->booking()->lockForUpdate()->firstOrFail();
            $payment = $verification['payment'] ?? [];

            $transaction->update([
                'gateway_payment_id' => $payment['cf_payment_id'] ?? $payment['payment_id'] ?? $transaction->gateway_payment_id,
                'gateway_reference' => $payment['bank_reference'] ?? $payment['auth_id'] ?? $transaction->gateway_reference,
                'payment_status' => 'Success',
                'link_status' => 'Paid',
                'gateway_response' => $verification,
                'failure_reason' => null,
                'verified_at' => now(),
                'paid_at' => now(),
                'updated_by_id' => auth()->id(),
            ]);

            $receipt = BookingPayment::where('booking_id', $booking->id)
                ->where('emi_schedule_id', $schedule->id)
                ->where('status', 'Paid')
                ->first();

            if (! $receipt) {
                $receipt = $this->paymentService->collectPayment($booking, $schedule, [
                    'payment_mode' => 'Online Gateway',
                    'transaction_reference' => $transaction->gateway_payment_id ?: $transaction->gateway_order_id,
                    'remarks' => "EMI paid through {$transaction->gateway} transaction {$transaction->transaction_number}.",
                    'payment_date' => $transaction->paid_at ?: now(),
                ]);
            }

            if (! GstInvoice::where('payment_id', $receipt->id)->exists()) {
                $this->invoiceService->generateInvoice($receipt);
            }

            $this->log('emi_payment_success', "EMI #{$schedule->installment_number} payment {$transaction->transaction_number} verified.", $booking->id, $transaction->customer_id);
            $this->log('emi_paid', "EMI #{$schedule->installment_number} marked paid for booking {$booking->booking_number}.", $booking->id, $transaction->customer_id);
            $this->log('outstanding_updated', "Outstanding updated after EMI #{$schedule->installment_number} payment.", $booking->id, $transaction->customer_id);

            return $transaction->refresh();
        });
    }

    public function confirmDirectSalePayment(PaymentTransaction $transaction, array $verification): PaymentTransaction
    {
        return DB::transaction(function () use ($transaction, $verification) {
            $transaction = PaymentTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transaction->isSuccessful()) {
                return $transaction;
            }

            $order = DirectSaleOrder::query()
                ->whereKey($transaction->direct_sale_order_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->isPaid()) {
                return $transaction;
            }

            if (! $verification['success']) {
                $this->markFailed($transaction, $verification);

                return $transaction->refresh();
            }

            $payment = $verification['payment'] ?? [];
            $transaction->update([
                'gateway_payment_id' => $payment['cf_payment_id'] ?? $payment['payment_id'] ?? $transaction->gateway_payment_id,
                'gateway_reference' => $payment['bank_reference'] ?? $payment['auth_id'] ?? $transaction->gateway_reference,
                'payment_status' => 'Success',
                'gateway_response' => $verification,
                'failure_reason' => null,
                'verified_at' => now(),
                'paid_at' => now(),
                'updated_by_id' => auth()->id(),
            ]);

            $directSalePayment = $this->directSaleOrderService->confirmOrder($order, $transaction);

            if (! GstInvoice::where('direct_sale_order_id', $order->id)->exists()) {
                $this->directSaleInvoiceService->generateInvoice($order, $directSalePayment);
            }

            $this->log('direct_sale_payment_success', "Direct sale payment {$transaction->transaction_number} verified. Order {$order->order_number} confirmed.", $order->id, $transaction->customer_id);

            return $transaction->refresh();
        });
    }

    public function markFailed(PaymentTransaction $transaction, array $verification): PaymentTransaction
    {
        $transaction->update([
            'payment_status' => 'Failed',
            'link_status' => $transaction->payment_type === 'emi' ? 'Failed' : $transaction->link_status,
            'gateway_response' => $verification,
            'failure_reason' => $verification['status'] ?? 'Payment verification failed',
            'verified_at' => now(),
            'updated_by_id' => auth()->id(),
        ]);

        $this->log('booking_payment_failed', "Payment {$transaction->transaction_number} failed gateway verification.", $transaction->booking_id, $transaction->customer_id);

        return $transaction->refresh();
    }

    public function recordWebhook(PaymentTransaction $transaction, array $payload): PaymentTransaction
    {
        if ($transaction->webhook_processed_at && in_array($transaction->payment_status, ['Success', 'Failed', 'Cancelled'], true)) {
            return $transaction;
        }

        $transaction->update([
            'webhook_payload' => $payload,
            'webhook_processed_at' => now(),
        ]);

        $this->log('cashfree_webhook_received', "Cashfree webhook received for {$transaction->transaction_number}.", $transaction->booking_id, $transaction->customer_id);

        return $transaction->refresh();
    }

    protected function log(string $action, string $description, ?int $recordId, ?int $userId): void
    {
        ActivityLog::create([
            'module_name' => 'gold_booking',
            'record_id' => $recordId ?: 0,
            'action_type' => $action,
            'description' => $description,
            'created_by_id' => $userId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    protected function processReferralOnBookingConfirmation(GoldBooking $booking): void
    {
        try {
            $referrer = User::where('referral_code', $booking->referral_code)->first();
            if ($referrer) {
                // Double check to prevent duplicate referral records
                $exists = CustomerReferral::where('customer_id', $booking->customer_id)->exists();
                if (! $exists) {
                    $rate = (float) SystemSetting::get('referral_cashback_rate', 500.00);
                    $cashback = (float) $booking->gold_weight * $rate;
                    $isStaff = $referrer->isStaffOrAdmin();

                    CustomerReferral::create([
                        'staff_id' => $isStaff ? $referrer->id : null,
                        'referrer_id' => $referrer->id,
                        'referrer_type' => $isStaff ? 'staff' : 'customer',
                        'customer_id' => $booking->customer_id,
                        'referral_code' => $booking->referral_code,
                        'referred_at' => now(),
                        'booking_id' => $booking->id,
                        'gold_weight' => $booking->gold_weight,
                        'cashback_rate' => $rate,
                        'cashback_amount' => $cashback,
                        'status' => 'Pending',
                    ]);

                    // Log activity
                    ActivityLog::create([
                        'module_name' => 'referral',
                        'record_id' => $booking->id,
                        'action_type' => 'referral_created',
                        'description' => "Referral created for Booking {$booking->booking_number}. Referrer: {$referrer->name}, Cashback: ₹{$cashback}",
                        'created_by_id' => $booking->customer_id,
                        'ip_address' => request()->ip(),
                        'user_agent' => request()->userAgent(),
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error("Failed to process referral for booking {$booking->id}: ".$e->getMessage());
        }
    }
}
