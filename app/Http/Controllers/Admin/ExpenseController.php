<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Expense;
use App\Models\ExpenseDeposit;
use App\Models\ExpenseType;
use Barryvdh\DomPDF\Facade\Pdf;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class ExpenseController extends Controller
{
    use AuthorizesAdminModule;

    public function __construct()
    {
        $this->authorizeAdminModule('expense', [
            'expense.list'   => ['depositHistory', 'exportPdf'],
            'expense.create' => ['createDeposit', 'storeDeposit'],
        ]);
    }

    public function index(Request $request)
    {
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $canEdit = auth('admin')->user()->can('expense.edit');
        $canDelete = auth('admin')->user()->can('expense.delete');

        if ($request->ajax()) {
            $query = Expense::with(['expenseType', 'branch', 'branchUser', 'creator'])
                ->latest('date')
                ->latest('id');

            $depositQuery = ExpenseDeposit::query();

            if ($branchId !== null) {
                $query->where('branch_id', $branchId);
                $depositQuery->where('branch_id', $branchId);
            }

            if ($request->filled('expense_type_id')) {
                $query->where('expense_type_id', (int) $request->expense_type_id);
            }
            if ($request->filled('start_date')) {
                $query->whereDate('date', '>=', $request->start_date);
                $depositQuery->whereDate('date', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $query->whereDate('date', '<=', $request->end_date);
                $depositQuery->whereDate('date', '<=', $request->end_date);
            }

            $search = trim((string) ($request->input('search_text') ?: $request->input('search.value', '')));
            if ($search !== '') {
                $query->where(function ($sq) use ($search) {
                    $sq->where('description', 'LIKE', "%{$search}%")
                        ->orWhere('bank_name', 'LIKE', "%{$search}%")
                        ->orWhere('transaction_number', 'LIKE', "%{$search}%")
                        ->orWhere('cheque_number', 'LIKE', "%{$search}%")
                        ->orWhereHas('expenseType', fn ($tq) => $tq->where('name', 'LIKE', "%{$search}%"));
                });
            }

            $totalExpenses = (float) (clone $query)->reorder()->sum('amount');
            $totalDeposits = (float) (clone $depositQuery)->sum('amount');
            $balance = round($totalDeposits - $totalExpenses, 2);

            $summary = [
                'total_expenses' => number_format($totalExpenses, 2),
                'total_deposits' => number_format($totalDeposits, 2),
                'balance'        => number_format($balance, 2),
            ];

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('date', fn ($r) => $r->date ? $r->date->format('d M, Y') : '-')
                ->addColumn('branch_name', function ($r) {
                    $name = $r->branch?->name ?? ('Branch #' . $r->branch_id);
                    $cls = $r->branch?->is_main ? 'badge-light-primary' : 'badge-light-info';

                    return '<span class="badge ' . $cls . '">' . e($name) . '</span>';
                })
                ->addColumn('expense_type', fn ($r) => '<strong>' . e($r->expenseType?->name ?? 'N/A') . '</strong>')
                ->addColumn('payment_info', function ($r) {
                    $label = ucfirst(str_replace('_', ' ', (string) $r->payment_type));
                    $clsMap = [
                        'cash'           => 'success',
                        'bank'           => 'primary',
                        'cheque'         => 'warning',
                        'mobile_banking' => 'info',
                    ];
                    $cls = $clsMap[$r->payment_type] ?? 'secondary';
                    $html = '<span class="badge badge-light-' . $cls . '">' . e($label) . '</span>';

                    $meta = array_filter([
                        $r->bank_name,
                        $r->account_type,
                        $r->cheque_number ? 'Chq: ' . $r->cheque_number : null,
                        $r->transaction_number ? 'Trx: ' . $r->transaction_number : null,
                    ]);
                    if (!empty($meta)) {
                        $html .= '<div class="small text-muted mt-25">' . e(implode(' • ', $meta)) . '</div>';
                    }

                    return $html;
                })
                ->editColumn('description', function ($r) {
                    $text = $r->description ? e(\Illuminate\Support\Str::limit($r->description, 60)) : '<span class="text-muted">-</span>';
                    if ($r->attachment) {
                        $url = asset('storage/' . ltrim($r->attachment, '/'));
                        $text .= '<div class="mt-25"><a href="' . e($url) . '" target="_blank" class="badge badge-light-secondary"><i data-feather="paperclip" style="width:11px;height:11px;"></i> Attachment</a></div>';
                    }

                    return $text;
                })
                ->editColumn('amount', fn ($r) => '<strong class="text-danger">৳' . number_format((float) $r->amount, 2) . '</strong>')
                ->addColumn('action', function ($r) use ($canEdit, $canDelete) {
                    $html = '<div class="d-inline-flex align-items-center justify-content-end" style="gap: 5px;">';
                    if ($canEdit) {
                        $html .= '<a href="' . route('admin.expenses.edit', $r->id) . '" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center text-nowrap" style="gap: 4px;"><i data-feather="edit-2"></i><span>Edit</span></a>';
                    }
                    if ($canDelete) {
                        $html .= '<button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center text-nowrap deleteExpenseBtn" style="gap: 4px;" data-id="' . $r->id . '"><i data-feather="trash-2"></i><span>Delete</span></button>';
                    }
                    $html .= '</div>';

                    return $html;
                })
                ->rawColumns(['branch_name', 'expense_type', 'payment_info', 'description', 'amount', 'action'])
                ->with(['summary' => $summary])
                ->make(true);
        }

        $totalExpenses = (float) Expense::sum('amount');
        $totalDeposits = (float) ExpenseDeposit::sum('amount');
        $balance = round($totalDeposits - $totalExpenses, 2);

        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();
        $expenseTypes = ExpenseType::where('status', 'active')->orderBy('name')->get();

        return view('admin.expense.index', compact(
            'branches',
            'expenseTypes',
            'totalExpenses',
            'totalDeposits',
            'balance'
        ));
    }

    public function create()
    {
        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();
        $expenseTypes = ExpenseType::where('status', 'active')->orderBy('name')->get();

        return view('admin.expense.create', compact('branches', 'expenseTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id'          => 'required|integer|exists:branches,id',
            'expense_type_id'    => 'required|integer|exists:expense_types,id',
            'date'               => 'required|date',
            'amount'             => 'required|numeric|min:0.01',
            'payment_type'       => 'required|in:cash,bank,cheque,mobile_banking',
            'bank_name'          => 'nullable|string|max:255',
            'bank_branch'        => 'nullable|string|max:255',
            'cheque_number'      => 'nullable|string|max:100',
            'account_number'     => 'nullable|string|max:100',
            'transaction_number' => 'nullable|string|max:100',
            'account_holder'     => 'nullable|string|max:255',
            'account_type'       => 'nullable|string|max:100',
            'description'        => 'nullable|string|max:2000',
            'attachment'         => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
        ]);

        $data = [
            'branch_id'          => (int) $validated['branch_id'],
            'expense_type_id'    => (int) $validated['expense_type_id'],
            'date'               => $validated['date'],
            'amount'             => round((float) $validated['amount'], 2),
            'payment_type'       => $validated['payment_type'],
            'bank_name'          => in_array($validated['payment_type'], ['bank', 'cheque'], true) ? ($validated['bank_name'] ?? null) : null,
            'bank_branch'        => in_array($validated['payment_type'], ['bank', 'cheque'], true) ? ($validated['bank_branch'] ?? null) : null,
            'cheque_number'      => $validated['payment_type'] === 'cheque' ? ($validated['cheque_number'] ?? null) : null,
            'account_number'     => in_array($validated['payment_type'], ['bank', 'mobile_banking'], true) ? ($validated['account_number'] ?? null) : null,
            'account_holder'     => $validated['payment_type'] === 'bank' ? ($validated['account_holder'] ?? null) : null,
            'transaction_number' => in_array($validated['payment_type'], ['bank', 'mobile_banking'], true) ? ($validated['transaction_number'] ?? null) : null,
            'account_type'       => $validated['payment_type'] === 'mobile_banking' ? ($validated['account_type'] ?? null) : null,
            'description'        => $validated['description'] ?? null,
            'created_by'         => auth('admin')->id(),
        ];

        if ($request->hasFile('attachment')) {
            $data['attachment'] = $request->file('attachment')->store('expenses', 'public');
        }

        Expense::create($data);

        Toastr::success('Expense added successfully.', 'Success');

        return redirect()->route('admin.expenses.index');
    }

    public function edit(string $id)
    {
        $expense = Expense::findOrFail($id);
        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();
        $expenseTypes = ExpenseType::where('status', 'active')
            ->orWhere('id', $expense->expense_type_id)
            ->orderBy('name')
            ->get();

        return view('admin.expense.edit', compact('expense', 'branches', 'expenseTypes'));
    }

    public function update(Request $request, string $id)
    {
        $expense = Expense::findOrFail($id);

        $validated = $request->validate([
            'branch_id'          => 'required|integer|exists:branches,id',
            'expense_type_id'    => 'required|integer|exists:expense_types,id',
            'date'               => 'required|date',
            'amount'             => 'required|numeric|min:0.01',
            'payment_type'       => 'required|in:cash,bank,cheque,mobile_banking',
            'bank_name'          => 'nullable|string|max:255',
            'bank_branch'        => 'nullable|string|max:255',
            'cheque_number'      => 'nullable|string|max:100',
            'account_number'     => 'nullable|string|max:100',
            'transaction_number' => 'nullable|string|max:100',
            'account_holder'     => 'nullable|string|max:255',
            'account_type'       => 'nullable|string|max:100',
            'description'        => 'nullable|string|max:2000',
            'attachment'         => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
        ]);

        $data = [
            'branch_id'          => (int) $validated['branch_id'],
            'expense_type_id'    => (int) $validated['expense_type_id'],
            'date'               => $validated['date'],
            'amount'             => round((float) $validated['amount'], 2),
            'payment_type'       => $validated['payment_type'],
            'bank_name'          => in_array($validated['payment_type'], ['bank', 'cheque'], true) ? ($validated['bank_name'] ?? null) : null,
            'bank_branch'        => in_array($validated['payment_type'], ['bank', 'cheque'], true) ? ($validated['bank_branch'] ?? null) : null,
            'cheque_number'      => $validated['payment_type'] === 'cheque' ? ($validated['cheque_number'] ?? null) : null,
            'account_number'     => in_array($validated['payment_type'], ['bank', 'mobile_banking'], true) ? ($validated['account_number'] ?? null) : null,
            'account_holder'     => $validated['payment_type'] === 'bank' ? ($validated['account_holder'] ?? null) : null,
            'transaction_number' => in_array($validated['payment_type'], ['bank', 'mobile_banking'], true) ? ($validated['transaction_number'] ?? null) : null,
            'account_type'       => $validated['payment_type'] === 'mobile_banking' ? ($validated['account_type'] ?? null) : null,
            'description'        => $validated['description'] ?? null,
        ];

        if ($request->hasFile('attachment')) {
            if ($expense->attachment) {
                Storage::disk('public')->delete($expense->attachment);
            }
            $data['attachment'] = $request->file('attachment')->store('expenses', 'public');
        }

        $expense->update($data);

        Toastr::success('Expense updated successfully.', 'Success');

        return redirect()->route('admin.expenses.index');
    }

    public function destroy(Request $request, string $id)
    {
        $expense = Expense::findOrFail($id);
        $expense->delete();

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Expense deleted successfully.',
            ]);
        }

        Toastr::success('Expense deleted successfully.', 'Success');

        return redirect()->route('admin.expenses.index');
    }

    public function createDeposit()
    {
        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();

        return view('admin.expense.deposit_create', compact('branches'));
    }

    public function storeDeposit(Request $request)
    {
        $validated = $request->validate([
            'branch_id'      => 'required|integer|exists:branches,id',
            'date'           => 'required|date',
            'amount'         => 'required|numeric|min:0.01',
            'payment_method' => 'nullable|in:cash,bank,cheque,mobile_banking',
            'description'    => 'nullable|string|max:1000',
        ]);

        ExpenseDeposit::create([
            'branch_id'      => (int) $validated['branch_id'],
            'date'           => $validated['date'],
            'amount'         => round((float) $validated['amount'], 2),
            'payment_method' => $validated['payment_method'] ?? 'cash',
            'description'    => $validated['description'] ?? null,
            'created_by'     => auth('admin')->id(),
        ]);

        Toastr::success('Deposit added successfully.', 'Success');

        return redirect()->route('admin.expenses.index');
    }

    public function depositHistory(Request $request)
    {
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;

        if ($request->ajax()) {
            $query = ExpenseDeposit::with(['branch', 'branchUser', 'creator'])
                ->latest('date')
                ->latest('id');

            if ($branchId !== null) {
                $query->where('branch_id', $branchId);
            }
            if ($request->filled('start_date')) {
                $query->whereDate('date', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $query->whereDate('date', '<=', $request->end_date);
            }

            $totalDeposited = (float) (clone $query)->reorder()->sum('amount');

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('date', fn ($r) => $r->date ? $r->date->format('d M, Y') : '-')
                ->addColumn('branch_name', function ($r) {
                    $name = $r->branch?->name ?? ('Branch #' . $r->branch_id);
                    $cls = $r->branch?->is_main ? 'badge-light-primary' : 'badge-light-info';

                    return '<span class="badge ' . $cls . '">' . e($name) . '</span>';
                })
                ->addColumn('method', fn ($r) => '<span class="badge badge-light-primary">' . e(ucfirst(str_replace('_', ' ', (string) $r->payment_method))) . '</span>')
                ->addColumn('recorded_by', fn ($r) => e($r->branchUser?->name ?? $r->creator?->name ?? 'Admin'))
                ->editColumn('amount', fn ($r) => '<strong class="text-success">৳' . number_format((float) $r->amount, 2) . '</strong>')
                ->editColumn('description', fn ($r) => e($r->description ?: '-'))
                ->rawColumns(['branch_name', 'method', 'amount'])
                ->with(['total_deposited' => number_format($totalDeposited, 2)])
                ->make(true);
        }

        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();

        return view('admin.expense.deposit_history', compact('branches'));
    }

    public function exportPdf(Request $request)
    {
        $scopedBranchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $isMainBranch = true;

        $query = Expense::with(['expenseType', 'branch'])
            ->latest('date')
            ->latest('id');

        if ($scopedBranchId !== null) {
            $query->where('branch_id', $scopedBranchId);
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        if ($startDate) {
            $query->whereDate('date', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('date', '<=', $endDate);
        }
        if ($request->filled('expense_type_id')) {
            $query->where('expense_type_id', (int) $request->expense_type_id);
        }

        if ($startDate && $endDate) {
            $dateRange = date('d M, Y', strtotime($startDate)) . ' - ' . date('d M, Y', strtotime($endDate));
        } elseif ($startDate) {
            $dateRange = 'From ' . date('d M, Y', strtotime($startDate));
        } elseif ($endDate) {
            $dateRange = 'Up to ' . date('d M, Y', strtotime($endDate));
        } else {
            $dateRange = 'All Time';
        }

        $expenses = $query->get();
        $totalAmount = (float) $expenses->sum('amount');
        $scopeLabel = $scopedBranchId
            ? (Branch::where('id', $scopedBranchId)->value('name') ?? ('Branch #' . $scopedBranchId))
            : 'All Branches (Admin Summary)';

        $pdf = Pdf::loadView('branch.expense.pdf', compact(
            'expenses',
            'totalAmount',
            'dateRange',
            'scopeLabel',
            'isMainBranch',
            'scopedBranchId'
        ))->setPaper('a4', 'portrait');

        return $pdf->download('expenses-report-' . date('Y-m-d') . '.pdf');
    }
}
