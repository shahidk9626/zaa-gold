<x-customer-layout title="Order Details">
    <div class="page-header flex-wrap d-none d-md-flex">
        <h3 class="mb-0">Order: {{ $order->order_number }}</h3>
        <a href="{{ route('customer.direct-orders.index') }}" class="btn btn-secondary btn-sm">
            <i class="mdi mdi-arrow-left mr-1"></i> Back to Orders
        </a>
    </div>
    <div class="d-block d-md-none mb-3">
        <a href="{{ route('customer.direct-orders.index') }}" class="text-muted small">
            <i class="mdi mdi-arrow-left"></i> Back
        </a>
        <h5 class="font-weight-bold mt-2">Order: {{ $order->order_number }}</h5>
    </div>

    <div class="row">
        {{-- Order Summary --}}
        <div class="col-md-7 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="font-weight-bold mb-0"><i class="mdi mdi-package-variant mr-1"></i> Product & Pricing</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-5 col-md-3">
                            <img src="{{ $order->product->thumbnail_url ?? asset('assets/images/dashboard/img_1.jpg') }}"
                                 class="img-fluid rounded"
                                 style="max-height: 100px; object-fit: cover;">
                        </div>
                        <div class="col-7 col-md-9">
                            <h6 class="font-weight-bold mb-1">{{ $order->product->name ?? '—' }}</h6>
                            <p class="text-muted small mb-1">
                                <span class="badge badge-warning text-dark">{{ $order->gold_type }}</span>
                                &nbsp; Weight: <strong>{{ $order->gold_weight }}g</strong>
                                &nbsp; Purity: <strong>{{ $order->gold_purity }}</strong>
                            </p>
                            <p class="text-muted small mb-0">Rate at purchase: ₹{{ number_format($order->locked_price_per_gram, 2) }}/g</p>
                        </div>
                    </div>
                    <hr>
                    <table class="table table-sm table-borderless mb-0" style="font-size: 0.9rem;">
                        <tr>
                            <td class="text-muted">Base Gold Value</td>
                            <td class="text-right font-weight-bold">₹{{ number_format($order->locked_gold_value, 2) }}</td>
                        </tr>
                        @if($order->gst_on_gold_amount > 0)
                        <tr>
                            <td class="text-muted">GST on Gold ({{ $order->gst_on_gold_percent }}%)</td>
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
                            <td class="text-muted">GST on Charges ({{ $order->gst_on_charges_percent }}%)</td>
                            <td class="text-right">₹{{ number_format($order->gst_on_charges_amount, 2) }}</td>
                        </tr>
                        @endif
                        <tr class="border-top">
                            <td class="font-weight-bold text-dark pt-2 h6">Total Paid</td>
                            <td class="text-right font-weight-bold text-primary h5 pt-2">₹{{ number_format($order->grand_total, 2) }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        {{-- Order Status --}}
        <div class="col-md-5 mb-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="font-weight-bold mb-0"><i class="mdi mdi-clipboard-check mr-1"></i> Order Status</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted">Order Number</span>
                        <strong>{{ $order->order_number }}</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted">Order Status</span>
                        @if($order->order_status === 'Confirmed')
                            <span class="badge badge-success px-3 py-2">Confirmed</span>
                        @elseif($order->order_status === 'Pending')
                            <span class="badge badge-warning px-3 py-2">Pending</span>
                        @else
                            <span class="badge badge-secondary px-3 py-2">{{ $order->order_status }}</span>
                        @endif
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted">Payment Status</span>
                        @if($order->payment_status === 'Paid')
                            <span class="badge badge-success px-3 py-2">Paid</span>
                        @elseif($order->payment_status === 'Pending')
                            <span class="badge badge-warning px-3 py-2">Pending</span>
                        @else
                            <span class="badge badge-secondary px-3 py-2">{{ $order->payment_status }}</span>
                        @endif
                    </div>
                    @if($order->order_date)
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted">Order Date</span>
                        <strong>{{ $order->order_date->format('d M Y, h:i A') }}</strong>
                    </div>
                    @endif
                    @if($order->payment)
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Transaction Ref</span>
                        <strong class="small">{{ $order->payment->transaction_reference ?? '—' }}</strong>
                    </div>
                    @endif
                </div>
            </div>

            @if($order->invoice && $order->invoice->pdf_path)
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="mdi mdi-file-pdf text-danger" style="font-size: 2rem;"></i>
                    <h6 class="font-weight-bold mt-2 mb-1">GST Invoice</h6>
                    <p class="text-muted small mb-3">{{ $order->invoice->invoice_number }}</p>
                    <a href="{{ route('customer.direct-orders.invoice', $order->id) }}" class="btn btn-outline-danger btn-sm" target="_blank">
                        <i class="mdi mdi-download mr-1"></i> Download Invoice
                    </a>
                </div>
            </div>
            @endif
        </div>
    </div>
</x-customer-layout>
