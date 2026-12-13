<?php

namespace App\Models;

use App\Traits\UploadAble;
use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory, TracksSoftDeletion, UploadAble;

    protected $fillable = [
        'name', 'model_no', 'slug', 'category_id', 'sub_category_id', 'sub_sub_category_id', 'unit_id',
        'short_description', 'max_order_qty', 'is_featured',
        'status', 'selling_price', 'cost_price', 'featured_image',
        'stock', 'discount_type', 'discount_amount', 'is_manufacturer',
        'dealer_show', 'customer_show'
    ];

    protected $with = ['approvedReviews'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function subCategory()
    {
        return $this->belongsTo(SubCategory::class);
    }

    public function subSubCategory()
    {
        return $this->belongsTo(SubSubCategory::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function gallery()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function attributes()
    {
        return $this->hasMany(ProductAttributeValue::class);
    }

    public function variations()
    {
        return $this->hasMany(ProductVariation::class);
    }

    public function reviews()
    {
        return $this->hasMany(ProductReview::class);
    }

    public function approvedReviews()
    {
        return $this->hasMany(ProductReview::class)->where('status', 1);
    }

    public function recipe()
    {
        return $this->hasOne(ProductRecipe::class);
    }

    public function posOrderItems()
    {
        return $this->hasMany(PosOrderItem::class);
    }

    public function webOrderItems()
    {
        return $this->hasMany(WebOrderItem::class);
    }

    public function dealerOrderItems()
    {
        return $this->hasMany(DealerOrderItem::class);
    }

    public function draftOrderItems()
    {
        return $this->hasMany(DraftOrderItem::class);
    }

    public function manufactureOrderItems()
    {
        return $this->hasMany(ManufactureOrderItem::class);
    }

    public function inventoryPurchaseItems()
    {
        return $this->hasMany(InventoryPurchaseItem::class);
    }

    public function returnItems()
    {
        return $this->hasMany(ReturnOrderItem::class, 'product_id');
    }

    public function stockAdjustments()
    {
        return $this->hasMany(StockAdjustment::class);
    }

    public function scopeForDealer($query)
    {
        return $query->where('dealer_show', 1);
    }

    public function scopeForCustomer($query)
    {
        return $query->where('customer_show', 1);
    }

    /**
     * Products visible on the public website:
     * active + customer-visible + (priced stock product OR manufacturer with recipe).
     * Manufacturer retail price is calculated from recipe, so selling_price may be null.
     */
    public function scopeWebsite($query)
    {
        return $query
            ->where('status', 1)
            ->where('customer_show', 1)
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->where('is_manufacturer', 0)
                        ->whereNotNull('selling_price')
                        ->where('selling_price', '>', 0);
                })->orWhere(function ($sub) {
                    $sub->where('is_manufacturer', 1)
                        ->whereHas('recipe');
                });
            });
    }

    /**
     * Customer/POS retail price: recipe-based for manufacturer products, else selling_price.
     */
    public function resolveRetailPrice(): float
    {
        if ($this->is_manufacturer) {
            try {
                $calc = app(\App\Services\ProductPriceCalculator::class)->calculate((int) $this->id);
                return (float) ($calc['retail_price'] ?? 0);
            } catch (\Throwable $e) {
                return (float) ($this->selling_price ?? 0);
            }
        }

        return (float) ($this->selling_price ?? 0);
    }
}
