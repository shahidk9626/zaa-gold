<?php

namespace App\Services;

use App\Models\GoldPrice;
use App\Models\Product;

class DirectSalePricingService
{
    /**
     * Calculate the full price breakdown for a ready_to_sell product.
     * Uses the same calculation sequence as EmiCalculationService::calculatePriceSheet.
     */
    public function calculatePriceSheet(Product $product, GoldPrice $goldPrice): array
    {
        $is22k = strtoupper($product->gold_type) === '22K';
        $ratePerGram = $is22k ? (float) $goldPrice->price_22k : (float) $goldPrice->price_24k;
        $weight = (float) $product->weight_in_grams;

        // 1. Gold Value
        $goldValue = round($weight * $ratePerGram, 2);

        // 2. GST on Gold
        $gstOnGoldPercent = 0.00;
        $gstOnGold = 0.00;
        if ($product->gst_on_gold_enabled) {
            $gstOnGoldPercent = (float) ($product->gst_on_gold_percent ?? 3.00);
            $gstOnGold = round($goldValue * ($gstOnGoldPercent / 100), 2);
        }

        // 3. Making Charge (analogous to finance_charge in EMI)
        $makingChargePercent = 0.00;
        $makingCharge = 0.00;
        if ($product->making_charge_enabled) {
            $type = strtolower($product->making_charge_type ?? 'percentage');
            $value = (float) ($product->making_charge_value ?? 0);
            if ($type === 'percentage') {
                $makingChargePercent = $value;
                $makingCharge = round($goldValue * ($value / 100), 2);
            } else {
                $makingCharge = round($value, 2);
            }
        }

        // 4. Storage Charge
        $storageChargePercent = 0.00;
        $storageCharge = 0.00;
        if ($product->storage_charge_enabled) {
            $type = strtolower($product->storage_charge_type ?? 'percentage');
            $value = (float) ($product->storage_charge_value ?? 0);
            if ($type === 'percentage') {
                $storageChargePercent = $value;
                $storageCharge = round($goldValue * ($value / 100), 2);
            } else {
                $storageCharge = round($value, 2);
            }
        }

        // 5. Total Charges
        $totalCharges = round($makingCharge + $storageCharge, 2);

        // 6. GST on Charges
        $gstOnChargesPercent = 0.00;
        $gstOnCharges = 0.00;
        if ($product->gst_on_charges_enabled && $totalCharges > 0) {
            $gstOnChargesPercent = (float) ($product->gst_on_charges_percent ?? 18.00);
            $gstOnCharges = round($totalCharges * ($gstOnChargesPercent / 100), 2);
        }

        // 7. Grand Total
        $grandTotal = round($goldValue + $gstOnGold + $totalCharges + $gstOnCharges, 2);

        return [
            'rate_per_gram' => $ratePerGram,
            'gold_value' => $goldValue,
            'gst_on_gold_percent' => $gstOnGoldPercent,
            'gst_on_gold' => $gstOnGold,
            'making_charge_percent' => $makingChargePercent,
            'making_charge' => $makingCharge,
            'storage_charge_percent' => $storageChargePercent,
            'storage_charge' => $storageCharge,
            'total_charges' => $totalCharges,
            'gst_on_charges_percent' => $gstOnChargesPercent,
            'gst_on_charges' => $gstOnCharges,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * Get the latest active gold price or fall back to any available.
     */
    public function getLatestGoldPrice(): ?GoldPrice
    {
        return GoldPrice::where('status', 'active')->latest('effective_date')->first()
            ?? GoldPrice::latest('effective_date')->first();
    }
}
