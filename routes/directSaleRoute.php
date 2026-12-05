<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DirectSaleOrderController;
use App\Http\Controllers\Customer\ReadyToSellController;
use App\Http\Controllers\Customer\DirectSaleCheckoutController;

// Admin direct sale order management
Route::middleware(['auth'])->group(function () {
    Route::middleware('permission:booking.view')->group(function () {
        Route::get('/admin/direct-sale-orders', [DirectSaleOrderController::class, 'index'])->name('admin.direct-sale-orders.index');
        Route::get('/admin/direct-sale-orders/{id}', [DirectSaleOrderController::class, 'show'])->name('admin.direct-sale-orders.show');
        Route::get('/admin/direct-sale-orders/{id}/invoice', [DirectSaleOrderController::class, 'downloadInvoice'])->name('admin.direct-sale-orders.invoice');
    });
});

// Customer ready-to-sell and direct checkout
Route::middleware(['auth', 'customer'])->prefix('customer')->name('customer.')->group(function () {
    // Product browsing
    Route::get('/ready-to-sell', [ReadyToSellController::class, 'index'])->name('ready-to-sell.index');
    Route::get('/ready-to-sell/{id}', [ReadyToSellController::class, 'show'])->name('ready-to-sell.show');

    // Purchase flow
    Route::post('/ready-to-sell/{productId}/buy', [DirectSaleCheckoutController::class, 'initiate'])->name('direct-sale.initiate');
    Route::get('/direct-sale/{transaction}/checkout', [DirectSaleCheckoutController::class, 'checkout'])->name('direct-sale.checkout');
    Route::get('/direct-sale/{transaction}/callback', [DirectSaleCheckoutController::class, 'callback'])->name('direct-sale.callback');

    // Order history
    Route::get('/direct-orders', [DirectSaleCheckoutController::class, 'orders'])->name('direct-orders.index');
    Route::get('/direct-orders/{id}', [DirectSaleCheckoutController::class, 'orderShow'])->name('direct-orders.show');
    Route::get('/direct-orders/{id}/invoice', [DirectSaleCheckoutController::class, 'downloadInvoice'])->name('direct-orders.invoice');
});
