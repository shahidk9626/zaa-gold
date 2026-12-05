<?php

namespace App\Http\Controllers\Customer;

use App\Models\GoldPrice;
use App\Models\Product;
use App\Services\DirectSalePricingService;

class ReadyToSellController extends CustomerBaseController
{
    public function __construct(
        \App\Services\CustomerService $customerService,
        protected DirectSalePricingService $pricingService
    ) {
        parent::__construct($customerService);
    }

    public function index()
    {
        $products = Product::where('product_type', 'ready_to_sell')
            ->where('status', 'active')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        $goldPrice = $this->pricingService->getLatestGoldPrice();

        return view('customer.ready-to-sell.index', compact('products', 'goldPrice'));
    }

    public function show($id)
    {
        $product = Product::where('product_type', 'ready_to_sell')
            ->where('status', 'active')
            ->findOrFail($id);

        $goldPrice = $this->pricingService->getLatestGoldPrice();

        $priceSheet = null;
        if ($goldPrice) {
            $priceSheet = $this->pricingService->calculatePriceSheet($product, $goldPrice);
        }

        return view('customer.ready-to-sell.show', compact('product', 'goldPrice', 'priceSheet'));
    }
}
