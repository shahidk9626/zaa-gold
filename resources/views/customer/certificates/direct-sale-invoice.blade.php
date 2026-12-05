<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; margin: 0; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #b8860b; padding-bottom: 10px; margin-bottom: 15px; }
        .header h2 { color: #b8860b; font-size: 18px; margin: 0; }
        .header p { margin: 2px 0; color: #555; font-size: 10px; }
        .title-row { display: flex; justify-content: space-between; margin-bottom: 15px; }
        .box { border: 1px solid #ddd; padding: 10px; border-radius: 4px; margin-bottom: 10px; }
        .box-title { font-weight: bold; color: #b8860b; border-bottom: 1px solid #eee; padding-bottom: 4px; margin-bottom: 6px; font-size: 10px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th { background: #f5f0e8; color: #333; padding: 6px 8px; text-align: left; font-size: 10px; border: 1px solid #ddd; }
        td { padding: 5px 8px; border: 1px solid #eee; font-size: 11px; }
        .total-row td { font-weight: bold; background: #f5f0e8; }
        .text-right { text-align: right; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 10px; }
        .badge-success { background: #28a745; color: #fff; }
        .row { display: flex; gap: 10px; }
        .col-6 { flex: 1; }
        .footer { margin-top: 20px; text-align: center; color: #888; font-size: 9px; border-top: 1px solid #eee; padding-top: 8px; }
        .highlight { background: #fff9e6; }
    </style>
</head>
<body>

<div class="header">
    <h2>AurOnGold</h2>
    <p>GST Invoice — Ready-to-Sell Product</p>
    <p>Invoice No: <strong>{{ $invoice->invoice_number }}</strong> &nbsp;|&nbsp; Date: {{ $invoice->invoice_date->format('d M Y') }}</p>
</div>

<div class="row">
    <div class="col-6">
        <div class="box">
            <div class="box-title">Customer Details</div>
            <strong>{{ $invoice->customer_name }}</strong><br>
            {{ $invoice->customer_email }}<br>
            {{ $invoice->customer_phone }}<br>
            {{ $invoice->billing_address }}
        </div>
    </div>
    <div class="col-6">
        <div class="box">
            <div class="box-title">Order Details</div>
            @if($invoice->directSaleOrder)
            Order No: <strong>{{ $invoice->directSaleOrder->order_number }}</strong><br>
            @endif
            Invoice Status: <span class="badge badge-success">{{ $invoice->invoice_status }}</span><br>
            @if($invoice->directSalePayment)
            Receipt No: {{ $invoice->directSalePayment->receipt_number }}<br>
            Payment: {{ $invoice->directSalePayment->payment_mode }}<br>
            Ref: {{ $invoice->directSalePayment->transaction_reference ?? '—' }}
            @endif
        </div>
    </div>
</div>

<div class="box">
    <div class="box-title">Product Details</div>
    <table>
        <tr>
            <th>Product Name</th>
            <th>Gold Type</th>
            <th>Weight</th>
            <th>Purity</th>
            <th>Rate/g</th>
            <th class="text-right">Gold Value</th>
        </tr>
        <tr>
            <td>{{ $invoice->product_name }}</td>
            <td>{{ $invoice->directSaleOrder->gold_type ?? '—' }}</td>
            <td>{{ number_format($invoice->gold_weight, 2) }}g</td>
            <td>{{ number_format($invoice->gold_purity, 2) }}</td>
            <td>₹{{ number_format($invoice->locked_gold_price, 2) }}</td>
            <td class="text-right">₹{{ number_format($invoice->gold_value, 2) }}</td>
        </tr>
    </table>
</div>

<div class="box">
    <div class="box-title">Price Breakdown</div>
    <table>
        <tr>
            <td>Base Gold Value</td>
            <td class="text-right">₹{{ number_format($invoice->gold_value, 2) }}</td>
        </tr>
        @if($invoice->gst_on_gold_amount > 0)
        <tr>
            <td>GST on Gold ({{ number_format($invoice->gst_on_gold_percent, 2) }}%)</td>
            <td class="text-right">₹{{ number_format($invoice->gst_on_gold_amount, 2) }}</td>
        </tr>
        @endif
        @if($invoice->finance_charge > 0)
        <tr>
            <td>Making Charges</td>
            <td class="text-right">₹{{ number_format($invoice->finance_charge, 2) }}</td>
        </tr>
        @endif
        @if($invoice->storage_charge > 0)
        <tr>
            <td>Storage / Insurance</td>
            <td class="text-right">₹{{ number_format($invoice->storage_charge, 2) }}</td>
        </tr>
        @endif
        @if($invoice->gst_on_charges_amount > 0)
        <tr>
            <td>GST on Charges ({{ number_format($invoice->gst_on_charges_percent, 2) }}%)</td>
            <td class="text-right">₹{{ number_format($invoice->gst_on_charges_amount, 2) }}</td>
        </tr>
        @endif
        <tr class="total-row highlight">
            <td><strong>Total Amount Paid</strong></td>
            <td class="text-right"><strong>₹{{ number_format($invoice->grand_total, 2) }}</strong></td>
        </tr>
    </table>
</div>

<div class="box">
    <div class="box-title">Tax Summary</div>
    <table>
        <tr>
            <th>Tax Type</th>
            <th class="text-right">Rate</th>
            <th class="text-right">Amount</th>
        </tr>
        @if($invoice->cgst_amount > 0)
        <tr>
            <td>CGST</td>
            <td class="text-right">{{ number_format($invoice->cgst_percent, 2) }}%</td>
            <td class="text-right">₹{{ number_format($invoice->cgst_amount, 2) }}</td>
        </tr>
        <tr>
            <td>SGST</td>
            <td class="text-right">{{ number_format($invoice->sgst_percent, 2) }}%</td>
            <td class="text-right">₹{{ number_format($invoice->sgst_amount, 2) }}</td>
        </tr>
        @endif
        @if($invoice->igst_amount > 0)
        <tr>
            <td>IGST</td>
            <td class="text-right">{{ number_format($invoice->igst_percent, 2) }}%</td>
            <td class="text-right">₹{{ number_format($invoice->igst_amount, 2) }}</td>
        </tr>
        @endif
    </table>
</div>

<div class="footer">
    <p>This is a computer-generated invoice. | AurOnGold | Verification Token: {{ $invoice->verification_token }}</p>
    <p>Payment received in full. This serves as your official GST tax invoice for the above product purchase.</p>
</div>

</body>
</html>
