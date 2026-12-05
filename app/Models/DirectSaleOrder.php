<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;
use App\Traits\HasCreatorUpdater;

class DirectSaleOrder extends Model
{
    use SoftDeletes, LogsActivity, HasCreatorUpdater;

    protected $fillable = [
        'order_number',
        'customer_id',
        'product_id',
        'gold_price_id',
        'gold_weight',
        'gold_purity',
        'gold_type',
        'locked_price_per_gram',
        'locked_gold_value',
        'gst_on_gold_percent',
        'gst_on_gold_amount',
        'making_charge_percent',
        'making_charge_amount',
        'storage_charge_percent',
        'storage_charge_amount',
        'gst_on_charges_percent',
        'gst_on_charges_amount',
        'grand_total',
        'order_status',
        'payment_status',
        'order_date',
        'remarks',
        'created_by_id',
        'updated_by_id',
    ];

    protected $casts = [
        'gold_weight' => 'decimal:2',
        'gold_purity' => 'decimal:2',
        'locked_price_per_gram' => 'decimal:2',
        'locked_gold_value' => 'decimal:2',
        'gst_on_gold_percent' => 'decimal:2',
        'gst_on_gold_amount' => 'decimal:2',
        'making_charge_percent' => 'decimal:2',
        'making_charge_amount' => 'decimal:2',
        'storage_charge_percent' => 'decimal:2',
        'storage_charge_amount' => 'decimal:2',
        'gst_on_charges_percent' => 'decimal:2',
        'gst_on_charges_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'order_date' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function goldPrice()
    {
        return $this->belongsTo(GoldPrice::class, 'gold_price_id');
    }

    public function payment()
    {
        return $this->hasOne(DirectSalePayment::class, 'direct_sale_order_id');
    }

    public function paymentTransactions()
    {
        return $this->hasMany(PaymentTransaction::class, 'direct_sale_order_id');
    }

    public function invoice()
    {
        return $this->hasOne(GstInvoice::class, 'direct_sale_order_id');
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'Paid';
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match($this->order_status) {
            'Confirmed' => 'badge-success',
            'Pending' => 'badge-warning',
            'Cancelled' => 'badge-danger',
            default => 'badge-secondary',
        };
    }
}
