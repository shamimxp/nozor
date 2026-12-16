<?php

namespace App\Models;

use App\Models\Admin\Admin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DealerIncentive extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CREDITED = 'credited';
    public const STATUS_CANCELLED = 'cancelled';

    public const TYPE_FIXED = 'fixed';
    public const TYPE_PERCENTAGE = 'percentage';

    protected $fillable = [
        'incentive_no',
        'dealer_id',
        'incentive_year',
        'eligible_orders_count',
        'gross_product_amount',
        'carrying_charge_excluded',
        'returns_deducted',
        'base_buy_amount',
        'incentive_type',
        'incentive_value',
        'calculated_amount',
        'status',
        'dealer_wallet_transaction_id',
        'settled_orders_snapshot',
        'note',
        'cancel_reason',
        'created_by',
        'credited_by',
        'credited_at',
        'cancelled_by',
        'cancelled_at',
    ];

    protected $casts = [
        'incentive_year'           => 'integer',
        'eligible_orders_count'    => 'integer',
        'gross_product_amount'     => 'decimal:2',
        'carrying_charge_excluded' => 'decimal:2',
        'returns_deducted'         => 'decimal:2',
        'base_buy_amount'          => 'decimal:2',
        'incentive_value'          => 'decimal:2',
        'calculated_amount'        => 'decimal:2',
        'settled_orders_snapshot'  => 'array',
        'credited_at'              => 'datetime',
        'cancelled_at'             => 'datetime',
    ];

    public static function generateIncentiveNo(int $year): string
    {
        $prefix = "INC-{$year}-";
        $last = self::where('incentive_no', 'LIKE', $prefix . '%')
            ->latest('id')
            ->lockForUpdate()
            ->first();

        $nextSeq = 1;
        if ($last && preg_match('/-(\d+)$/', $last->incentive_no, $m)) {
            $nextSeq = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
    }

    public function dealer()
    {
        return $this->belongsTo(Dealer::class, 'dealer_id');
    }

    public function walletTransaction()
    {
        return $this->belongsTo(DealerWalletTransaction::class, 'dealer_wallet_transaction_id');
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function creditedByAdmin()
    {
        return $this->belongsTo(Admin::class, 'credited_by');
    }

    public function cancelledByAdmin()
    {
        return $this->belongsTo(Admin::class, 'cancelled_by');
    }
}
