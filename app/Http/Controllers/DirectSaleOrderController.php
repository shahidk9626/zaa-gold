<?php

namespace App\Http\Controllers;

use App\Models\DirectSaleOrder;
use Illuminate\Http\Request;

class DirectSaleOrderController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = DirectSaleOrder::with(['customer', 'product']);

            if ($request->filled('order_status')) {
                $query->where('order_status', $request->order_status);
            }
            if ($request->filled('payment_status')) {
                $query->where('payment_status', $request->payment_status);
            }

            $orders = $query->latest()->get();

            return response()->json(['data' => $orders]);
        }

        return view('admin.direct-sale-orders.index');
    }

    public function show($id)
    {
        $order = DirectSaleOrder::with(['customer.customerDetail', 'product', 'payment', 'invoice', 'paymentTransactions'])
            ->findOrFail($id);

        return view('admin.direct-sale-orders.show', compact('order'));
    }

    public function downloadInvoice($orderId): \Symfony\Component\HttpFoundation\Response
    {
        $order = DirectSaleOrder::findOrFail($orderId);
        $invoice = $order->invoice;

        abort_if(!$invoice || !$invoice->pdf_path, 404, 'Invoice not available.');

        $path = storage_path('app/public/' . $invoice->pdf_path);
        abort_unless(file_exists($path), 404, 'Invoice file not found.');

        return response()->download($path, 'invoice_' . $invoice->invoice_number . '.pdf');
    }
}
