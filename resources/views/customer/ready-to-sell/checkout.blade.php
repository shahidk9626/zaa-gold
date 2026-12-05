<x-customer-layout title="Secure Checkout">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                <div class="card-body p-4">
                    <h5 class="font-weight-bold mb-3"><i class="mdi mdi-receipt mr-1"></i> Order Summary</h5>
                    <table class="table table-sm table-borderless mb-0" style="font-size: 0.9rem;">
                        <tr>
                            <td class="text-muted">Product</td>
                            <td class="text-right font-weight-bold">{{ $product->name }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Weight / Purity</td>
                            <td class="text-right">{{ $product->weight_in_grams }}g / {{ $product->purity }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Gold Type</td>
                            <td class="text-right">{{ $product->gold_type }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Gold Value</td>
                            <td class="text-right">₹{{ number_format($order->locked_gold_value, 2) }}</td>
                        </tr>
                        @if($order->gst_on_gold_amount > 0)
                        <tr>
                            <td class="text-muted">GST on Gold</td>
                            <td class="text-right">₹{{ number_format($order->gst_on_gold_amount, 2) }}</td>
                        </tr>
                        @endif
                        @if($order->making_charge_amount > 0)
                        <tr>
                            <td class="text-muted">Making Charges</td>
                            <td class="text-right">₹{{ number_format($order->making_charge_amount, 2) }}</td>
                        </tr>
                        @endif
                        @if($order->storage_charge_amount > 0)
                        <tr>
                            <td class="text-muted">Storage / Insurance</td>
                            <td class="text-right">₹{{ number_format($order->storage_charge_amount, 2) }}</td>
                        </tr>
                        @endif
                        @if($order->gst_on_charges_amount > 0)
                        <tr>
                            <td class="text-muted">GST on Charges</td>
                            <td class="text-right">₹{{ number_format($order->gst_on_charges_amount, 2) }}</td>
                        </tr>
                        @endif
                        <tr class="border-top">
                            <td class="font-weight-bold text-dark pt-2">Total Payable</td>
                            <td class="text-right font-weight-bold text-primary h5 pt-2">₹{{ number_format($order->grand_total, 2) }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body p-5 text-center">
                    <div class="spinner-border text-primary mb-4" role="status">
                        <span class="sr-only">Redirecting...</span>
                    </div>
                    <h4 class="font-weight-bold text-dark mb-2">Opening Secure Cashfree Checkout</h4>
                    <p class="text-muted mb-4">
                        Transaction {{ $transaction->transaction_number }} for <strong>₹{{ number_format($transaction->amount, 2) }}</strong>
                    </p>

                    @if(!$paymentSessionId)
                        <div class="alert alert-danger text-left">
                            Payment session could not be created. Please contact support with reference: {{ $transaction->transaction_number }}.
                        </div>
                        <a href="{{ route('customer.ready-to-sell.index') }}" class="btn btn-outline-primary">Back to Products</a>
                    @else
                        <p class="small text-muted mb-0">Please do not refresh or close this page.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($paymentSessionId)
        @push('scripts')
            <script src="{{ $cashfreeSdkUrl }}"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const cashfree = Cashfree({ mode: @json($cashfreeMode) });
                    cashfree.checkout({
                        paymentSessionId: @json($paymentSessionId),
                        redirectTarget: '_self'
                    });
                });
            </script>
        @endpush
    @endif
</x-customer-layout>
