<?php

namespace App\Models;

use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HrLeaveType extends Model
{
    use HasFactory, TracksSoftDeletion;

    protected $table = 'hr_leave_types';

    protected $fillable = [
        'branch_id',
        'name',
        'annual_quota',
        'is_paid',
        'status',
        'created_by',
    ];

    protected $casts = [
        'is_paid' => 'boolean',
    ];

    public function leaves()
    {
        return $this->hasMany(HrLeave::class, 'leave_type_id');
    }
}
