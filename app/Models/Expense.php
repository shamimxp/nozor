<?php

namespace App\Models;

use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory, TracksSoftDeletion;

    protected $fillable = [
        'branch_id',
        'expense_type_id',
        'date',
        'amount',
        'payment_type',
        'bank_name',
        'bank_branch',
        'cheque_number',
        'account_number',
        'transaction_number',
        'account_holder',
        'account_type',
        'description',
        'attachment',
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

    public function expenseType()
    {
        return $this->belongsTo(ExpenseType::class, 'expense_type_id');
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
