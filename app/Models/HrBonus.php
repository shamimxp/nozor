<?php

namespace App\Models;

use App\Models\Admin\Admin;
use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HrBonus extends Model
{
    use HasFactory, TracksSoftDeletion;

    protected $table = 'hr_bonuses';

    protected $fillable = [
        'branch_id',
        'employee_id',
        'year',
        'month',
        'title',
        'amount_type',
        'rate',
        'amount',
        'note',
        'created_by',
    ];

    protected $casts = [
        'rate'   => 'decimal:2',
        'amount' => 'decimal:2',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function employee()
    {
        return $this->belongsTo(HrEmployee::class, 'employee_id');
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }
}
