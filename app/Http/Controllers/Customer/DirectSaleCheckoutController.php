<?php

namespace App\Http\Controllers\Customer;

use App\Models\DirectSaleOrder;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Services\CashfreeService;
use App\Services\DirectSaleOrderService;
use App\Services\PaymentGatewayService;
use App\Services\PaymentProcessingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DirectSaleCheckoutController extends CustomerBaseController
{
    public function __construct(
        \App\Services\CustomerService $customerService,
        protected DirectSaleOrderService $directSaleOrderService
    ) {
        parent::__construct($customerService);
    }

    /**
     * Initiate purchase: create a draft order and redirect to Cashfree checkout.
     */
    public function initiate(Request $request, $productId): RedirectResponse
    {
        $product = Product::where('product_type', 'ready_to_sell')
            ->where('status', 'active')
            ->findOrFail($productId);

        try {
            $transaction = $this->directSaleOrderService->initiateOrder($product, $this->customerId());
        } catch (\Throwable $e) {
            return back()->with('error', 'Unable to initiate purchase: ' . $e->getMessage());
        }

        return redirect()->route('customer.direct-sale.checkout', $transaction->id);
    }

    /**
     * Show the Cashfree checkout page.
     */
    public function checkout(PaymentTransaction $transaction, CashfreeService $cashfreeService): View
    {
        abort_unless($transaction->customer_id === $this->customerId(), 403);
        abort_unless($transaction->payment_type === 'direct_sale', 404);

        $order = $transaction->directSaleOrder;
        abort_if(!$order, 404);

        $session = $transaction->gateway_response ?? [];

        return view('customer.ready-to-sell.checkout', [
            'transaction' => $transaction,
            'order' => $order,
            'product' => $order->product,
            'paymentSessionId' => $session['payment_session_id'] ?? null,
            'cashfreeMode' => $cashfreeService->checkoutMode(),
            'cashfreeSdkUrl' => config('services.cashfree.sdk_url'),
        ]);
    }

    /**
     * Handle Cashfree callback after payment.
     */
    public function callback(
        Request $request,
        PaymentTransaction $transaction,
        PaymentGatewayService $paymentGatewayService,
        PaymentProcessingService $paymentProcessingService
    ): RedirectResponse {
        abort_unless($transaction->customer_id === $this->customerId(), 403);
        abort_unless($transaction->payment_type === 'direct_sale', 404);

        try {
            $verification = $paymentGatewayService->verifyGatewayResponse($transaction);
            $transaction = $paymentProcessingService->confirmBookingPayment($transaction, $verification);
        } catch (\Throwable $e) {
            return redirect()->route('customer.direct-orders.index')
                ->with('error', 'Payment verification failed. Please contact support with reference: ' . $transaction->transaction_number);
        }

        if ($transaction->isSuccessful()) {
            return redirect()->route('customer.direct-orders.show', $transaction->direct_sale_order_id)
                ->with('success', 'Payment successful! Your order has been confirmed.');
        }

        return redirect()->route('customer.direct-orders.index')
            ->with('error', 'Payment was not successful. Your order has not been confirmed.');
    }

    /**
     * Customer's direct sale orders (purchase history).
     */
    public function orders()
    {
        $orders = DirectSaleOrder::with(['product'])
            ->where('customer_id', $this->customerId())
            ->whereIn('order_status', ['Confirmed', 'Pending'])
            ->orderByDesc('created_at')
            ->get();

        return view('customer.direct-orders.index', compact('orders'));
    }

    /**
     * Order detail page.
     */
    public function orderShow($id): View
    {
        $order = DirectSaleOrder::with(['product', 'payment', 'invoice'])
            ->where('customer_id', $this->customerId())
            ->findOrFail($id);

        return view('customer.direct-orders.show', compact('order'));
    }

    /**
     * Download invoice for a confirmed order.
     */
    public function downloadInvoice($orderId): \Symfony\Component\HttpFoundation\Response
    {
        $order = DirectSaleOrder::where('customer_id', $this->customerId())->findOrFail($orderId);
        $invoice = $order->invoice;

        abort_if(!$invoice || !$invoice->pdf_path, 404, 'Invoice not available yet.');

        $path = storage_path('app/public/' . $invoice->pdf_path);
        abort_unless(file_exists($path), 404, 'Invoice file not found.');

        return response()->download($path, 'invoice_' . $invoice->invoice_number . '.pdf');
    }
}
