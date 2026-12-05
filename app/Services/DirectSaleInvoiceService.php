<?php

namespace App\Services;

use App\Models\DirectSaleOrder;
use App\Models\DirectSalePayment;
use App\Models\GstInvoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DirectSaleInvoiceService
{
    public function generateInvoice(DirectSaleOrder $order, DirectSalePayment $payment): ?GstInvoice
    {
        // Prevent duplicate invoices
        $existing = GstInvoice::where('direct_sale_order_id', $order->id)->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($order, $payment) {
            $order->load(['customer.customerDetail', 'product']);
            $customer = $order->customer;

            $invoiceNumber = $this->generateInvoiceNumber();
            $verificationToken = Str::random(32);

            $billingAddressParts = array_filter([
                $customer->customerDetail->address ?? null,
                $customer->customerDetail->city ?? null,
                $customer->customerDetail->state ?? null,
                $customer->customerDetail->pincode ?? null,
                $customer->customerDetail->country ?? null,
            ]);
            $billingAddress = implode(', ', $billingAddressParts) ?: 'N/A';

            $goldValue = (float) $order->locked_gold_value;
            $makingCharge = (float) $order->making_charge_amount;
            $storageCharge = (float) $order->storage_charge_amount;
            $gstOnGoldPercent = (float) $order->gst_on_gold_percent;
            $gstOnGoldAmount = (float) $order->gst_on_gold_amount;
            $gstOnChargesPercent = (float) $order->gst_on_charges_percent;
            $gstOnChargesAmount = (float) $order->gst_on_charges_amount;

            $subtotal = round($goldValue + $makingCharge + $storageCharge, 2);
            $grandTotal = (float) $order->grand_total;

            // CGST/SGST vs IGST
            $companyState = strtolower(trim(config('app.company_state', 'Maharashtra')));
            $customerState = strtolower(trim($customer->customerDetail->state ?? ''));

            $totalTaxAmount = $gstOnGoldAmount + $gstOnChargesAmount;
            $effectiveTaxPercent = $subtotal > 0 ? round(($totalTaxAmount / $subtotal) * 100, 2) : 0.00;

            $cgstPercent = $cgstAmount = $sgstPercent = $sgstAmount = $igstPercent = $igstAmount = 0.00;

            if (empty($customerState) || $customerState === $companyState) {
                $cgstPercent = round($effectiveTaxPercent / 2, 2);
                $cgstAmount = round($totalTaxAmount / 2, 2);
                $sgstPercent = $cgstPercent;
                $sgstAmount = $totalTaxAmount - $cgstAmount;
            } else {
                $igstPercent = $effectiveTaxPercent;
                $igstAmount = $totalTaxAmount;
            }

            $invoice = GstInvoice::create([
                'invoice_number' => $invoiceNumber,
                'booking_id' => null,
                'payment_id' => null,
                'direct_sale_order_id' => $order->id,
                'direct_sale_payment_id' => $payment->id,
                'customer_id' => $customer->id,
                'invoice_date' => now(),
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => $customer->customerDetail->phone_number ?? $customer->phone ?? 'N/A',
                'billing_address' => $billingAddress,
                'product_name' => $order->product->name ?? 'Gold Product',
                'gold_weight' => (float) $order->gold_weight,
                'gold_purity' => (float) $order->gold_purity,
                'locked_gold_price' => (float) $order->locked_price_per_gram,
                'gold_value' => $goldValue,
                'gst_on_gold_percent' => $gstOnGoldPercent,
                'gst_on_gold_amount' => $gstOnGoldAmount,
                'finance_charge' => $makingCharge,
                'storage_charge' => $storageCharge,
                'gst_on_charges_percent' => $gstOnChargesPercent,
                'gst_on_charges_amount' => $gstOnChargesAmount,
                'subtotal' => $subtotal,
                'grand_total' => $grandTotal,
                'payment_received' => $grandTotal,
                'balance_amount' => 0.00,
                'cgst_percent' => $cgstPercent,
                'cgst_amount' => $cgstAmount,
                'sgst_percent' => $sgstPercent,
                'sgst_amount' => $sgstAmount,
                'igst_percent' => $igstPercent,
                'igst_amount' => $igstAmount,
                'invoice_status' => 'Generated',
                'verification_token' => $verificationToken,
                'created_by_id' => Auth::id() ?? $order->created_by_id,
            ]);

            // QR and PDF generation (graceful failures — don't block confirmation)
            try {
                $qrPath = $this->generateInvoiceQrCode($invoice);
                $invoice->qr_code = $qrPath;
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("DirectSale QR generation failed for invoice {$invoiceNumber}: " . $e->getMessage());
            }

            try {
                $pdfPath = $this->generateInvoicePdf($invoice);
                $invoice->pdf_path = $pdfPath;
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("DirectSale PDF generation failed for invoice {$invoiceNumber}: " . $e->getMessage());
            }

            $invoice->save();

            return $invoice;
        });
    }

    public function generateInvoiceNumber(): string
    {
        $year = now()->format('y');
        $prefix = 'DSI' . $year;

        $latest = GstInvoice::withTrashed()
            ->where('invoice_number', 'like', $prefix . '%')
            ->latest('id')
            ->first();

        if (!$latest) {
            return $prefix . '000001';
        }

        $lastNumber = substr($latest->invoice_number, 5);
        $nextNumber = str_pad((int) $lastNumber + 1, 6, '0', STR_PAD_LEFT);

        return $prefix . $nextNumber;
    }

    protected function generateInvoiceQrCode(GstInvoice $invoice): ?string
    {
        if (!class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
            return null;
        }

        $verifyUrl = url('/verify-invoice/' . $invoice->verification_token);
        $qrContent = QrCode::format('png')->size(200)->generate($verifyUrl);

        $path = 'invoices/qrcodes/ds_invoice_' . $invoice->id . '_' . $invoice->verification_token . '.png';
        Storage::disk('public')->put($path, $qrContent);

        return $path;
    }

    protected function generateInvoicePdf(GstInvoice $invoice): ?string
    {
        if (!class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return null;
        }

        $pdf = Pdf::loadView('customer.certificates.direct-sale-invoice', ['invoice' => $invoice])
            ->setPaper('A4', 'portrait');

        $filename = 'ds_invoice_' . $invoice->invoice_number . '.pdf';
        $path = 'invoices/' . $filename;
        Storage::disk('public')->put($path, $pdf->output());

        return $path;
    }
}
