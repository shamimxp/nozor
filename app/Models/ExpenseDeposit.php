<?php

namespace App\Models;

use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpenseDeposit extends Model
{
    use HasFactory, TracksSoftDeletion;

    protected $fillable = [
        'branch_id',
        'amount',
        'date',
        'payment_method',
        'description',
        'created_by',
        'branch_user_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'date'   => 'date',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function branchUser()
    {
        return $this->belongsTo(\App\Models\Branch\BranchUser::class, 'branch_user_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\Admin\Admin::class, 'created_by');
    }
}
