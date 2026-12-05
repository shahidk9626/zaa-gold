<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasCreatorUpdater;

class DirectSalePayment extends Model
{
    use HasCreatorUpdater;

    protected $fillable = [
        'receipt_number',
        'direct_sale_order_id',
        'customer_id',
        'amount_paid',
        'payment_mode',
        'transaction_reference',
        'status',
        'payment_date',
        'remarks',
        'created_by_id',
        'updated_by_id',
    ];

    protected $casts = [
        'amount_paid' => 'decimal:2',
        'payment_date' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(DirectSaleOrder::class, 'direct_sale_order_id');
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function invoice()
    {
        return $this->hasOne(GstInvoice::class, 'direct_sale_payment_id');
    }
}
