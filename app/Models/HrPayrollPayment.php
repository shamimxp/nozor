<?php

namespace App\Models;

use App\Models\Admin\Admin;
use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HrPayrollPayment extends Model
{
    use HasFactory, TracksSoftDeletion;

    protected $table = 'hr_payroll_payments';

    protected $fillable = [
        'branch_id',
        'payroll_id',
        'employee_id',
        'amount',
        'payment_date',
        'payment_type',
        'payment_method',
        'reference_no',
        'note',
        'paid_by',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function payroll()
    {
        return $this->belongsTo(HrPayroll::class, 'payroll_id');
    }

    public function employee()
    {
        return $this->belongsTo(HrEmployee::class, 'employee_id');
    }

    public function payer()
    {
        return $this->belongsTo(Admin::class, 'paid_by');
    }
}
