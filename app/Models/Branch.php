<?php

namespace App\Models;

use App\Models\Admin\Admin;
use App\Models\Branch\BranchUser;
use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use HasFactory, TracksSoftDeletion;

    public const MAIN_BRANCH_ID = 1;

    protected $fillable = [
        'name',
        'code',
        'phone',
        'email',
        'address',
        'is_main',
        'status',
        'created_by',
    ];

    protected $casts = [
        'is_main' => 'boolean',
        'status' => 'boolean',
    ];

    public function users()
    {
        return $this->hasMany(BranchUser::class, 'branch_id');
    }

    public function branchProducts()
    {
        return $this->hasMany(BranchProduct::class, 'branch_id');
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'branch_products')
            ->withPivot(['stock', 'selling_price', 'cost_price', 'status', 'assigned_by'])
            ->withTimestamps();
    }

    public function posOrders()
    {
        return $this->hasMany(PosOrder::class, 'branch_id');
    }

    public function inventoryPurchases()
    {
        return $this->hasMany(InventoryPurchase::class, 'branch_id');
    }

    public function outgoingTransfers()
    {
        return $this->hasMany(StockTransfer::class, 'from_branch_id');
    }

    public function incomingTransfers()
    {
        return $this->hasMany(StockTransfer::class, 'to_branch_id');
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public static function mainBranch(): ?self
    {
        return static::where('is_main', true)->first() ?? static::find(self::MAIN_BRANCH_ID);
    }
}
