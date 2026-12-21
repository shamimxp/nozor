<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\HrBonus;
use App\Models\HrEmployee;
use App\Models\HrPayroll;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class HrBonusController extends Controller
{
    use AuthorizesAdminModule;

    public function __construct()
    {
        $this->authorizeAdminModule('hr', [
            'hr.payroll' => ['store', 'update', 'destroy'],
        ]);
    }

    /**
     * Sync an employee's monthly hr_payrolls.bonus_amount from hr_bonuses (if payroll exists).
     */
    private function syncPayrollBonus(int $employeeId, int $year, int $month): void
    {
        $payroll = HrPayroll::where('employee_id', $employeeId)
            ->where('year', $year)
            ->where('month', $month)
            ->lockForUpdate()
            ->first();

        if (!$payroll) {
            return;
        }

        $totalBonus = round((float) HrBonus::where('employee_id', $employeeId)
            ->where('year', $year)
            ->where('month', $month)
            ->sum('amount'), 2);

        $net = max(0, round((float) $payroll->base_salary + $totalBonus - (float) $payroll->deduction_amount - (float) $payroll->loan_deduction, 2));
        $paid = round((float) $payroll->payments()->sum('amount'), 2);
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
            'bonus_amount' => $totalBonus,
            'net_salary'   => $net,
            'paid_amount'  => $paid,
            'due_amount'   => $due,
            'status'       => $status,
            'paid_at'      => $paidAt,
        ]);
    }

    public function index(Request $request)
    {
        $year = $request->filled('year') ? (int) $request->input('year') : (int) date('Y');
        $month = $request->filled('month') ? (int) $request->input('month') : (int) date('n');
        $canPayroll = auth('admin')->user()->can('hr.payroll');

        if ($request->ajax()) {
            $query = HrBonus::with(['employee.branch'])
                ->orderByDesc('year')
                ->orderByDesc('month')
                ->latest('id');

            if ($request->filled('year')) {
                $query->where('year', (int) $request->input('year'));
            }
            if ($request->filled('month')) {
                $query->where('month', (int) $request->input('month'));
            }

            if ($request->filled('branch_id')) {
                $query->where('branch_id', (int) $request->branch_id);
            }
            if ($request->filled('employee_id')) {
                $query->where('employee_id', (int) $request->employee_id);
            }

            $search = trim((string) ($request->input('search_text') ?: $request->input('search.value', '')));
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'LIKE', "%{$search}%")
                        ->orWhere('note', 'LIKE', "%{$search}%")
                        ->orWhereHas('employee', fn ($eq) => $eq->where('name', 'LIKE', "%{$search}%")->orWhere('employee_code', 'LIKE', "%{$search}%"));
                });
            }

            $summary = [
                'total_count'  => (clone $query)->reorder()->count(),
                'total_amount' => number_format((float) (clone $query)->reorder()->sum('amount'), 2),
            ];

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('employee_info', function ($r) {
                    $emp = $r->employee;

                    return '<strong>' . e($emp?->name ?? 'Deleted') . '</strong>'
                        . ' <span class="badge badge-light-primary">' . e($emp?->employee_code ?? '-') . '</span>'
                        . '<div class="small text-muted">' . e($emp?->branch?->name ?? 'Main Branch') . '</div>';
                })
                ->addColumn('period', function ($r) {
                    $label = Carbon::createFromDate((int) $r->year, (int) $r->month, 1)->format('F Y');

                    return '<span class="badge badge-light-primary font-weight-bold text-nowrap">' . e($label) . '</span>';
                })
                ->editColumn('title', fn ($r) => '<strong class="text-dark">' . e($r->title) . '</strong>')
                ->addColumn('calculation', function ($r) {
                    if ($r->amount_type === 'percentage') {
                        return '<span class="badge badge-light-info">' . rtrim(rtrim(number_format((float) $r->rate, 2), '0'), '.') . '% of Basic</span>';
                    }

                    return '<span class="badge badge-light-secondary">Fixed Amount</span>';
                })
                ->editColumn('amount', fn ($r) => '<strong class="text-success">+ ৳' . number_format((float) $r->amount, 2) . '</strong>')
                ->editColumn('note', fn ($r) => e($r->note ?: '-'))
                ->addColumn('action', function ($r) use ($canPayroll) {
                    if (!$canPayroll) {
                        return '';
                    }

                    return '<div class="d-inline-flex align-items-center justify-content-end" style="gap: 5px;">'
                        . '<button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center text-nowrap editBonusBtn" style="gap: 4px;"'
                        . ' data-id="' . $r->id . '"'
                        . ' data-employee="' . e($r->employee?->name ?? '-') . '"'
                        . ' data-salary="' . round((float) ($r->employee?->monthly_salary ?? 0), 2) . '"'
                        . ' data-year="' . (int) $r->year . '"'
                        . ' data-month="' . (int) $r->month . '"'
                        . ' data-title="' . e($r->title) . '"'
                        . ' data-amount-type="' . e($r->amount_type) . '"'
                        . ' data-rate="' . round((float) $r->rate, 2) . '"'
                        . ' data-note="' . e($r->note ?? '') . '">'
                        . '<i data-feather="edit-2"></i><span>Edit</span></button>'
                        . '<button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center deleteBonusBtn" data-id="' . $r->id . '" data-title="' . e($r->title) . '"><i data-feather="trash-2"></i></button>'
                        . '</div>';
                })
                ->rawColumns(['employee_info', 'period', 'title', 'calculation', 'amount', 'action'])
                ->with(['summary' => $summary])
                ->make(true);
        }

        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();
        $employees = HrEmployee::where('status', 'active')->orderBy('name')->get();
        $monthName = Carbon::createFromDate($year, $month, 1)->format('F Y');

        return view('admin.hr.bonuses.index', compact('year', 'month', 'monthName', 'branches', 'employees'));
    }

    /**
     * Add Bonus for a Single Employee OR Bulk for All Active Employees (in selected branch).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'target'      => 'required|in:single,all',
            'employee_id' => 'required_if:target,single|nullable|integer|exists:hr_employees,id',
            'branch_id'   => 'nullable|integer|exists:branches,id',
            'year'        => 'required|integer|min:2020|max:2100',
            'month'       => 'required|integer|min:1|max:12',
            'title'       => 'required|string|max:255',
            'amount_type' => 'required|in:fixed,percentage',
            'rate'        => 'required|numeric|min:0.01',
            'note'        => 'nullable|string|max:500',
        ]);

        $year = (int) $validated['year'];
        $month = (int) $validated['month'];
        $adminId = auth('admin')->id();

        if ($validated['target'] === 'single') {
            $targets = HrEmployee::where('id', (int) $validated['employee_id'])->get();
        } else {
            $q = HrEmployee::where('status', 'active');
            if (!empty($validated['branch_id'])) {
                $q->where('branch_id', (int) $validated['branch_id']);
            }
            $targets = $q->get();
        }

        if ($targets->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No active employees found for this bonus.'], 422);
        }

        DB::transaction(function () use ($targets, $validated, $year, $month, $adminId) {
            foreach ($targets as $emp) {
                $rate = round((float) $validated['rate'], 2);
                $amount = $validated['amount_type'] === 'percentage'
                    ? round(((float) $emp->monthly_salary * $rate) / 100, 2)
                    : $rate;

                HrBonus::create([
                    'branch_id'   => (int) $emp->branch_id,
                    'employee_id' => $emp->id,
                    'year'        => $year,
                    'month'       => $month,
                    'title'       => trim($validated['title']),
                    'amount_type' => $validated['amount_type'],
                    'rate'        => $rate,
                    'amount'      => $amount,
                    'note'        => $validated['note'] ?? null,
                    'created_by'  => $adminId,
                ]);

                $this->syncPayrollBonus($emp->id, $year, $month);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Bonus added for ' . $targets->count() . ' employee(s) and synced to Payroll.',
        ]);
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'year'        => 'required|integer|min:2020|max:2100',
            'month'       => 'required|integer|min:1|max:12',
            'title'       => 'required|string|max:255',
            'amount_type' => 'required|in:fixed,percentage',
            'rate'        => 'required|numeric|min:0.01',
            'note'        => 'nullable|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($id, $validated) {
                $bonus = HrBonus::with('employee')->findOrFail($id);
                $emp = $bonus->employee;
                $oldYear = (int) $bonus->year;
                $oldMonth = (int) $bonus->month;
                $newYear = (int) $validated['year'];
                $newMonth = (int) $validated['month'];
                $rate = round((float) $validated['rate'], 2);
                $newAmount = $validated['amount_type'] === 'percentage'
                    ? round(((float) ($emp?->monthly_salary ?? 0) * $rate) / 100, 2)
                    : $rate;

                // Ensure modifying/moving bonus won't push old month's net salary below already paid amount
                $oldPayroll = HrPayroll::where('employee_id', $bonus->employee_id)
                    ->where('year', $oldYear)
                    ->where('month', $oldMonth)
                    ->lockForUpdate()
                    ->first();

                if ($oldPayroll) {
                    $otherBonuses = round((float) HrBonus::where('employee_id', $bonus->employee_id)
                        ->where('year', $oldYear)
                        ->where('month', $oldMonth)
                        ->where('id', '!=', $bonus->id)
                        ->sum('amount'), 2);
                    $remainingBonusForOldMonth = ($oldYear === $newYear && $oldMonth === $newMonth)
                        ? round($otherBonuses + $newAmount, 2)
                        : $otherBonuses;
                    $newNet = max(0, round((float) $oldPayroll->base_salary + $remainingBonusForOldMonth - (float) $oldPayroll->deduction_amount, 2));
                    $paid = round((float) $oldPayroll->payments()->sum('amount'), 2);

                    if ($newNet < $paid) {
                        throw new \RuntimeException('Cannot reduce or move this bonus because salary has already been paid (৳' . number_format($paid, 2) . ').');
                    }
                }

                $bonus->update([
                    'year'        => $newYear,
                    'month'       => $newMonth,
                    'title'       => trim($validated['title']),
                    'amount_type' => $validated['amount_type'],
                    'rate'        => $rate,
                    'amount'      => $newAmount,
                    'note'        => $validated['note'] ?? null,
                ]);

                $this->syncPayrollBonus((int) $bonus->employee_id, $oldYear, $oldMonth);
                if ($oldYear !== $newYear || $oldMonth !== $newMonth) {
                    $this->syncPayrollBonus((int) $bonus->employee_id, $newYear, $newMonth);
                }
            });
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Bonus updated and Payroll recalculated.',
        ]);
    }

    public function destroy(string $id)
    {
        try {
            DB::transaction(function () use ($id) {
                $bonus = HrBonus::findOrFail($id);
                $empId = (int) $bonus->employee_id;
                $year = (int) $bonus->year;
                $month = (int) $bonus->month;

                // Ensure removing bonus won't push net salary below already paid amount
                $payroll = HrPayroll::where('employee_id', $empId)->where('year', $year)->where('month', $month)->lockForUpdate()->first();
                if ($payroll) {
                    $newBonus = max(0, round((float) HrBonus::where('employee_id', $empId)->where('year', $year)->where('month', $month)->where('id', '!=', $bonus->id)->sum('amount'), 2));
                    $newNet = max(0, round((float) $payroll->base_salary + $newBonus - (float) $payroll->deduction_amount, 2));
                    $paid = round((float) $payroll->payments()->sum('amount'), 2);
                    if ($newNet < $paid) {
                        throw new \RuntimeException('Cannot delete this bonus because salary has already been paid including it.');
                    }
                }

                $bonus->delete();
                $this->syncPayrollBonus($empId, $year, $month);
            });
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Bonus deleted and Payroll recalculated.',
        ]);
    }
}
