<?php

namespace App\Models;

use App\Models\Admin\Admin;
use App\Models\Branch\BranchUser;
use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockTransfer extends Model
{
    use HasFactory, TracksSoftDeletion;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'transfer_number',
        'from_branch_id',
        'to_branch_id',
        'status',
        'request_note',
        'approve_note',
        'receive_note',
        'cancel_reason',
        'requested_by_admin_id',
        'requested_by_branch_user_id',
        'approved_by_admin_id',
        'approved_by_branch_user_id',
        'approved_at',
        'received_by_admin_id',
        'received_by_branch_user_id',
        'received_at',
        'cancelled_by_admin_id',
        'cancelled_by_branch_user_id',
        'cancelled_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'received_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function fromBranch()
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch()
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function items()
    {
        return $this->hasMany(StockTransferItem::class, 'stock_transfer_id');
    }

    public function requestedByAdmin()
    {
        return $this->belongsTo(Admin::class, 'requested_by_admin_id');
    }

    public function requestedByBranchUser()
    {
        return $this->belongsTo(BranchUser::class, 'requested_by_branch_user_id');
    }

    public function approvedByAdmin()
    {
        return $this->belongsTo(Admin::class, 'approved_by_admin_id');
    }

    public function approvedByBranchUser()
    {
        return $this->belongsTo(BranchUser::class, 'approved_by_branch_user_id');
    }

    public function receivedByAdmin()
    {
        return $this->belongsTo(Admin::class, 'received_by_admin_id');
    }

    public function receivedByBranchUser()
    {
        return $this->belongsTo(BranchUser::class, 'received_by_branch_user_id');
    }

    public function cancelledByAdmin()
    {
        return $this->belongsTo(Admin::class, 'cancelled_by_admin_id');
    }

    public function cancelledByBranchUser()
    {
        return $this->belongsTo(BranchUser::class, 'cancelled_by_branch_user_id');
    }

    public static function generateTransferNumber(): string
    {
        $latest = static::withTrashed()->latest('id')->lockForUpdate()->first();
        if (!$latest) {
            return 'STR-1001';
        }
        $number = (int) preg_replace('/[^0-9]/', '', (string) $latest->transfer_number);
        return 'STR-' . max(1001, $number + 1);
    }
}
