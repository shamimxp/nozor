<?php

namespace App\Models;

use App\Models\Admin\Admin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BranchProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'product_id',
        'stock',
        'selling_price',
        'cost_price',
        'status',
        'assigned_by',
    ];

    protected $casts = [
        'stock' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'status' => 'boolean',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function assignedBy()
    {
        return $this->belongsTo(Admin::class, 'assigned_by');
    }

    public function getEffectiveSellingPriceAttribute(): float
    {
        if ($this->product && $this->product->is_manufacturer) {
            return $this->product->resolveRetailPrice();
        }
        if ($this->selling_price !== null) {
            return (float) $this->selling_price;
        }
        return (float) ($this->product?->selling_price ?? 0);
    }

    public function getEffectiveCostPriceAttribute(): float
    {
        if ($this->product && $this->product->is_manufacturer) {
            try {
                $calc = app(\App\Services\ProductPriceCalculator::class)->calculate((int) $this->product->id);
                return (float) ($calc['total_cost_price'] ?? 0);
            } catch (\Throwable $e) {
                return (float) ($this->cost_price ?? $this->product->cost_price ?? 0);
            }
        }
        if ($this->cost_price !== null) {
            return (float) $this->cost_price;
        }
        return (float) ($this->product?->cost_price ?? 0);
    }
}
