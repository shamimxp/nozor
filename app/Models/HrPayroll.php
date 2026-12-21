<?php

namespace App\Models;

use App\Models\Admin\Admin;
use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HrPayroll extends Model
{
    use HasFactory, TracksSoftDeletion;

    protected $table = 'hr_payrolls';

    protected $fillable = [
        'branch_id',
        'employee_id',
        'year',
        'month',
        'payslip_no',
        'base_salary',
        'present_days',
        'late_days',
        'absent_days',
        'leave_days',
        'unpaid_leave_days',
        'holiday_days',
        'bonus_amount',
        'deduction_amount',
        'deduction_note',
        'deduction_overridden',
        'loan_deduction',
        'net_salary',
        'paid_amount',
        'due_amount',
        'status',
        'paid_at',
        'created_by',
    ];

    protected $casts = [
        'base_salary'      => 'decimal:2',
        'bonus_amount'     => 'decimal:2',
        'deduction_amount' => 'decimal:2',
        'loan_deduction'   => 'decimal:2',
        'net_salary'       => 'decimal:2',
        'paid_amount'      => 'decimal:2',
        'due_amount'       => 'decimal:2',
        'paid_at'          => 'datetime',
    ];

    public static function generatePayslipNo(int $year, int $month): string
    {
        $prefix = 'PAY-' . sprintf('%04d%02d', $year, $month) . '-';
        $last = self::withTrashed()
            ->where('payslip_no', 'LIKE', $prefix . '%')
            ->orderByRaw('LENGTH(payslip_no) DESC, payslip_no DESC')
            ->first();

        $next = 1;
        if ($last && preg_match('/(\d+)$/', $last->payslip_no, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        do {
            $no = $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (self::withTrashed()->where('payslip_no', $no)->exists());

        return $no;
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function employee()
    {
        return $this->belongsTo(HrEmployee::class, 'employee_id');
    }

    public function payments()
    {
        return $this->hasMany(HrPayrollPayment::class, 'payroll_id');
    }

    public function loanInstallments()
    {
        return $this->hasMany(HrLoanInstallment::class, 'payroll_id');
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }
}
