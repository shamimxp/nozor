<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\HrEmployee;
use App\Models\HrLoan;
use App\Models\HrLoanInstallment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class HrLoanController extends Controller
{
    use AuthorizesAdminModule;

    public function __construct()
    {
        $this->authorizeAdminModule('hr', [
            'hr.list'    => ['index', 'history'],
            'hr.create'  => ['store'],
            'hr.edit'    => ['update'],
            'hr.approve' => ['activate'],
            'hr.payroll' => ['payInstallment'],
            'hr.delete'  => ['destroy'],
        ]);
    }

    public function index(Request $request)
    {
        $admin = auth('admin')->user();
        $canCreate = $admin->can('hr.create');
        $canEdit = $admin->can('hr.edit');
        $canApprove = $admin->can('hr.approve');
        $canPayroll = $admin->can('hr.payroll');
        $canDelete = $admin->can('hr.delete');

        if ($request->ajax()) {
            $query = HrLoan::with(['employee.branch', 'installments' => fn ($q) => $q->orderBy('installment_no')])
                ->latest('id');

            if ($request->filled('branch_id')) {
                $query->where('branch_id', (int) $request->branch_id);
            }
            if ($request->filled('employee_id')) {
                $query->where('employee_id', (int) $request->employee_id);
            }
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $search = trim((string) ($request->input('search_text') ?: $request->input('search.value', '')));
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('loan_no', 'LIKE', "%{$search}%")
                        ->orWhere('note', 'LIKE', "%{$search}%")
                        ->orWhereHas('employee', function ($eq) use ($search) {
                            $eq->where('name', 'LIKE', "%{$search}%")
                                ->orWhere('employee_code', 'LIKE', "%{$search}%")
                                ->orWhere('phone', 'LIKE', "%{$search}%");
                        });
                });
            }

            $summary = [
                'active_count'      => (clone $query)->reorder()->where('status', 'active')->count(),
                'total_principal'   => number_format((float) (clone $query)->reorder()->whereIn('status', ['active', 'completed'])->sum('loan_amount'), 2),
                'total_recovered'   => number_format((float) (clone $query)->reorder()->sum('paid_amount'), 2),
                'total_outstanding' => number_format((float) (clone $query)->reorder()->where('status', 'active')->sum('remaining_amount'), 2),
            ];

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('loan_no_col', function ($r) {
                    $html = '<strong class="text-nowrap">' . e($r->loan_no) . '</strong>';
                    if ($r->note) {
                        $html .= '<div class="small text-muted text-truncate" style="max-width: 150px;" title="' . e($r->note) . '">' . e($r->note) . '</div>';
                    }

                    return $html;
                })
                ->addColumn('employee_info', function ($r) {
                    $emp = $r->employee;
                    $branch = $emp?->branch?->name ?? 'Main Branch';

                    return '<div class="d-flex align-items-center flex-wrap" style="gap: 4px;">'
                        . '<strong class="text-nowrap">' . e($emp?->name ?? 'Deleted') . '</strong>'
                        . '<span class="badge badge-light-primary" style="font-size: 10.5px;">' . e($emp?->employee_code ?? '-') . '</span>'
                        . '</div>'
                        . '<div class="small text-muted text-nowrap">' . e($emp?->designation ?: 'Staff') . ' &bull; ' . e($branch) . '</div>';
                })
                ->addColumn('loan_amount_col', fn ($r) => '<strong class="text-nowrap">৳' . number_format((float) $r->loan_amount, 2) . '</strong>')
                ->addColumn('installment_info', function ($r) {
                    return '<strong class="text-nowrap">৳' . number_format((float) $r->monthly_installment, 2) . '/mo</strong>'
                        . '<div class="small text-muted text-nowrap">' . (int) $r->total_months . ' month(s)</div>';
                })
                ->addColumn('period_range', function ($r) {
                    return '<span class="text-nowrap font-weight-bold" style="font-size: 12.5px;">' . e($r->start_period_label) . ' &rarr; ' . e($r->end_period_label) . '</span>';
                })
                ->addColumn('progress_col', function ($r) {
                    $total = max(0.01, (float) $r->loan_amount);
                    $pct = min(100, (int) round(((float) $r->paid_amount / $total) * 100));
                    $barCls = $r->status === 'completed' ? 'bg-success' : ($r->status === 'active' ? 'bg-primary' : 'bg-secondary');

                    return '<div style="min-width: 145px; max-width: 190px;">'
                        . '<div class="small d-flex justify-content-between">'
                        . '<span class="text-success font-weight-bold text-nowrap">Paid: ৳' . number_format((float) $r->paid_amount, 2) . '</span>'
                        . '<span class="text-muted text-nowrap ml-1">' . (int) $r->paid_months . '/' . (int) $r->total_months . '</span>'
                        . '</div>'
                        . '<div class="progress my-25" style="height: 5px;">'
                        . '<div class="progress-bar ' . $barCls . '" style="width:' . $pct . '%"></div>'
                        . '</div>'
                        . '<div class="small text-nowrap ' . ((float) $r->remaining_amount > 0 ? 'text-danger' : 'text-muted') . '">Due: ৳' . number_format((float) $r->remaining_amount, 2) . '</div>'
                        . '</div>';
                })
                ->addColumn('status_badge', function ($r) {
                    $map = [
                        'pending'   => ['warning', 'Pending'],
                        'active'    => ['primary', 'Active'],
                        'completed' => ['success', 'Completed'],
                    ];
                    [$cls, $label] = $map[$r->status] ?? ['secondary', ucfirst((string) $r->status)];

                    return '<span class="badge badge-light-' . $cls . ' text-uppercase font-weight-bold">' . $label . '</span>';
                })
                ->addColumn('action', function ($r) use ($canEdit, $canApprove, $canPayroll, $canDelete) {
                    $html = '<div class="d-inline-flex align-items-center flex-nowrap justify-content-end loan-action-group" style="gap: 4px;">';

                    if ($r->status === 'pending') {
                        if ($canApprove) {
                            $html .= '<button type="button" class="btn btn-sm btn-success loan-act-btn d-inline-flex align-items-center text-nowrap activateLoanBtn"'
                                . ' data-id="' . $r->id . '"'
                                . ' data-loan-no="' . e($r->loan_no) . '"'
                                . ' data-employee="' . e($r->employee?->name ?? '') . '" title="Activate Loan">'
                                . '<i data-feather="check-circle"></i><span>Activate</span></button>';
                        }
                        if ($canEdit) {
                            $html .= '<button type="button" class="btn btn-sm btn-outline-primary loan-act-btn d-inline-flex align-items-center text-nowrap editLoanBtn"'
                                . ' data-id="' . $r->id . '"'
                                . ' data-employee-id="' . (int) $r->employee_id . '"'
                                . ' data-amount="' . round((float) $r->loan_amount, 2) . '"'
                                . ' data-months="' . (int) $r->total_months . '"'
                                . ' data-start-year="' . (int) $r->start_year . '"'
                                . ' data-start-month="' . (int) $r->start_month . '"'
                                . ' data-note="' . e($r->note ?? '') . '" title="Edit Loan">'
                                . '<i data-feather="edit-2"></i><span>Edit</span></button>';
                        }
                    }

                    if ($r->status === 'active' && $canPayroll) {
                        $unpaidList = $r->installments
                            ->where('status', 'unpaid')
                            ->values()
                            ->map(fn ($inst) => [
                                'id'             => $inst->id,
                                'installment_no' => (int) $inst->installment_no,
                                'period'         => $inst->period_label,
                                'amount'         => round((float) $inst->amount, 2),
                            ]);

                        if ($unpaidList->isNotEmpty()) {
                            $html .= '<button type="button" class="btn btn-sm btn-success loan-act-btn d-inline-flex align-items-center text-nowrap payInstallmentBtn"'
                                . ' data-id="' . $r->id . '"'
                                . ' data-loan-no="' . e($r->loan_no) . '"'
                                . ' data-employee="' . e($r->employee?->name ?? '') . '"'
                                . ' data-installments=\'' . e($unpaidList->toJson()) . '\' title="Pay Installment Manually">'
                                . '<i data-feather="dollar-sign"></i><span>Pay</span></button>';
                        }
                    }

                    $html .= '<button type="button" class="btn btn-sm btn-outline-info loan-act-btn d-inline-flex align-items-center text-nowrap historyLoanBtn"'
                        . ' data-id="' . $r->id . '"'
                        . ' data-loan-no="' . e($r->loan_no) . '" title="View Installment History">'
                        . '<i data-feather="clock"></i><span>History</span></button>';

                    if ($canDelete && $r->status !== 'completed') {
                        $hasPaid = (float) $r->paid_amount > 0;
                        $html .= '<button type="button" class="btn btn-sm btn-outline-danger loan-act-btn d-inline-flex align-items-center text-nowrap deleteLoanBtn"'
                            . ' data-id="' . $r->id . '"'
                            . ' data-loan-no="' . e($r->loan_no) . '"'
                            . ' data-has-paid="' . ($hasPaid ? '1' : '0') . '" title="Delete Loan">'
                            . '<i data-feather="trash-2"></i><span>Delete</span></button>';
                    }

                    $html .= '</div>';

                    return $html;
                })
                ->rawColumns(['loan_no_col', 'employee_info', 'loan_amount_col', 'installment_info', 'period_range', 'progress_col', 'status_badge', 'action'])
                ->with(['summary' => $summary])
                ->make(true);
        }

        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();
        $employees = HrEmployee::with('branch')->where('status', 'active')->orderBy('name')->get();

        return view('admin.hr.loans.index', compact('branches', 'employees', 'canCreate'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:hr_employees,id',
            'loan_amount' => 'required|numeric|min:1|max:999999999.99',
            'total_months' => 'required|integer|min:1|max:120',
            'start_year'  => 'required|integer|min:2020|max:2100',
            'start_month' => 'required|integer|min:1|max:12',
            'note'        => 'nullable|string|max:1000',
        ]);

        try {
            $loan = DB::transaction(function () use ($validated) {
                $employee = HrEmployee::findOrFail($validated['employee_id']);
                $amount = round((float) $validated['loan_amount'], 2);
                $months = (int) $validated['total_months'];
                $startYear = (int) $validated['start_year'];
                $startMonth = (int) $validated['start_month'];
                $monthlyInstallment = round($amount / $months, 2);

                $loan = HrLoan::create([
                    'branch_id'           => (int) $employee->branch_id,
                    'employee_id'         => $employee->id,
                    'loan_no'             => HrLoan::generateLoanNo($startYear, $startMonth),
                    'loan_amount'         => $amount,
                    'total_months'        => $months,
                    'monthly_installment' => $monthlyInstallment,
                    'start_year'          => $startYear,
                    'start_month'         => $startMonth,
                    'paid_amount'         => 0,
                    'remaining_amount'    => $amount,
                    'paid_months'         => 0,
                    'status'              => 'pending',
                    'note'                => $validated['note'] ?? null,
                    'created_by'          => auth('admin')->id(),
                ]);

                $loan->syncSchedule();

                return $loan;
            });

            return response()->json([
                'success' => true,
                'message' => "Loan {$loan->loan_no} saved as Pending. Activate it when ready to start deductions.",
                'data'    => $loan,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:hr_employees,id',
            'loan_amount' => 'required|numeric|min:1|max:999999999.99',
            'total_months' => 'required|integer|min:1|max:120',
            'start_year'  => 'required|integer|min:2020|max:2100',
            'start_month' => 'required|integer|min:1|max:12',
            'note'        => 'nullable|string|max:1000',
        ]);

        try {
            DB::beginTransaction();

            $loan = HrLoan::lockForUpdate()->findOrFail($id);
            if ($loan->status !== 'pending') {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Active or completed loans cannot be edited.',
                ], 422);
            }

            $employee = HrEmployee::findOrFail($validated['employee_id']);
            $amount = round((float) $validated['loan_amount'], 2);
            $months = (int) $validated['total_months'];
            $monthlyInstallment = round($amount / $months, 2);

            $loan->update([
                'branch_id'           => (int) $employee->branch_id,
                'employee_id'         => $employee->id,
                'loan_amount'         => $amount,
                'total_months'        => $months,
                'monthly_installment' => $monthlyInstallment,
                'start_year'          => (int) $validated['start_year'],
                'start_month'         => (int) $validated['start_month'],
                'remaining_amount'    => $amount,
                'note'                => $validated['note'] ?? null,
            ]);

            $loan->syncSchedule();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Loan {$loan->loan_no} updated successfully.",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function activate(string $id)
    {
        try {
            DB::beginTransaction();

            $loan = HrLoan::lockForUpdate()->findOrFail($id);
            if ($loan->status !== 'pending') {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Only pending loans can be activated.',
                ], 422);
            }

            $loan->update([
                'status'       => 'active',
                'activated_by' => auth('admin')->id(),
                'activated_at' => now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Loan {$loan->loan_no} is now Active. Installments can be deducted via Salary Adjustment or Manual Payment.",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function payInstallment(Request $request, string $id)
    {
        $validated = $request->validate([
            'installment_id' => 'required|integer|exists:hr_loan_installments,id',
            'payment_date'   => 'required|date',
            'payment_method' => 'required|string|max:50',
            'reference_no'   => 'nullable|string|max:100',
            'note'           => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $loan = HrLoan::lockForUpdate()->findOrFail($id);
            if ($loan->status !== 'active') {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Installment payments can only be recorded for Active loans.',
                ], 422);
            }

            $installment = HrLoanInstallment::where('id', (int) $validated['installment_id'])
                ->where('loan_id', $loan->id)
                ->lockForUpdate()
                ->first();

            if (!$installment) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Installment not found for this loan.',
                ], 404);
            }

            if ($installment->status === 'paid') {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => "Installment #{$installment->installment_no} ({$installment->period_label}) is already paid.",
                ], 422);
            }

            $installment->update([
                'paid_amount'    => round((float) $installment->amount, 2),
                'status'         => 'paid',
                'payment_source' => 'manual',
                'payment_date'   => $validated['payment_date'],
                'payment_method' => $validated['payment_method'],
                'reference_no'   => $validated['reference_no'] ?? null,
                'note'           => $validated['note'] ?? null,
                'paid_by'        => auth('admin')->id(),
            ]);

            $loan->recalculateProgress();
            $loan->refresh();

            DB::commit();

            $msg = $loan->status === 'completed'
                ? "Installment #{$installment->installment_no} ({$installment->period_label}) paid! Loan {$loan->loan_no} is now Completed."
                : "Installment #{$installment->installment_no} ({$installment->period_label}) marked as Paid manually. Salary will skip this month automatically.";

            return response()->json([
                'success' => true,
                'message' => $msg,
                'status'  => $loan->status,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function history(string $id)
    {
        $loan = HrLoan::with([
            'employee.branch',
            'installments' => fn ($q) => $q->with(['payer', 'payroll'])->orderBy('installment_no'),
        ])->findOrFail($id);

        return response()->json([
            'loan_no'             => $loan->loan_no,
            'employee'            => $loan->employee?->name ?? '-',
            'employee_code'       => $loan->employee?->employee_code ?? '-',
            'branch'              => $loan->employee?->branch?->name ?? 'Main Branch',
            'loan_amount'         => number_format((float) $loan->loan_amount, 2),
            'monthly_installment' => number_format((float) $loan->monthly_installment, 2),
            'total_months'        => (int) $loan->total_months,
            'paid_months'         => (int) $loan->paid_months,
            'paid_amount'         => number_format((float) $loan->paid_amount, 2),
            'remaining_amount'    => number_format((float) $loan->remaining_amount, 2),
            'period_range'        => $loan->start_period_label . ' → ' . $loan->end_period_label,
            'status'              => $loan->status,
            'note'                => $loan->note ?: '-',
            'installments'        => $loan->installments->map(fn ($inst) => [
                'installment_no' => (int) $inst->installment_no,
                'period'         => Carbon::createFromDate((int) $inst->year, (int) $inst->month, 1)->format('F Y'),
                'amount'         => number_format((float) $inst->amount, 2),
                'paid_amount'    => number_format((float) $inst->paid_amount, 2),
                'status'         => $inst->status,
                'source'         => $inst->payment_source === 'salary_adjustment'
                    ? 'Salary Adjustment'
                    : ($inst->payment_source === 'manual' ? 'Manual Payment' : '-'),
                'source_code'    => $inst->payment_source,
                'payslip_no'     => $inst->payroll?->payslip_no ?? null,
                'payment_date'   => $inst->payment_date?->format('d M, Y') ?? '-',
                'payment_method' => $inst->payment_method ?: '-',
                'reference_no'   => $inst->reference_no ?: '-',
                'note'           => $inst->note ?: '-',
                'paid_by'        => $inst->payer?->name ?? '-',
            ]),
        ]);
    }

    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $loan = HrLoan::lockForUpdate()->findOrFail($id);

            if ($loan->status === 'completed') {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Completed loans cannot be deleted.',
                ], 422);
            }

            if ($loan->installments()->where('status', 'paid')->exists()) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete this loan because one or more installments have already been paid/adjusted.',
                ], 422);
            }

            $loanNo = $loan->loan_no;
            $loan->installments()->delete();
            $loan->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Loan {$loanNo} deleted successfully.",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
