<?php

namespace App\Models;

use App\Traits\HasOrderActivities;
use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DraftOrder extends Model
{
    use HasFactory, TracksSoftDeletion, HasOrderActivities;

    protected $fillable = [
        'draft_number',
        'order_request_id',
        'dealer_id',
        'sub_total',
        'discount',
        'promotional_discount',
        'carrying_charge',
        'grand_total',
        'note',
        'admin_notes',
        'status',
        'dealer_order_id',
        'creator_id',
    ];

    protected $casts = [
        'sub_total'              => 'decimal:2',
        'discount'               => 'decimal:2',
        'promotional_discount'   => 'decimal:2',
        'carrying_charge'        => 'decimal:2',
        'grand_total'            => 'decimal:2',
    ];

    /**
     * Generate next unique draft number like DRF-20261120-0001 (includes Year, Month, Date)
     */
    public static function generateDraftNumber(): string
    {
        $prefix = 'DRF-' . date('Ymd') . '-';
        $last = self::withTrashed()
            ->where('draft_number', 'LIKE', $prefix . '%')
            ->orderByRaw('LENGTH(draft_number) DESC, draft_number DESC')
            ->first();

        $nextSeq = 1;
        if ($last && preg_match('/-(\d+)$/', $last->draft_number, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        do {
            $draftNumber = $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (self::withTrashed()->where('draft_number', $draftNumber)->exists());

        return $draftNumber;
    }

    public function dealer()
    {
        return $this->belongsTo(Dealer::class, 'dealer_id');
    }

    public function orderRequest()
    {
        return $this->belongsTo(OrderRequest::class, 'order_request_id');
    }

    public function dealerOrder()
    {
        return $this->belongsTo(DealerOrder::class, 'dealer_order_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function items()
    {
        return $this->hasMany(DraftOrderItem::class, 'draft_order_id');
    }
}
