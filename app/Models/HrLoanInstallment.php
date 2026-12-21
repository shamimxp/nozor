<?php

namespace App\Models;

use App\Models\Admin\Admin;
use App\Traits\TracksSoftDeletion;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HrLoanInstallment extends Model
{
    use HasFactory, TracksSoftDeletion;

    protected $table = 'hr_loan_installments';

    protected $fillable = [
        'branch_id',
        'loan_id',
        'employee_id',
        'installment_no',
        'year',
        'month',
        'amount',
        'paid_amount',
        'status',
        'payment_source',
        'payroll_id',
        'payment_date',
        'payment_method',
        'reference_no',
        'note',
        'paid_by',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'paid_amount'  => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function getPeriodLabelAttribute(): string
    {
        return Carbon::createFromDate((int) $this->year, (int) $this->month, 1)->format('F Y');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function loan()
    {
        return $this->belongsTo(HrLoan::class, 'loan_id');
    }

    public function employee()
    {
        return $this->belongsTo(HrEmployee::class, 'employee_id');
    }

    public function payroll()
    {
        return $this->belongsTo(HrPayroll::class, 'payroll_id');
    }

    public function payer()
    {
        return $this->belongsTo(Admin::class, 'paid_by');
    }
}
