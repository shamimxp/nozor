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
        'order_number', 'customer_id', 'total_amount', 'discount_amount', 'promotional_discount',
        'payable_amount', 'paid_amount', 'due_amount', 'payment_method',
        'payment_status', 'order_status', 'note', 'staff_note', 'created_by', 'order_date'
    ];

    protected $casts = [
        'order_date' => 'date',
    ];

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

    public static function generateOrderNumber()
    {
        $maxNum = self::withTrashed()
            ->lockForUpdate()
            ->where('order_number', 'LIKE', 'ORD-%')
            ->selectRaw("MAX(CAST(SUBSTRING(order_number, 5) AS UNSIGNED)) as max_num")
            ->value('max_num');

        $next = $maxNum ? ((int) $maxNum + 1) : 1001;
        if ($next < 1001) {
            $next = 1001;
        }

        return 'ORD-' . $next;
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
