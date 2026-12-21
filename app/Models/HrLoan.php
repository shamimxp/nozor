<?php

namespace App\Models;

use App\Models\Admin\Admin;
use App\Traits\TracksSoftDeletion;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HrLoan extends Model
{
    use HasFactory, TracksSoftDeletion;

    protected $table = 'hr_loans';

    protected $fillable = [
        'branch_id',
        'employee_id',
        'loan_no',
        'loan_amount',
        'total_months',
        'monthly_installment',
        'start_year',
        'start_month',
        'paid_amount',
        'remaining_amount',
        'paid_months',
        'status',
        'activated_by',
        'activated_at',
        'note',
        'created_by',
    ];

    protected $casts = [
        'loan_amount'         => 'decimal:2',
        'monthly_installment' => 'decimal:2',
        'paid_amount'         => 'decimal:2',
        'remaining_amount'    => 'decimal:2',
        'activated_at'        => 'datetime',
    ];

    public static function generateLoanNo(int $year, int $month): string
    {
        $prefix = 'LN-' . sprintf('%04d%02d', $year, $month) . '-';
        $last = self::withTrashed()
            ->where('loan_no', 'LIKE', $prefix . '%')
            ->orderByRaw('LENGTH(loan_no) DESC, loan_no DESC')
            ->first();

        $next = 1;
        if ($last && preg_match('/(\d+)$/', $last->loan_no, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        do {
            $no = $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (self::withTrashed()->where('loan_no', $no)->exists());

        return $no;
    }

    /**
     * Build the exact month-by-month installment schedule with rounding remainder placed on the final month.
     *
     * @return array<int, array{installment_no:int, year:int, month:int, amount:float}>
     */
    public static function buildSchedule(float $loanAmount, int $totalMonths, int $startYear, int $startMonth): array
    {
        $loanAmount = round($loanAmount, 2);
        $baseInstallment = round(floor(($loanAmount / $totalMonths) * 100) / 100, 2);
        $startDate = Carbon::createFromDate($startYear, $startMonth, 1);

        $schedule = [];
        $allocated = 0.0;

        for ($i = 1; $i <= $totalMonths; $i++) {
            $dt = (clone $startDate)->addMonthsNoOverflow($i - 1);
            $amount = ($i === $totalMonths)
                ? round($loanAmount - $allocated, 2)
                : $baseInstallment;
            $allocated = round($allocated + $amount, 2);

            $schedule[] = [
                'installment_no' => $i,
                'year'           => (int) $dt->year,
                'month'          => (int) $dt->month,
                'amount'         => $amount,
            ];
        }

        return $schedule;
    }

    /**
     * Regenerate unpaid installment schedule rows (only allowed while loan is pending).
     */
    public function syncSchedule(): void
    {
        $this->installments()->forceDelete();

        $schedule = self::buildSchedule(
            (float) $this->loan_amount,
            (int) $this->total_months,
            (int) $this->start_year,
            (int) $this->start_month
        );

        foreach ($schedule as $row) {
            HrLoanInstallment::create([
                'branch_id'      => (int) $this->branch_id,
                'loan_id'        => $this->id,
                'employee_id'    => $this->employee_id,
                'installment_no' => $row['installment_no'],
                'year'           => $row['year'],
                'month'          => $row['month'],
                'amount'         => $row['amount'],
                'paid_amount'    => 0,
                'status'         => 'unpaid',
            ]);
        }
    }

    /**
     * Recalculate paid_amount, remaining_amount, paid_months, and auto-complete if fully settled.
     */
    public function recalculateProgress(): void
    {
        $paidAmount = round((float) $this->installments()->where('status', 'paid')->sum('paid_amount'), 2);
        $paidMonths = (int) $this->installments()->where('status', 'paid')->count();
        $remaining = max(0, round((float) $this->loan_amount - $paidAmount, 2));

        $status = $this->status;
        if ($status === 'active' && ($remaining <= 0 || $paidMonths >= (int) $this->total_months)) {
            $status = 'completed';
            $remaining = 0.0;
        }

        $this->update([
            'paid_amount'      => $paidAmount,
            'remaining_amount' => $remaining,
            'paid_months'      => $paidMonths,
            'status'           => $status,
        ]);
    }

    public function getStartPeriodLabelAttribute(): string
    {
        return Carbon::createFromDate((int) $this->start_year, (int) $this->start_month, 1)->format('M Y');
    }

    public function getEndPeriodLabelAttribute(): string
    {
        return Carbon::createFromDate((int) $this->start_year, (int) $this->start_month, 1)
            ->addMonthsNoOverflow(max(0, (int) $this->total_months - 1))
            ->format('M Y');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function employee()
    {
        return $this->belongsTo(HrEmployee::class, 'employee_id');
    }

    public function installments()
    {
        return $this->hasMany(HrLoanInstallment::class, 'loan_id')->orderBy('installment_no');
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function activator()
    {
        return $this->belongsTo(Admin::class, 'activated_by');
    }
}
