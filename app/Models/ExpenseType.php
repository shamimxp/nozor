<?php

namespace App\Models;

use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpenseType extends Model
{
    use HasFactory, TracksSoftDeletion;

    protected $fillable = [
        'branch_id',
        'name',
        'status',
        'created_by',
        'branch_user_id',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function branchUser()
    {
        return $this->belongsTo(\App\Models\Branch\BranchUser::class, 'branch_user_id');
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class, 'expense_type_id');
    }
}
