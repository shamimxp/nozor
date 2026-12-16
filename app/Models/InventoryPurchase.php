<?php

namespace App\Models;

use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Vendor;
use App\Models\Admin\Admin;

class InventoryPurchase extends Model
{
    use HasFactory, TracksSoftDeletion;

    protected $guarded= [
        'id'
    ];

    protected $casts = [
        'purchase_date' => 'date',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function branchUser()
    {
        return $this->belongsTo(\App\Models\Branch\BranchUser::class, 'branch_user_id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function items()
    {
        return $this->hasMany(InventoryPurchaseItem::class);
    }

    public function payments()
    {
        return $this->hasMany(InventoryPurchasePayment::class);
    }

    public function stocks()
    {
        return $this->hasMany(Stock::class, 'purchase_id');
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public static function generatePurchaseNumber(?int $branchId = null)
    {
        $prefix = 'STK-PUR-';
        if ($branchId && $branchId !== Branch::MAIN_BRANCH_ID) {
            $branchCode = Branch::where('id', $branchId)->value('code');
            $cleanCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $branchCode));
            $prefix = 'STK-PUR-' . ($cleanCode ?: ('B' . $branchId)) . '-';
        }

        $prefixLen = strlen($prefix) + 1;
        $maxNum = self::withTrashed()
            ->lockForUpdate()
            ->where('purchase_number', 'LIKE', $prefix . '%')
            ->selectRaw("MAX(CAST(SUBSTRING(purchase_number, {$prefixLen}) AS UNSIGNED)) as max_num")
            ->value('max_num');

        $next = $maxNum ? ((int) $maxNum + 1) : 1001;
        if ($next < 1001) {
            $next = 1001;
        }
        return $prefix . $next;
    }
}
