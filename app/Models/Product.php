<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;
use App\Traits\HasCreatorUpdater;
use App\Services\ProductPricingService;

class Product extends Model
{
    use SoftDeletes, LogsActivity, HasCreatorUpdater;

    protected $fillable = [
        'product_type',
        'name',
        'slug',
        'sku',
        'gold_type',
        'weight_in_grams',
        'purity',
        'category',
        'description',
        'display_order',
        'thumbnail',
        'gallery_images',
        'status',
        // Charge config for ready_to_sell products
        'gst_on_gold_enabled',
        'gst_on_gold_percent',
        'making_charge_enabled',
        'making_charge_type',
        'making_charge_value',
        'storage_charge_enabled',
        'storage_charge_type',
        'storage_charge_value',
        'gst_on_charges_enabled',
        'gst_on_charges_percent',
    ];

    protected $casts = [
        'gallery_images' => 'array',
        'weight_in_grams' => 'decimal:2',
        'purity' => 'decimal:2',
        'gst_on_gold_enabled' => 'boolean',
        'gst_on_gold_percent' => 'decimal:2',
        'making_charge_enabled' => 'boolean',
        'making_charge_value' => 'decimal:2',
        'storage_charge_enabled' => 'boolean',
        'storage_charge_value' => 'decimal:2',
        'gst_on_charges_enabled' => 'boolean',
        'gst_on_charges_percent' => 'decimal:2',
    ];

    public function isEmi(): bool
    {
        return $this->product_type === 'emi';
    }

    public function isReadyToSell(): bool
    {
        return $this->product_type === 'ready_to_sell';
    }

    protected $appends = [
        'calculated_price',
        'thumbnail_url',
        'gallery_urls',
    ];

    public function getCurrentPrice()
    {
        return app(ProductPricingService::class)->calculatePrice($this);
    }

    public function getCalculatedPriceAttribute()
    {
        return $this->getCurrentPrice();
    }

    public function inventory()
    {
        return $this->hasOne(Inventory::class);
    }

    public function getThumbnailUrl()
    {
        if (!$this->thumbnail) {
            return asset('assets/images/dashboard/img_1.jpg');
        }

        return storage_url($this->thumbnail);
    }

    public function getThumbnailUrlAttribute()
    {
        return $this->getThumbnailUrl();
    }

    public function getGalleryUrls()
    {
        if (!$this->gallery_images || !is_array($this->gallery_images)) {
            return [];
        }

        return array_map(function ($img) {
            return storage_url($img);
        }, $this->gallery_images);
    }

    public function getGalleryUrlsAttribute()
    {
        return $this->getGalleryUrls();
    }
}
