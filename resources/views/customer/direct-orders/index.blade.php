<x-customer-layout title="My Direct Purchases">
    <div class="page-header flex-wrap d-none d-md-flex">
        <h3 class="mb-0">My Direct Purchases</h3>
        <a href="{{ route('customer.ready-to-sell.index') }}" class="btn btn-primary btn-sm">
            <i class="mdi mdi-cart-plus mr-1"></i> Buy More
        </a>
    </div>
    <div class="d-block d-md-none mb-3">
        <h5 class="font-weight-bold mb-1">My Direct Purchases</h5>
    </div>

    @if($orders->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="mdi mdi-package-variant" style="font-size: 3rem; color: #ccc;"></i>
                <h5 class="mt-3 text-muted">No purchases yet.</h5>
                <p class="text-muted small">Browse Ready-to-Sell products and make your first purchase.</p>
                <a href="{{ route('customer.ready-to-sell.index') }}" class="btn btn-primary mt-2">
                    <i class="mdi mdi-cart-plus mr-1"></i> Browse Products
                </a>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Order #</th>
                                <th>Product</th>
                                <th>Weight</th>
                                <th>Total Paid</th>
                                <th>Payment Status</th>
                                <th>Order Status</th>
                                <th>Date</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($orders as $order)
                            <tr>
                                <td class="font-weight-bold">{{ $order->order_number }}</td>
                                <td>{{ $order->product->name ?? '—' }}</td>
                                <td>{{ $order->gold_weight }}g</td>
                                <td class="font-weight-bold">₹{{ number_format($order->grand_total, 2) }}</td>
                                <td>
                                    @if($order->payment_status === 'Paid')
                                        <span class="badge badge-success">Paid</span>
                                    @elseif($order->payment_status === 'Pending')
                                        <span class="badge badge-warning">Pending</span>
                                    @else
                                        <span class="badge badge-secondary">{{ $order->payment_status }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($order->order_status === 'Confirmed')
                                        <span class="badge badge-success">Confirmed</span>
                                    @elseif($order->order_status === 'Pending')
                                        <span class="badge badge-warning">Pending</span>
                                    @else
                                        <span class="badge badge-secondary">{{ $order->order_status }}</span>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ $order->order_date ? $order->order_date->format('d M Y') : $order->created_at->format('d M Y') }}</td>
                                <td>
                                    <a href="{{ route('customer.direct-orders.show', $order->id) }}" class="btn btn-sm btn-outline-primary">
                                        View
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</x-customer-layout>
