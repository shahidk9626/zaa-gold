<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $productId = $this->route('id');

        return [
            'product_type' => 'required|string|in:emi,ready_to_sell',
            'name' => 'required|string|max:255|unique:products,name,' . $productId,
            'sku' => 'required|string|max:255|unique:products,sku,' . $productId,
            'gold_type' => 'required|string|in:24K,22K',
            'weight_in_grams' => 'required|numeric|min:0',
            'purity' => 'required|numeric|min:0|max:999.99',
            'category' => 'required|string',
            'description' => 'nullable|string',
            'display_order' => 'nullable|integer',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'gallery_images' => 'nullable|array',
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'status' => 'required|string|in:active,inactive',
            // Ready-to-sell charge config
            'gst_on_gold_enabled' => 'nullable|boolean',
            'gst_on_gold_percent' => 'nullable|numeric|min:0|max:100',
            'making_charge_enabled' => 'nullable|boolean',
            'making_charge_type' => 'nullable|string|in:percentage,fixed',
            'making_charge_value' => 'nullable|numeric|min:0',
            'storage_charge_enabled' => 'nullable|boolean',
            'storage_charge_type' => 'nullable|string|in:percentage,fixed',
            'storage_charge_value' => 'nullable|numeric|min:0',
            'gst_on_charges_enabled' => 'nullable|boolean',
            'gst_on_charges_percent' => 'nullable|numeric|min:0|max:100',
        ];
    }
}
