@extends('layouts.app')

@section('content')
<div class="row">
    <div class="col-12 grid-margin stretch-card">
        <div class="card bg-white text-dark border shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="card-title text-dark">Ready-to-Sell Orders</h4>
                        <p class="card-description text-muted">Direct sale orders with one-time full payment</p>
                    </div>
                </div>

                {{-- Filters --}}
                <div class="row mb-3">
                    <div class="col-md-3">
                        <select id="filter-order-status" class="form-control form-control-sm">
                            <option value="">All Order Statuses</option>
                            <option value="Confirmed">Confirmed</option>
                            <option value="Pending">Pending</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="filter-payment-status" class="form-control form-control-sm">
                            <option value="">All Payment Statuses</option>
                            <option value="Paid">Paid</option>
                            <option value="Pending">Pending</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="direct-sale-orders-table" class="table table-hover">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Order Number</th>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Weight</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Order Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="orders-tbody">
                            <tr><td colspan="10" class="text-center text-muted py-4">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    function loadOrders() {
        let orderStatus = $('#filter-order-status').val();
        let paymentStatus = $('#filter-payment-status').val();

        $.ajax({
            url: "{{ route('admin.direct-sale-orders.index') }}",
            method: 'GET',
            data: { order_status: orderStatus, payment_status: paymentStatus },
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function(res) {
                let rows = '';
                if (!res.data || res.data.length === 0) {
                    rows = '<tr><td colspan="10" class="text-center text-muted py-4">No orders found.</td></tr>';
                } else {
                    res.data.forEach(function(o, i) {
                        let payBadge = o.payment_status === 'Paid'
                            ? '<span class="badge badge-success">Paid</span>'
                            : '<span class="badge badge-warning">Pending</span>';
                        let statusBadge = o.order_status === 'Confirmed'
                            ? '<span class="badge badge-success">Confirmed</span>'
                            : o.order_status === 'Cancelled'
                                ? '<span class="badge badge-danger">Cancelled</span>'
                                : '<span class="badge badge-warning">Pending</span>';
                        let date = o.order_date ? new Date(o.order_date).toLocaleDateString('en-IN') : new Date(o.created_at).toLocaleDateString('en-IN');
                        rows += `<tr>
                            <td>${i + 1}</td>
                            <td><strong>${o.order_number}</strong></td>
                            <td>${o.customer ? o.customer.name : '—'}</td>
                            <td>${o.product ? o.product.name : '—'}</td>
                            <td>${parseFloat(o.gold_weight).toFixed(2)}g</td>
                            <td><strong>₹${parseFloat(o.grand_total).toLocaleString('en-IN', {minimumFractionDigits: 2})}</strong></td>
                            <td>${payBadge}</td>
                            <td>${statusBadge}</td>
                            <td>${date}</td>
                            <td>
                                <a href="/admin/direct-sale-orders/${o.id}" class="btn btn-sm btn-outline-primary">View</a>
                            </td>
                        </tr>`;
                    });
                }
                $('#orders-tbody').html(rows);
            },
            error: function() {
                $('#orders-tbody').html('<tr><td colspan="10" class="text-center text-danger py-4">Failed to load orders.</td></tr>');
            }
        });
    }

    loadOrders();
    $('#filter-order-status, #filter-payment-status').on('change', loadOrders);
});
</script>
@endpush
