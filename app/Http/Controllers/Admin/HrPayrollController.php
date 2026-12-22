<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\HrAttendance;
use App\Models\HrBonus;
use App\Models\HrEmployee;
use App\Models\HrHoliday;
use App\Models\HrLeave;
use App\Models\HrLoanInstallment;
use App\Models\HrPayroll;
use App\Models\HrPayrollPayment;
use App\Models\WebSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class HrPayrollController extends Controller
{
    use AuthorizesAdminModule;

    public function __construct()
    {
        $this->authorizeAdminModule('hr', [
            'hr.payroll' => ['generateMonth', 'adjust', 'addPayment', 'adjustLoan', 'adjustAllLoans'],
            'hr.list'    => ['paymentHistory', 'payslip', 'payslipPdf'],
        ]);
    }

    /**
     * Recalculate bonus, auto-deduction (absent + unpaid leave), net_salary, due_amount, and status.
     */
    private function recalculatePayroll(HrPayroll $payroll, bool $syncBonuses = true): void
    {
        $daysInMonth = Carbon::createFromDate($payroll->year, $payroll->month, 1)->daysInMonth;
        $paid = round((float) $payroll->payments()->sum('amount'), 2);

        $bonus = (float) $payroll->bonus_amount;
        if ($syncBonuses) {
            $bonusSum = round((float) HrBonus::where('employee_id', $payroll->employee_id)
                ->where('year', $payroll->year)
                ->where('month', $payroll->month)
                ->sum('amount'), 2);
            if ($bonusSum > 0 || $payroll->bonus_amount > 0) {
                $bonus = $bonusSum;
            }
        }

        $deduction = (float) $payroll->deduction_amount;
        $deductionNote = $payroll->deduction_note;
        $loanDeduction = round((float) $payroll->loan_deduction, 2);

        if (!$payroll->deduction_overridden) {
            $deductDays = (int) $payroll->absent_days + (int) $payroll->unpaid_leave_days;
            $rawDeduction = ($daysInMonth > 0 && $deductDays > 0)
                ? round(((float) $payroll->base_salary / $daysInMonth) * $deductDays, 2)
                : 0.0;

            // Never let auto-deduction push net_salary below already-paid amount
            $maxAllowedDeduction = max(0, round((float) $payroll->base_salary + $bonus - $loanDeduction - $paid, 2));
            $deduction = min($rawDeduction, $maxAllowedDeduction);

            if ($deductDays > 0) {
                $parts = [];
                if ((int) $payroll->absent_days > 0) {
                    $parts[] = (int) $payroll->absent_days . ' Absent';
                }
                if ((int) $payroll->unpaid_leave_days > 0) {
                    $parts[] = (int) $payroll->unpaid_leave_days . ' Unpaid Leave';
                }
                $deductionNote = 'Auto: ' . implode(' + ', $parts);
            } else {
                $deductionNote = null;
            }
        }

        $net = max(0, round((float) $payroll->base_salary + $bonus - $deduction - $loanDeduction, 2));
        $due = max(0, round($net - $paid, 2));

        if ($due <= 0 && ($net > 0 || $paid > 0)) {
            $status = 'paid';
            $paidAt = $payroll->paid_at ?? now();
        } elseif ($paid > 0) {
            $status = 'partial';
            $paidAt = null;
        } else {
            $status = 'unpaid';
            $paidAt = null;
        }

        $payroll->update([
            'bonus_amount'     => $bonus,
            'deduction_amount' => $deduction,
            'deduction_note'   => $deductionNote,
            'net_salary'       => $net,
            'paid_amount'      => $paid,
            'due_amount'       => $due,
            'status'           => $status,
            'paid_at'          => $paidAt,
        ]);
    }

    /**
     * Sync attendance counts (present, late, absent, leave, unpaid_leave, holiday) excluding Holidays & Fridays from deductions.
     */
    private function syncAttendanceCounts(HrPayroll $payroll): array
    {
        $startOfMonth = Carbon::createFromDate($payroll->year, $payroll->month, 1)->startOfMonth();
        $endOfMonth = (clone $startOfMonth)->endOfMonth();
        $holidayMap = HrHoliday::getHolidayDateMap($payroll->year, $payroll->month, (int) $payroll->branch_id);

        $attendances = HrAttendance::where('employee_id', $payroll->employee_id)
            ->whereYear('attendance_date', $payroll->year)
            ->whereMonth('attendance_date', $payroll->month)
            ->get();

        $present = 0;
        $late = 0;
        $absent = 0;
        $leave = 0;

        foreach ($attendances as $att) {
            $dayNum = (int) $att->attendance_date->day;
            $isOffDay = isset($holidayMap[$dayNum]) || $att->attendance_date->isFriday();

            if ($att->status === 'present') {
                $present++;
            } elseif ($att->status === 'late') {
                $late++;
            } elseif ($att->status === 'absent') {
                // Never deduct salary for holidays or Fridays
                if (!$isOffDay) {
                    $absent++;
                }
            } elseif ($att->status === 'leave') {
                $leave++;
            }
        }

        // Count approved Unpaid Leave days inside this month (excluding Holidays & Fridays)
        $unpaidLeaveDaySet = [];
        $unpaidLeaves = HrLeave::with('leaveType')
            ->where('employee_id', $payroll->employee_id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $endOfMonth->toDateString())
            ->whereDate('end_date', '>=', $startOfMonth->toDateString())
            ->whereHas('leaveType', fn ($q) => $q->where('is_paid', false))
            ->get();

        foreach ($unpaidLeaves as $ul) {
            $from = $ul->start_date->gt($startOfMonth) ? $ul->start_date : $startOfMonth;
            $to = $ul->end_date->lt($endOfMonth) ? $ul->end_date : $endOfMonth;
            foreach (CarbonPeriod::create($from, $to) as $dt) {
                if (!isset($holidayMap[(int) $dt->day]) && !$dt->isFriday()) {
                    $unpaidLeaveDaySet[$dt->toDateString()] = true;
                }
            }
        }

        $data = [
            'present_days'      => $present,
            'late_days'         => $late,
            'absent_days'       => $absent,
            'leave_days'        => $leave,
            'unpaid_leave_days' => count($unpaidLeaveDaySet),
            'holiday_days'      => count($holidayMap),
        ];

        $payroll->update($data);

        return $data;
    }

    public function index(Request $request)
    {
        $year = max(2020, min(2100, (int) $request->input('year', date('Y'))));
        $month = max(1, min(12, (int) $request->input('month', date('n'))));
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : 0;
        $canPayroll = auth('admin')->user()->can('hr.payroll');
        $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;

        if ($request->ajax()) {
            $query = HrPayroll::with(['employee.branch', 'loanInstallments.loan'])
                ->withCount('payments')
                ->where('year', $year)
                ->where('month', $month)
                ->latest('id');

            if ($branchId > 0) {
                $query->where('branch_id', $branchId);
            }
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $search = trim((string) ($request->input('search_text') ?: $request->input('search.value', '')));
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('payslip_no', 'LIKE', "%{$search}%")
                        ->orWhereHas('employee', function ($eq) use ($search) {
                            $eq->where('name', 'LIKE', "%{$search}%")
                                ->orWhere('employee_code', 'LIKE', "%{$search}%")
                                ->orWhere('phone', 'LIKE', "%{$search}%");
                        });
                });
            }

            // Fetch active-loan installments for this month in one batch (only for employees with active loans)
            $activeMonthInstallments = HrLoanInstallment::with('loan')
                ->where('year', $year)
                ->where('month', $month)
                ->whereHas('loan', fn ($lq) => $lq->where('status', 'active'))
                ->when($branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
                ->get();

            $unpaidLoanByEmp = $activeMonthInstallments
                ->where('status', 'unpaid')
                ->groupBy('employee_id');

            $manualPaidLoanByEmp = $activeMonthInstallments
                ->where('status', 'paid')
                ->where('payment_source', 'manual')
                ->groupBy('employee_id');

            $payrollEmpIds = (clone $query)->reorder()->pluck('employee_id')->all();
            $eligibleUnpaidInstallments = $activeMonthInstallments
                ->where('status', 'unpaid')
                ->whereIn('employee_id', $payrollEmpIds);

            $summary = [
                'total_net'          => number_format((float) (clone $query)->reorder()->sum('net_salary'), 2),
                'total_paid'         => number_format((float) (clone $query)->reorder()->sum('paid_amount'), 2),
                'total_due'          => number_format((float) (clone $query)->reorder()->sum('due_amount'), 2),
                'paid_count'         => (clone $query)->reorder()->where('status', 'paid')->count(),
                'pending_loan_count' => $eligibleUnpaidInstallments->pluck('employee_id')->unique()->count(),
                'pending_loan_total' => number_format((float) $eligibleUnpaidInstallments->sum('amount'), 2),
            ];

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('employee_info', function ($r) {
                    $emp = $r->employee;
                    $branch = $emp?->branch?->name ?? 'Main Branch';

                    return '<div class="d-flex align-items-center flex-nowrap" style="gap: 4px;">'
                        . '<strong class="text-nowrap">' . e($emp?->name ?? 'Deleted') . '</strong>'
                        . '<span class="badge badge-light-primary text-nowrap" style="font-size: 10px;">' . e($emp?->employee_code ?? '-') . '</span>'
                        . '</div>'
                        . '<div class="small text-muted text-nowrap" style="font-size: 11px;">' . e($emp?->designation ?: 'Staff') . ' &bull; ' . e($branch) . '</div>';
                })
                ->addColumn('attendance_summary', function ($r) {
                    $html = '<div class="payroll-att-grid">'
                        . '<span class="badge badge-light-success">P:' . (int) $r->present_days . '</span>'
                        . '<span class="badge badge-light-warning">L:' . (int) $r->late_days . '</span>'
                        . '<span class="badge badge-light-danger">A:' . (int) $r->absent_days . '</span>'
                        . '<span class="badge badge-light-info">LV:' . (int) $r->leave_days . '</span>';
                    if ((int) $r->unpaid_leave_days > 0) {
                        $html .= '<span class="badge badge-danger">UL:' . (int) $r->unpaid_leave_days . '</span>';
                    }
                    if ((int) $r->holiday_days > 0) {
                        $html .= '<span class="badge badge-light-secondary">H:' . (int) $r->holiday_days . '</span>';
                    }
                    $html .= '</div>';

                    return $html;
                })
                ->editColumn('base_salary', fn ($r) => '৳' . number_format((float) $r->base_salary, 2))
                ->addColumn('bonus_col', fn ($r) => (float) $r->bonus_amount > 0
                    ? '<strong class="text-success text-nowrap">+৳' . number_format((float) $r->bonus_amount, 2) . '</strong>'
                    : '<span class="text-muted small text-nowrap">৳0.00</span>')
                ->addColumn('deduction_col', function ($r) {
                    if ((float) $r->deduction_amount <= 0) {
                        return '<span class="text-muted small text-nowrap">৳0.00</span>';
                    }
                    $html = '<strong class="text-danger text-nowrap">-৳' . number_format((float) $r->deduction_amount, 2) . '</strong>';
                    if ($r->deduction_note) {
                        $html .= '<div class="small text-muted text-truncate ml-auto" style="font-size:10.5px; max-width: 120px;" title="' . e($r->deduction_note) . '">' . e($r->deduction_note) . '</div>';
                    }

                    return $html;
                })
                ->addColumn('loan_deduction_col', function ($r) use ($unpaidLoanByEmp, $manualPaidLoanByEmp) {
                    $adjustedInsts = $r->loanInstallments ?? collect();
                    $unpaidInsts = $unpaidLoanByEmp->get($r->employee_id, collect());
                    $manualInsts = $manualPaidLoanByEmp->get($r->employee_id, collect());
                    $parts = [];

                    if ((float) $r->loan_deduction > 0) {
                        $subLines = $adjustedInsts->map(function ($inst) {
                            $loanNo = $inst->loan?->loan_no ?? ('LN#' . $inst->loan_id);
                            $totalM = (int) ($inst->loan?->total_months ?? 0);

                            return e($loanNo) . ' (' . (int) $inst->installment_no . ($totalM > 0 ? '/' . $totalM : '') . ')';
                        })->implode(', ');

                        $parts[] = '<strong class="text-danger text-nowrap">-৳' . number_format((float) $r->loan_deduction, 2) . '</strong>'
                            . '<div class="small text-muted text-nowrap" style="font-size:10.5px;" title="' . e($subLines) . '">' . ($subLines ?: 'Salary Adjusted') . '</div>';
                    }

                    if ($unpaidInsts->isNotEmpty()) {
                        $dueLoanAmt = round((float) $unpaidInsts->sum('amount'), 2);
                        $dueLines = $unpaidInsts->map(function ($inst) {
                            $loanNo = $inst->loan?->loan_no ?? ('LN#' . $inst->loan_id);
                            $totalM = (int) ($inst->loan?->total_months ?? 0);

                            return e($loanNo) . ' (' . (int) $inst->installment_no . ($totalM > 0 ? '/' . $totalM : '') . ')';
                        })->implode(', ');

                        $parts[] = '<span class="badge badge-light-warning font-weight-bold text-nowrap">Due: ৳' . number_format($dueLoanAmt, 2) . '</span>'
                            . '<div class="small text-muted text-nowrap" style="font-size:10.5px;">' . $dueLines . '</div>';
                    } elseif ((float) $r->loan_deduction <= 0 && $manualInsts->isNotEmpty()) {
                        $manualAmt = round((float) $manualInsts->sum('amount'), 2);
                        $parts[] = '<span class="badge badge-light-success text-nowrap">Paid Manually</span>'
                            . '<div class="small text-muted text-nowrap" style="font-size:10.5px;">৳' . number_format($manualAmt, 2) . ' (Skipped)</div>';
                    }

                    return !empty($parts) ? implode('<div class="mt-25"></div>', $parts) : '<span class="text-muted small text-nowrap">৳0.00</span>';
                })
                ->editColumn('net_salary', fn ($r) => '<strong>৳' . number_format((float) $r->net_salary, 2) . '</strong>')
                ->editColumn('paid_amount', function ($r) {
                    $cnt = (int) $r->payments_count;
                    $sub = $cnt > 0 ? '<div class="small text-muted">' . $cnt . ' payment(s)</div>' : '';

                    return '<strong class="text-success">৳' . number_format((float) $r->paid_amount, 2) . '</strong>' . $sub;
                })
                ->editColumn('due_amount', fn ($r) => '<strong class="' . ((float) $r->due_amount > 0 ? 'text-danger' : 'text-muted') . '">৳' . number_format((float) $r->due_amount, 2) . '</strong>')
                ->addColumn('status_badge', function ($r) {
                    $cls = $r->status === 'paid' ? 'success' : ($r->status === 'partial' ? 'info' : 'warning');

                    return '<span class="badge badge-light-' . $cls . ' text-uppercase font-weight-bold">' . e($r->status) . '</span>';
                })
                ->addColumn('action', function ($r) use ($canPayroll, $daysInMonth, $unpaidLoanByEmp) {
                    $deductDays = (int) $r->absent_days + (int) $r->unpaid_leave_days;
                    $suggestedDeduction = $daysInMonth > 0
                        ? round(((float) $r->base_salary / $daysInMonth) * $deductDays, 2)
                        : 0.0;

                    $html = '<div class="d-inline-flex align-items-center flex-nowrap justify-content-end payroll-action-group" style="gap: 4px;">';

                    $unpaidInsts = $unpaidLoanByEmp->get($r->employee_id, collect());
                    if ($canPayroll && $unpaidInsts->isNotEmpty() && (float) $r->due_amount > 0) {
                        $loanAmt = round((float) $unpaidInsts->sum('amount'), 2);
                        $loanBreakdown = $unpaidInsts->map(function ($inst) {
                            $loanNo = $inst->loan?->loan_no ?? ('LN#' . $inst->loan_id);
                            $totalM = (int) ($inst->loan?->total_months ?? 0);

                            return $loanNo . ' — Inst. #' . (int) $inst->installment_no . ($totalM > 0 ? '/' . $totalM : '') . ' (৳' . number_format((float) $inst->amount, 2) . ')';
                        })->implode('; ');

                        $html .= '<button type="button" class="btn btn-sm btn-warning d-inline-flex align-items-center text-nowrap adjustLoanBtn" style="gap:4px;"'
                            . ' data-id="' . $r->id . '"'
                            . ' data-employee="' . e($r->employee?->name ?? '') . '"'
                            . ' data-loan-amount="' . $loanAmt . '"'
                            . ' data-loan-breakdown="' . e($loanBreakdown) . '"'
                            . ' data-net="' . round((float) $r->net_salary, 2) . '"'
                            . ' data-due="' . round((float) $r->due_amount, 2) . '">'
                            . '<i data-feather="credit-card"></i><span>Adjust Loan</span></button>';
                    }

                    if ($canPayroll && (float) $r->due_amount > 0) {
                        $html .= '<button type="button" class="btn btn-sm btn-success d-inline-flex align-items-center text-nowrap paySalaryBtn" style="gap:4px;"'
                            . ' data-id="' . $r->id . '"'
                            . ' data-employee="' . e($r->employee?->name ?? '') . '"'
                            . ' data-net="' . round((float) $r->net_salary, 2) . '"'
                            . ' data-paid="' . round((float) $r->paid_amount, 2) . '"'
                            . ' data-due="' . round((float) $r->due_amount, 2) . '">'
                            . '<i data-feather="dollar-sign"></i><span>Pay</span></button>';
                    }

                    if ($canPayroll && $r->status !== 'paid') {
                        $html .= '<button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center text-nowrap adjustSalaryBtn" style="gap:4px;"'
                            . ' data-id="' . $r->id . '"'
                            . ' data-employee="' . e($r->employee?->name ?? '') . '"'
                            . ' data-base="' . round((float) $r->base_salary, 2) . '"'
                            . ' data-bonus="' . round((float) $r->bonus_amount, 2) . '"'
                            . ' data-deduction="' . round((float) $r->deduction_amount, 2) . '"'
                            . ' data-loan-deduction="' . round((float) $r->loan_deduction, 2) . '"'
                            . ' data-note="' . e($r->deduction_note ?? '') . '"'
                            . ' data-absent="' . $deductDays . '"'
                            . ' data-suggested="' . $suggestedDeduction . '">'
                            . '<i data-feather="sliders"></i><span>Adjust</span></button>';
                    }

                    $html .= '<button type="button" class="btn btn-sm btn-outline-info d-inline-flex align-items-center text-nowrap historySalaryBtn" style="gap:4px;"'
                        . ' data-id="' . $r->id . '"'
                        . ' data-employee="' . e($r->employee?->name ?? '') . '">'
                        . '<i data-feather="clock"></i><span>History</span></button>';

                    if ($r->status === 'paid' && (float) $r->due_amount <= 0) {
                        $html .= '<a href="' . route('admin.hr.payroll.payslip', $r->id) . '" target="_blank" class="btn btn-sm btn-outline-primary payslip-btn d-inline-flex align-items-center text-nowrap" style="gap:4px;">'
                            . '<i data-feather="file-text"></i><span>Payslip</span></a>';
                    }

                    $html .= '</div>';

                    return $html;
                })
                ->rawColumns(['employee_info', 'attendance_summary', 'bonus_col', 'deduction_col', 'loan_deduction_col', 'net_salary', 'paid_amount', 'due_amount', 'status_badge', 'action'])
                ->with(['summary' => $summary])
                ->make(true);
        }

        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();
        $monthName = Carbon::createFromDate($year, $month, 1)->format('F Y');

        return view('admin.hr.payroll.index', compact('year', 'month', 'monthName', 'branchId', 'branches'));
    }

    /**
     * Generate or Sync Payroll records for all active employees in the selected Month/Year.
     */
    public function generateMonth(Request $request)
    {
        $validated = $request->validate([
            'year'      => 'required|integer|min:2020|max:2100',
            'month'     => 'required|integer|min:1|max:12',
            'branch_id' => 'nullable|integer|exists:branches,id',
        ]);

        $year = (int) $validated['year'];
        $month = (int) $validated['month'];
        $branchId = !empty($validated['branch_id']) ? (int) $validated['branch_id'] : 0;
        $adminId = auth('admin')->id();

        $empQuery = HrEmployee::where('status', 'active');
        if ($branchId > 0) {
            $empQuery->where('branch_id', $branchId);
        }
        $employees = $empQuery->get();

        $createdCount = 0;
        $syncedCount = 0;

        DB::transaction(function () use ($employees, $year, $month, $adminId, &$createdCount, &$syncedCount) {
            foreach ($employees as $emp) {
                $payroll = HrPayroll::where('employee_id', $emp->id)
                    ->where('year', $year)
                    ->where('month', $month)
                    ->first();

                if (!$payroll) {
                    $base = round((float) $emp->monthly_salary, 2);
                    $payroll = HrPayroll::create([
                        'branch_id'        => (int) $emp->branch_id,
                        'employee_id'      => $emp->id,
                        'year'             => $year,
                        'month'            => $month,
                        'payslip_no'       => HrPayroll::generatePayslipNo($year, $month),
                        'base_salary'      => $base,
                        'bonus_amount'     => 0,
                        'deduction_amount' => 0,
                        'net_salary'       => $base,
                        'paid_amount'      => 0,
                        'due_amount'       => $base,
                        'status'           => $base > 0 ? 'unpaid' : 'paid',
                        'created_by'       => $adminId,
                    ]);
                    $createdCount++;
                } else {
                    $syncedCount++;
                }

                $this->syncAttendanceCounts($payroll);
                $this->recalculatePayroll($payroll);
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Payroll synced: {$createdCount} created, {$syncedCount} updated with latest attendance.",
        ]);
    }

    /**
     * Adjust Bonus or Deduction on a monthly payroll record.
     */
    public function adjust(Request $request, string $id)
    {
        $validated = $request->validate([
            'bonus_amount'     => 'nullable|numeric|min:0',
            'deduction_amount' => 'nullable|numeric|min:0',
            'deduction_note'   => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $payroll = HrPayroll::lockForUpdate()->findOrFail($id);

            if ($payroll->status === 'paid' && (float) $payroll->due_amount <= 0) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Cannot adjust a salary that is already fully paid.',
                ], 422);
            }

            $bonus = round((float) ($validated['bonus_amount'] ?? 0), 2);
            $deduction = round((float) ($validated['deduction_amount'] ?? 0), 2);
            $loanDeduction = round((float) $payroll->loan_deduction, 2);
            $newNet = max(0, round((float) $payroll->base_salary + $bonus - $deduction - $loanDeduction, 2));
            $alreadyPaid = round((float) $payroll->payments()->sum('amount'), 2);

            if ($newNet < $alreadyPaid) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Net salary (৳' . number_format($newNet, 2) . ') cannot be less than already paid amount (৳' . number_format($alreadyPaid, 2) . ').',
                ], 422);
            }

            $payroll->update([
                'bonus_amount'         => $bonus,
                'deduction_amount'     => $deduction,
                'deduction_note'       => $validated['deduction_note'] ?? null,
                'deduction_overridden' => true,
            ]);

            $this->recalculatePayroll($payroll, syncBonuses: false);
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Salary adjustments updated successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Record an Advance, Mid-Month Installment, or Final Settlement payment.
     */
    public function addPayment(Request $request, string $id)
    {
        $validated = $request->validate([
            'amount'         => 'required|numeric|min:0.01',
            'payment_date'   => 'required|date',
            'payment_type'   => 'required|in:advance,installment,final_settlement',
            'payment_method' => 'required|string|max:50',
            'reference_no'   => 'nullable|string|max:100',
            'note'           => 'nullable|string|max:1000',
        ]);

        try {
            DB::beginTransaction();

            $payroll = HrPayroll::lockForUpdate()->findOrFail($id);
            $amount = round((float) $validated['amount'], 2);
            $dueAmount = round((float) $payroll->due_amount, 2);

            if ($dueAmount <= 0) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'This month\'s salary is already fully paid.',
                ], 422);
            }

            if ($amount > $dueAmount) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Payment amount cannot exceed remaining due salary (৳' . number_format($dueAmount, 2) . ').',
                ], 422);
            }

            HrPayrollPayment::create([
                'branch_id'      => (int) $payroll->branch_id,
                'payroll_id'     => $payroll->id,
                'employee_id'    => $payroll->employee_id,
                'amount'         => $amount,
                'payment_date'   => $validated['payment_date'],
                'payment_type'   => $validated['payment_type'],
                'payment_method' => $validated['payment_method'],
                'reference_no'   => $validated['reference_no'] ?? null,
                'note'           => $validated['note'] ?? null,
                'paid_by'        => auth('admin')->id(),
            ]);

            $this->recalculatePayroll($payroll);
            DB::commit();

            $payroll->refresh();
            $msg = $payroll->status === 'paid'
                ? 'Salary fully settled! Banking Payslip is now unlocked.'
                : 'Salary payment recorded. Remaining due: ৳' . number_format((float) $payroll->due_amount, 2);

            return response()->json([
                'success' => true,
                'message' => $msg,
                'status'  => $payroll->status,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * One-Click Loan Adjustment for a single employee's monthly payroll.
     */
    public function adjustLoan(string $id)
    {
        try {
            DB::beginTransaction();

            $payroll = HrPayroll::with('employee')->lockForUpdate()->findOrFail($id);
            $result = $this->applyActiveLoanAdjustmentToPayroll($payroll, (int) auth('admin')->id());

            if (!$result['success']) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], 422);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $result['message'],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Bulk One-Click Loan Adjustment for all employees with active unpaid installments in the selected month.
     */
    public function adjustAllLoans(Request $request)
    {
        $validated = $request->validate([
            'year'      => 'required|integer|min:2020|max:2100',
            'month'     => 'required|integer|min:1|max:12',
            'branch_id' => 'nullable|integer|exists:branches,id',
        ]);

        $year = (int) $validated['year'];
        $month = (int) $validated['month'];
        $branchId = !empty($validated['branch_id']) ? (int) $validated['branch_id'] : 0;
        $adminId = (int) auth('admin')->id();

        $eligibleEmployeeIds = HrLoanInstallment::where('year', $year)
            ->where('month', $month)
            ->where('status', 'unpaid')
            ->whereHas('loan', fn ($q) => $q->where('status', 'active'))
            ->when($branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
            ->pluck('employee_id')
            ->unique()
            ->values();

        if ($eligibleEmployeeIds->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No active unpaid loan installments found for this month.',
            ], 422);
        }

        $adjustedCount = 0;
        $totalDeducted = 0.0;
        $skipped = [];

        DB::transaction(function () use ($eligibleEmployeeIds, $year, $month, $adminId, &$adjustedCount, &$totalDeducted, &$skipped) {
            foreach ($eligibleEmployeeIds as $empId) {
                $payroll = HrPayroll::with('employee')
                    ->where('employee_id', $empId)
                    ->where('year', $year)
                    ->where('month', $month)
                    ->lockForUpdate()
                    ->first();

                if (!$payroll) {
                    $empName = HrEmployee::where('id', $empId)->value('name') ?? ('Emp#' . $empId);
                    $skipped[] = "{$empName} (Payroll not generated yet)";
                    continue;
                }

                $res = $this->applyActiveLoanAdjustmentToPayroll($payroll, $adminId);
                if ($res['success']) {
                    $adjustedCount++;
                    $totalDeducted = round($totalDeducted + $res['amount'], 2);
                } else {
                    $skipped[] = ($payroll->employee?->name ?? ('Emp#' . $empId)) . ' (' . $res['message'] . ')';
                }
            }
        });

        if ($adjustedCount === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Could not adjust any loan. ' . implode('; ', $skipped),
            ], 422);
        }

        $msg = "Loan adjusted for {$adjustedCount} employee(s) — Total deducted: ৳" . number_format($totalDeducted, 2) . '.';
        if (!empty($skipped)) {
            $msg .= ' Skipped: ' . implode('; ', $skipped);
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
        ]);
    }

    /**
     * Core atomic helper: checks active loans & unpaid installments for payroll's (year, month) and deducts from salary.
     *
     * @return array{success:bool, message:string, amount:float}
     */
    private function applyActiveLoanAdjustmentToPayroll(HrPayroll $payroll, int $adminId): array
    {
        // Only check employees who have an ACTIVE loan with an UNPAID installment in this (year, month)
        $installments = HrLoanInstallment::with('loan')
            ->where('employee_id', $payroll->employee_id)
            ->where('year', $payroll->year)
            ->where('month', $payroll->month)
            ->where('status', 'unpaid')
            ->whereHas('loan', fn ($q) => $q->where('status', 'active'))
            ->lockForUpdate()
            ->get();

        if ($installments->isEmpty()) {
            return [
                'success' => false,
                'message' => 'No unpaid active loan installment due for this month (already paid or no active loan).',
                'amount'  => 0.0,
            ];
        }

        $totalToDeduct = round((float) $installments->sum('amount'), 2);
        $currentDue = round((float) $payroll->due_amount, 2);

        if ($currentDue < $totalToDeduct) {
            return [
                'success' => false,
                'message' => 'Remaining payable salary (৳' . number_format($currentDue, 2) . ') is less than loan installment (৳' . number_format($totalToDeduct, 2) . ').',
                'amount'  => 0.0,
            ];
        }

        $periodLabel = Carbon::createFromDate((int) $payroll->year, (int) $payroll->month, 1)->format('F Y');
        $today = now()->toDateString();
        $labels = [];

        foreach ($installments as $inst) {
            $loanNo = $inst->loan?->loan_no ?? ('LN#' . $inst->loan_id);
            $totalM = (int) ($inst->loan?->total_months ?? 0);
            $labels[] = "{$loanNo} (Inst. #{$inst->installment_no}" . ($totalM > 0 ? "/{$totalM}" : '') . ')';

            $inst->update([
                'paid_amount'    => round((float) $inst->amount, 2),
                'status'         => 'paid',
                'payment_source' => 'salary_adjustment',
                'payroll_id'     => $payroll->id,
                'payment_date'   => $today,
                'payment_method' => 'Salary Deduction',
                'reference_no'   => $payroll->payslip_no,
                'note'           => "Auto-deducted from {$periodLabel} salary ({$payroll->payslip_no})",
                'paid_by'        => $adminId,
            ]);

            if ($inst->loan) {
                $inst->loan->recalculateProgress();
            }
        }

        $payroll->update([
            'loan_deduction' => round((float) $payroll->loan_deduction + $totalToDeduct, 2),
        ]);

        $this->recalculatePayroll($payroll, syncBonuses: false);

        return [
            'success' => true,
            'message' => 'Loan adjusted: ৳' . number_format($totalToDeduct, 2) . ' deducted for ' . implode(', ', $labels) . '.',
            'amount'  => $totalToDeduct,
        ];
    }

    /**
     * Return JSON payment / advance history for a monthly payroll.
     */
    public function paymentHistory(string $id)
    {
        $payroll = HrPayroll::with([
            'employee.branch',
            'payments'         => fn ($q) => $q->with('payer')->orderBy('payment_date')->orderBy('id'),
            'loanInstallments' => fn ($q) => $q->with('loan')->orderBy('installment_no'),
        ])->findOrFail($id);

        return response()->json([
            'payslip_no'       => $payroll->payslip_no,
            'period'           => Carbon::createFromDate($payroll->year, $payroll->month, 1)->format('F Y'),
            'employee'         => $payroll->employee?->name ?? '-',
            'base_salary'      => number_format((float) $payroll->base_salary, 2),
            'bonus_amount'     => number_format((float) $payroll->bonus_amount, 2),
            'deduction_amount' => number_format((float) $payroll->deduction_amount, 2),
            'deduction_note'   => $payroll->deduction_note ?: '',
            'loan_deduction'   => number_format((float) $payroll->loan_deduction, 2),
            'net_salary'       => number_format((float) $payroll->net_salary, 2),
            'paid_amount'      => number_format((float) $payroll->paid_amount, 2),
            'due_amount'       => number_format((float) $payroll->due_amount, 2),
            'status'           => $payroll->status,
            'loan_deductions'  => $payroll->loanInstallments->map(fn ($inst) => [
                'loan_no'        => $inst->loan?->loan_no ?? ('LN#' . $inst->loan_id),
                'installment_no' => (int) $inst->installment_no,
                'total_months'   => (int) ($inst->loan?->total_months ?? 0),
                'amount'         => number_format((float) $inst->paid_amount, 2),
                'date'           => $inst->payment_date?->format('d M, Y') ?? '-',
            ]),
            'payments'         => $payroll->payments->map(fn ($p) => [
                'date'      => $p->payment_date?->format('d M, Y') ?? '-',
                'type'      => ucwords(str_replace('_', ' ', (string) $p->payment_type)),
                'method'    => $p->payment_method ?: 'Cash',
                'reference' => $p->reference_no ?: '-',
                'note'      => $p->note ?: '-',
                'paid_by'   => $p->payer?->name ?? 'Admin',
                'amount'    => number_format((float) $p->amount, 2),
            ]),
        ]);
    }

    /**
     * Convert numeric amount to English words (for Banking Payslip).
     */
    private function amountToWords(float $amount): string
    {
        $taka = (int) floor($amount);
        $poisha = (int) round(($amount - $taka) * 100);

        $words = $this->intToWords($taka) . ' Taka';
        if ($poisha > 0) {
            $words .= ' and ' . $this->intToWords($poisha) . ' Poisha';
        }

        return ucfirst($words) . ' Only';
    }

    private function intToWords(int $num): string
    {
        if ($num === 0) {
            return 'zero';
        }

        $ones = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten',
            'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
        $tens = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];

        $parts = [];
        if ($num >= 10000000) {
            $parts[] = $this->intToWords((int) floor($num / 10000000)) . ' crore';
            $num %= 10000000;
        }
        if ($num >= 100000) {
            $parts[] = $this->intToWords((int) floor($num / 100000)) . ' lac';
            $num %= 100000;
        }
        if ($num >= 1000) {
            $parts[] = $this->intToWords((int) floor($num / 1000)) . ' thousand';
            $num %= 1000;
        }
        if ($num >= 100) {
            $parts[] = $ones[(int) floor($num / 100)] . ' hundred';
            $num %= 100;
        }
        if ($num >= 20) {
            $str = $tens[(int) floor($num / 10)];
            if ($num % 10 > 0) {
                $str .= ' ' . $ones[$num % 10];
            }
            $parts[] = $str;
        } elseif ($num > 0) {
            $parts[] = $ones[$num];
        }

        return implode(' ', $parts);
    }

    /**
     * Banking-Standard Payslip (Print View) — ONLY available when Full Paid.
     */
    public function payslip(string $id)
    {
        $payroll = HrPayroll::with([
            'employee.branch',
            'payments'         => fn ($q) => $q->with('payer')->orderBy('payment_date')->orderBy('id'),
            'loanInstallments' => fn ($q) => $q->with('loan')->orderBy('installment_no'),
        ])->findOrFail($id);

        if ($payroll->status !== 'paid' || (float) $payroll->due_amount > 0) {
            return redirect()->route('admin.hr.payroll.index', [
                'year'  => $payroll->year,
                'month' => $payroll->month,
            ])->with('error', 'Payslip can only be generated after the month\'s salary is 100% paid.');
        }

        $setting = WebSetting::first();
        $periodLabel = Carbon::createFromDate($payroll->year, $payroll->month, 1)->format('F Y');
        $amountInWords = $this->amountToWords((float) $payroll->net_salary);
        $bonuses = HrBonus::where('employee_id', $payroll->employee_id)
            ->where('year', $payroll->year)
            ->where('month', $payroll->month)
            ->get();
        $loanInstallments = $payroll->loanInstallments;
        $isPdf = false;

        return view('admin.hr.payroll.payslip', compact('payroll', 'setting', 'periodLabel', 'amountInWords', 'bonuses', 'loanInstallments', 'isPdf'));
    }

    /**
     * Download Banking-Standard Payslip as PDF — ONLY available when Full Paid.
     */
    public function payslipPdf(string $id)
    {
        $payroll = HrPayroll::with([
            'employee.branch',
            'payments'         => fn ($q) => $q->with('payer')->orderBy('payment_date')->orderBy('id'),
            'loanInstallments' => fn ($q) => $q->with('loan')->orderBy('installment_no'),
        ])->findOrFail($id);

        if ($payroll->status !== 'paid' || (float) $payroll->due_amount > 0) {
            abort(422, 'Payslip PDF can only be generated when salary is fully paid.');
        }

        $setting = WebSetting::first();
        $periodLabel = Carbon::createFromDate($payroll->year, $payroll->month, 1)->format('F Y');
        $amountInWords = $this->amountToWords((float) $payroll->net_salary);
        $bonuses = HrBonus::where('employee_id', $payroll->employee_id)
            ->where('year', $payroll->year)
            ->where('month', $payroll->month)
            ->get();
        $loanInstallments = $payroll->loanInstallments;
        $isPdf = true;

        $pdf = Pdf::loadView('admin.hr.payroll.payslip', compact('payroll', 'setting', 'periodLabel', 'amountInWords', 'bonuses', 'loanInstallments', 'isPdf'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('Payslip-' . $payroll->payslip_no . '.pdf');
    }
}
