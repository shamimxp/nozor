<?php

namespace App\Models;

use App\Traits\HasOrderActivities;
use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderRequest extends Model
{
    use HasFactory, TracksSoftDeletion, HasOrderActivities;

    protected $fillable = ['request_number', 'dealer_id', 'status', 'note'];

    /**
     * Generate next unique request number like REQ-20261124-0001 (includes Year, Month, Date)
     */
    public static function generateRequestNumber(): string
    {
        $prefix = 'REQ-' . date('Ymd') . '-';
        $last = self::withTrashed()
            ->where('request_number', 'LIKE', $prefix . '%')
            ->orderByRaw('LENGTH(request_number) DESC, request_number DESC')
            ->first();

        $nextSeq = 1;
        if ($last && preg_match('/-(\d+)$/', $last->request_number, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        do {
            $requestNumber = $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (self::withTrashed()->where('request_number', $requestNumber)->exists());

        return $requestNumber;
    }
    public function items()
    {
        return $this->hasMany(OrderRequestItem::class);
    }

    public function dealer()
    {
        return $this->belongsTo(Dealer::class, 'dealer_id'); 
    }

    public function draftOrders()
    {
        return $this->hasMany(DraftOrder::class, 'order_request_id');
    }
}