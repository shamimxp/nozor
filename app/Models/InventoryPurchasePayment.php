<?php

namespace App\Models;

use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryPurchasePayment extends Model
{
    use HasFactory, TracksSoftDeletion;

    protected $fillable = [
        'inventory_purchase_id',
        'branch_id',
        'vendor_id',
        'amount',
        'payment_date',
        'payment_method',
        'note',
        'created_by',
        'branch_user_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function inventoryPurchase()
    {
        return $this->belongsTo(InventoryPurchase::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\Admin\Admin::class, 'created_by');
    }

    public function branchUser()
    {
        return $this->belongsTo(\App\Models\Branch\BranchUser::class, 'branch_user_id');
    }
}
