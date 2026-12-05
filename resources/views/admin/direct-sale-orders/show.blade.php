@extends('layouts.app')

@section('content')
<div class="row">
    <div class="col-12 grid-margin">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="text-dark font-weight-bold mb-1">Order: {{ $order->order_number }}</h4>
                <p class="text-muted mb-0">Ready-to-Sell Direct Purchase</p>
            </div>
            <div>
                @if($order->invoice && $order->invoice->pdf_path)
                    <a href="{{ route('admin.direct-sale-orders.invoice', $order->id) }}" class="btn btn-sm btn-outline-danger mr-2" target="_blank">
                        <i class="mdi mdi-file-pdf mr-1"></i> Invoice
                    </a>
                @endif
                <a href="{{ route('admin.direct-sale-orders.index') }}" class="btn btn-secondary btn-sm">
                    <i class="mdi mdi-arrow-left mr-1"></i> Back
                </a>
            </div>
        </div>

        <div class="row">
            {{-- Order & Pricing --}}
            <div class="col-md-7 mb-4">
                <div class="card border shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="font-weight-bold mb-0">Product & Pricing Breakdown</h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <img src="{{ $order->product->thumbnail_url ?? asset('assets/images/dashboard/img_1.jpg') }}"
                                     class="img-fluid rounded"
                                     style="max-height: 100px; object-fit: cover;">
                            </div>
                            <div class="col-md-9">
                                <h6 class="font-weight-bold mb-1">{{ $order->product->name ?? '—' }}</h6>
                                <p class="text-muted small mb-0">
                                    SKU: {{ $order->product->sku ?? '—' }} &nbsp;|&nbsp;
                                    <span class="badge badge-warning text-dark">{{ $order->gold_type }}</span>
                                </p>
                                <p class="text-muted small mb-0 mt-1">
                                    Weight: <strong>{{ $order->gold_weight }}g</strong> &nbsp;|&nbsp;
                                    Purity: <strong>{{ $order->gold_purity }}</strong>
                                </p>
                                <p class="text-muted small mb-0">Rate at purchase: ₹{{ number_format($order->locked_price_per_gram, 2) }}/g</p>
                            </div>
                        </div>
                        <hr>
                        <table class="table table-sm table-borderless mb-0">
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
                                <td class="font-weight-bold text-dark pt-2 h6">Grand Total</td>
                                <td class="text-right font-weight-bold text-primary h5 pt-2">₹{{ number_format($order->grand_total, 2) }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                {{-- Invoice --}}
                @if($order->invoice)
                <div class="card border shadow-sm mt-4">
                    <div class="card-header bg-white">
                        <h5 class="font-weight-bold mb-0">GST Invoice</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><td class="text-muted">Invoice Number</td><td>{{ $order->invoice->invoice_number }}</td></tr>
                            <tr><td class="text-muted">Invoice Date</td><td>{{ $order->invoice->invoice_date->format('d M Y') }}</td></tr>
                            <tr><td class="text-muted">Status</td><td><span class="badge badge-success">{{ $order->invoice->invoice_status }}</span></td></tr>
                            @if($order->invoice->cgst_amount > 0)
                            <tr><td class="text-muted">CGST</td><td>{{ $order->invoice->cgst_percent }}% — ₹{{ number_format($order->invoice->cgst_amount, 2) }}</td></tr>
                            <tr><td class="text-muted">SGST</td><td>{{ $order->invoice->sgst_percent }}% — ₹{{ number_format($order->invoice->sgst_amount, 2) }}</td></tr>
                            @endif
                            @if($order->invoice->igst_amount > 0)
                            <tr><td class="text-muted">IGST</td><td>{{ $order->invoice->igst_percent }}% — ₹{{ number_format($order->invoice->igst_amount, 2) }}</td></tr>
                            @endif
                        </table>
                    </div>
                </div>
                @endif
            </div>

            {{-- Customer & Payment --}}
            <div class="col-md-5 mb-4">
                <div class="card border shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="font-weight-bold mb-0">Customer Details</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><td class="text-muted">Name</td><td>{{ $order->customer->name ?? '—' }}</td></tr>
                            <tr><td class="text-muted">Email</td><td>{{ $order->customer->email ?? '—' }}</td></tr>
                            <tr><td class="text-muted">Phone</td><td>{{ $order->customer->customerDetail->phone_number ?? '—' }}</td></tr>
                            @if($order->customer->customerDetail)
                            <tr>
                                <td class="text-muted">Address</td>
                                <td class="small">
                                    {{ implode(', ', array_filter([
                                        $order->customer->customerDetail->city ?? null,
                                        $order->customer->customerDetail->state ?? null,
                                    ])) ?: '—' }}
                                </td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </div>

                <div class="card border shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="font-weight-bold mb-0">Order & Payment Status</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-muted">Order Status</td>
                                <td>
                                    @if($order->order_status === 'Confirmed')
                                        <span class="badge badge-success">Confirmed</span>
                                    @elseif($order->order_status === 'Cancelled')
                                        <span class="badge badge-danger">Cancelled</span>
                                    @else
                                        <span class="badge badge-warning">Pending</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted">Payment Status</td>
                                <td>
                                    @if($order->payment_status === 'Paid')
                                        <span class="badge badge-success">Paid</span>
                                    @else
                                        <span class="badge badge-warning">Pending</span>
                                    @endif
                                </td>
                            </tr>
                            @if($order->order_date)
                            <tr><td class="text-muted">Order Date</td><td>{{ $order->order_date->format('d M Y, h:i A') }}</td></tr>
                            @endif
                            @if($order->payment)
                            <tr><td class="text-muted">Amount Paid</td><td class="font-weight-bold">₹{{ number_format($order->payment->amount_paid, 2) }}</td></tr>
                            <tr><td class="text-muted">Transaction Ref</td><td class="small">{{ $order->payment->transaction_reference ?? '—' }}</td></tr>
                            <tr><td class="text-muted">Receipt Number</td><td>{{ $order->payment->receipt_number ?? '—' }}</td></tr>
                            @endif
                        </table>
                    </div>
                </div>

                {{-- Payment Transactions --}}
                @if($order->paymentTransactions->isNotEmpty())
                <div class="card border shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="font-weight-bold mb-0">Gateway Transactions</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Txn #</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($order->paymentTransactions as $txn)
                                    <tr>
                                        <td class="small">{{ $txn->transaction_number }}</td>
                                        <td>₹{{ number_format($txn->amount, 2) }}</td>
                                        <td>
                                            @if($txn->payment_status === 'Success')
                                                <span class="badge badge-success">Success</span>
                                            @elseif($txn->payment_status === 'Failed')
                                                <span class="badge badge-danger">Failed</span>
                                            @else
                                                <span class="badge badge-warning">{{ $txn->payment_status }}</span>
                                            @endif
                                        </td>
                                        <td class="small">{{ $txn->created_at->format('d M Y') }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
