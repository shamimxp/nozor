<?php

namespace App\Models;

use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HrEmployee extends Model
{
    use HasFactory, TracksSoftDeletion;

    protected $table = 'hr_employees';

    protected $fillable = [
        'branch_id',
        'employee_code',
        'name',
        'phone',
        'email',
        'designation',
        'department',
        'joining_date',
        'monthly_salary',
        'nid_number',
        'address',
        'bank_name',
        'bank_account_no',
        'photo',
        'status',
        'admin_id',
        'branch_user_id',
        'created_by',
    ];

    protected $casts = [
        'joining_date'   => 'date',
        'monthly_salary' => 'decimal:2',
    ];

    public static function generateEmployeeCode(): string
    {
        $prefix = 'EMP-';
        $last = self::withTrashed()
            ->where('employee_code', 'LIKE', $prefix . '%')
            ->orderByRaw('LENGTH(employee_code) DESC, employee_code DESC')
            ->first();

        $next = 1;
        if ($last && preg_match('/(\d+)$/', $last->employee_code, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        do {
            $code = $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (self::withTrashed()->where('employee_code', $code)->exists());

        return $code;
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function attendances()
    {
        return $this->hasMany(HrAttendance::class, 'employee_id');
    }

    public function leaves()
    {
        return $this->hasMany(HrLeave::class, 'employee_id');
    }

    public function payrolls()
    {
        return $this->hasMany(HrPayroll::class, 'employee_id');
    }

    public function loans()
    {
        return $this->hasMany(HrLoan::class, 'employee_id');
    }

    /**
     * Compute leave quota, used (approved), pending, and remaining balance per leave type for a year.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLeaveBalances(?int $year = null): array
    {
        $year = $year ?: (int) date('Y');

        $leaveTypes = HrLeaveType::where('status', 'active')->orderBy('name')->get();

        $aggregates = HrLeave::where('employee_id', $this->id)
            ->whereYear('start_date', $year)
            ->whereIn('status', ['approved', 'pending'])
            ->selectRaw("
                leave_type_id,
                SUM(CASE WHEN status = 'approved' THEN total_days ELSE 0 END) as used_days,
                SUM(CASE WHEN status = 'pending' THEN total_days ELSE 0 END) as pending_days
            ")
            ->groupBy('leave_type_id')
            ->get()
            ->keyBy('leave_type_id');

        $balances = [];
        foreach ($leaveTypes as $lt) {
            $agg = $aggregates->get($lt->id);
            $used = (int) ($agg->used_days ?? 0);
            $pending = (int) ($agg->pending_days ?? 0);
            $quota = $lt->annual_quota !== null ? (int) $lt->annual_quota : null;
            $remaining = $quota !== null ? max(0, $quota - $used) : null;

            $balances[] = [
                'leave_type_id' => $lt->id,
                'name'          => $lt->name,
                'is_paid'       => (bool) $lt->is_paid,
                'quota'         => $quota,
                'used'          => $used,
                'pending'       => $pending,
                'remaining'     => $remaining,
            ];
        }

        return $balances;
    }
}
