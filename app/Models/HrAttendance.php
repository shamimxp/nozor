<?php

namespace App\Models;

use App\Models\Admin\Admin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HrAttendance extends Model
{
    use HasFactory;

    protected $table = 'hr_attendances';

    protected $fillable = [
        'branch_id',
        'employee_id',
        'attendance_date',
        'status',
        'check_in',
        'check_out',
        'leave_id',
        'note',
        'marked_by',
    ];

    protected $casts = [
        'attendance_date' => 'date',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function employee()
    {
        return $this->belongsTo(HrEmployee::class, 'employee_id');
    }

    public function leave()
    {
        return $this->belongsTo(HrLeave::class, 'leave_id');
    }

    public function marker()
    {
        return $this->belongsTo(Admin::class, 'marked_by');
    }
}
