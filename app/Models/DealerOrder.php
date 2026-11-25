<?php

namespace App\Models;

use App\Traits\HasOrderActivities;
use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DealerOrder extends Model
{
    use HasFactory, TracksSoftDeletion, HasOrderActivities;

    protected $fillable = [
        'order_number', 'order_date', 'dealer_id',
        'sub_total', 'discount', 'promotional_discount', 'carrying_charge', 'grand_total',
        'paid', 'due', 'note', 'admin_notes', 'status', 'request_date', 'creator_id',
    ];

    protected $casts = [
        'order_date'             => 'date',
        'sub_total'              => 'decimal:2',
        'discount'               => 'decimal:2',
        'promotional_discount'   => 'decimal:2',
        'carrying_charge'        => 'decimal:2',
        'grand_total'            => 'decimal:2',
        'paid'                   => 'decimal:2',
        'due'                    => 'decimal:2',
    ];

    /**
     * Generate next unique order number like D-ORD-2026-0001
     */
    public static function generateOrderNumber(): string
    {
        $year   = date('Y');
        $prefix = 'D-ORD-' . $year . '-';
        $last   = self::withTrashed()
            ->where('order_number', 'LIKE', $prefix . '%')
            ->orderByRaw('LENGTH(order_number) DESC, order_number DESC')
            ->first();

        $nextSeq = 1;
        if ($last && preg_match('/-(\d+)$/', $last->order_number, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        do {
            $orderNumber = $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (self::withTrashed()->where('order_number', $orderNumber)->exists());

        return $orderNumber;
    }

    public function dealer()
    {
        return $this->belongsTo(Dealer::class, 'dealer_id');
    }

    public function items()
    {
        return $this->hasMany(DealerOrderItem::class);
    }

    public function draftOrder()
    {
        return $this->hasOne(DraftOrder::class, 'dealer_order_id');
    }

    public function payments()
    {
        return $this->hasMany(DealerOrderPayment::class, 'dealer_order_id');
    }

    public function collections()
    {
        return $this->morphMany(Collection::class, 'source');
    }
}
