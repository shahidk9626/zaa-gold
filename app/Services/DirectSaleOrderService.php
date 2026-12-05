<?php

namespace App\Services;

use App\Models\DirectSaleOrder;
use App\Models\DirectSalePayment;
use App\Models\GoldPrice;
use App\Models\Product;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DirectSaleOrderService
{
    public function __construct(
        protected DirectSalePricingService $pricingService,
        protected CashfreeService $cashfreeService
    ) {
    }

    public function generateOrderNumber(): string
    {
        $year = now()->format('y');
        $prefix = 'ZS' . $year;

        $latest = DirectSaleOrder::withTrashed()
            ->where('order_number', 'like', $prefix . '%')
            ->latest('id')
            ->first();

        if (!$latest) {
            return $prefix . '000001';
        }

        $lastNumber = substr($latest->order_number, 4);
        $nextNumber = str_pad((int) $lastNumber + 1, 6, '0', STR_PAD_LEFT);

        return $prefix . $nextNumber;
    }

    public function generateDraftOrderNumber(): string
    {
        do {
            $ref = 'DSDRAFT-' . now()->format('ymdHis') . '-' . strtoupper(Str::random(4));
        } while (DirectSaleOrder::withTrashed()->where('order_number', $ref)->exists());

        return $ref;
    }

    public function generateReceiptNumber(): string
    {
        $year = now()->format('y');
        $prefix = 'DSR' . $year;

        $latest = DirectSalePayment::where('receipt_number', 'like', $prefix . '%')
            ->latest('id')
            ->first();

        if (!$latest) {
            return $prefix . '000001';
        }

        $lastNumber = substr($latest->receipt_number, 5);
        $nextNumber = str_pad((int) $lastNumber + 1, 6, '0', STR_PAD_LEFT);

        return $prefix . $nextNumber;
    }

    public function generateGatewayOrderId(): string
    {
        do {
            $orderId = 'CFDS' . now()->format('ymdHis') . strtoupper(Str::random(6));
        } while (PaymentTransaction::where('gateway_order_id', $orderId)->exists());

        return $orderId;
    }

    /**
     * Create a draft Direct Sale Order and a Cashfree PaymentTransaction.
     * Returns the PaymentTransaction.
     */
    public function initiateOrder(Product $product, int $customerId): PaymentTransaction
    {
        return DB::transaction(function () use ($product, $customerId) {
            $goldPrice = $this->pricingService->getLatestGoldPrice();

            if (!$goldPrice) {
                throw new \RuntimeException('Gold price is not available. Please try again later.');
            }

            $sheet = $this->pricingService->calculatePriceSheet($product, $goldPrice);

            $order = DirectSaleOrder::create([
                'order_number' => $this->generateDraftOrderNumber(),
                'customer_id' => $customerId,
                'product_id' => $product->id,
                'gold_price_id' => $goldPrice->id,
                'gold_weight' => $product->weight_in_grams,
                'gold_purity' => $product->purity,
                'gold_type' => $product->gold_type,
                'locked_price_per_gram' => $sheet['rate_per_gram'],
                'locked_gold_value' => $sheet['gold_value'],
                'gst_on_gold_percent' => $sheet['gst_on_gold_percent'],
                'gst_on_gold_amount' => $sheet['gst_on_gold'],
                'making_charge_percent' => $sheet['making_charge_percent'],
                'making_charge_amount' => $sheet['making_charge'],
                'storage_charge_percent' => $sheet['storage_charge_percent'],
                'storage_charge_amount' => $sheet['storage_charge'],
                'gst_on_charges_percent' => $sheet['gst_on_charges_percent'],
                'gst_on_charges_amount' => $sheet['gst_on_charges'],
                'grand_total' => $sheet['grand_total'],
                'order_status' => 'Pending',
                'payment_status' => 'Pending',
            ]);

            $transactionNumber = 'TXN-DS-' . now()->format('ymdHis') . '-' . strtoupper(Str::random(6));
            $gatewayOrderId = $this->generateGatewayOrderId();

            $transaction = PaymentTransaction::create([
                'transaction_number' => $transactionNumber,
                'direct_sale_order_id' => $order->id,
                'customer_id' => $customerId,
                'payment_type' => 'direct_sale',
                'gateway' => 'cashfree',
                'gateway_order_id' => $gatewayOrderId,
                'payment_token' => Str::uuid()->toString(),
                'amount' => $sheet['grand_total'],
                'currency' => 'INR',
                'payment_status' => 'Pending',
                'generated_at' => now(),
                'expires_at' => now()->addMinutes(30),
            ]);

            // Create Cashfree payment session
            $customer = \App\Models\User::with('customerDetail')->find($customerId);
            $mobile = $customer->customerDetail->phone_number
                ?? $customer->phone
                ?? $customer->whatsapp_number
                ?? '9999999999';

            $payload = [
                'order_id' => $gatewayOrderId,
                'order_amount' => (float) $sheet['grand_total'],
                'order_currency' => 'INR',
                'order_note' => "Payment for {$product->name} (Order: {$order->order_number})",
                'customer_details' => [
                    'customer_id' => (string) $customerId,
                    'customer_name' => $customer->name ?? 'Customer',
                    'customer_email' => $customer->email ?? '',
                    'customer_phone' => preg_replace('/\D+/', '', $mobile) ?: '9999999999',
                ],
                'order_meta' => [
                    'return_url' => route('customer.direct-sale.callback', ['transaction' => $transaction->id], true) . '?order_id={order_id}',
                    'notify_url' => route('payments.cashfree.webhook', [], true),
                ],
                'order_tags' => [
                    'payment_type' => 'direct_sale',
                    'direct_sale_order_id' => (string) $order->id,
                    'transaction_number' => $transactionNumber,
                ],
            ];

            $sessionData = $this->cashfreeService->createPaymentSession($transaction, $payload);

            $transaction->update([
                'payment_token' => $sessionData['payment_session_id'] ?? $transaction->payment_token,
                'gateway_request' => $payload,
                'gateway_response' => $sessionData,
            ]);

            return $transaction->refresh();
        });
    }

    /**
     * Confirm a paid Direct Sale Order: generate receipt and finalize order.
     */
    public function confirmOrder(DirectSaleOrder $order, PaymentTransaction $transaction): DirectSalePayment
    {
        $payment = DirectSalePayment::create([
            'receipt_number' => $this->generateReceiptNumber(),
            'direct_sale_order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'amount_paid' => $transaction->amount,
            'payment_mode' => 'Online Gateway',
            'transaction_reference' => $transaction->gateway_payment_id ?: $transaction->gateway_order_id,
            'status' => 'Paid',
            'payment_date' => $transaction->paid_at ?? now(),
            'remarks' => "Paid via {$transaction->gateway} transaction {$transaction->transaction_number}.",
        ]);

        // Assign real order number if still on draft
        if (str_starts_with($order->order_number, 'DSDRAFT-')) {
            $order->order_number = $this->generateOrderNumber();
        }

        $order->order_status = 'Confirmed';
        $order->payment_status = 'Paid';
        $order->order_date = now();
        $order->save();

        return $payment;
    }
}
