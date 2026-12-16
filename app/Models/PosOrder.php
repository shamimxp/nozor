<?php

namespace App\Models;

use App\Traits\HasOrderActivities;
use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PosOrder extends Model
{
    use HasFactory, TracksSoftDeletion, HasOrderActivities;

    protected $fillable = [
        'branch_id', 'order_number', 'customer_id', 'total_amount', 'discount_amount', 'promotional_discount',
        'payable_amount', 'paid_amount', 'due_amount', 'payment_method',
        'payment_status', 'order_status', 'note', 'staff_note', 'created_by', 'branch_user_id', 'order_date'
    ];

    protected $casts = [
        'order_date' => 'date',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function branchUser()
    {
        return $this->belongsTo(\App\Models\Branch\BranchUser::class, 'branch_user_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\Admin\Admin::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(PosOrderItem::class);
    }

    public static function generateOrderNumber(?int $branchId = null)
    {
        $prefix = 'ORD-';
        if ($branchId && $branchId !== Branch::MAIN_BRANCH_ID) {
            $branchCode = Branch::where('id', $branchId)->value('code');
            $cleanCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $branchCode));
            $prefix = 'ORD-' . ($cleanCode ?: ('B' . $branchId)) . '-';
        }

        $prefixLen = strlen($prefix) + 1;
        $maxNum = self::withTrashed()
            ->lockForUpdate()
            ->where('order_number', 'LIKE', $prefix . '%')
            ->selectRaw("MAX(CAST(SUBSTRING(order_number, {$prefixLen}) AS UNSIGNED)) as max_num")
            ->value('max_num');

        $next = $maxNum ? ((int) $maxNum + 1) : 1001;
        if ($next < 1001) {
            $next = 1001;
        }

        return $prefix . $next;
    }

    public function payments()
    {
        return $this->morphMany(CustomerPayment::class, 'payable');
    }

    public function collections()
    {
        return $this->morphMany(Collection::class, 'source')
            ->whereIn('status', ['pending', 'accepted']);
    }

    public function returnItems()
    {
        return $this->hasMany(ReturnOrderItem::class, 'order_id')
            ->where('order_type', 'pos')
            ->whereHas('returnOrder', function ($q) {
                $q->whereIn('status', ['pending', 'approved']);
            });
    }
}
