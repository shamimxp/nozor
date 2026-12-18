<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\ExpenseType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class BranchExpenseTypeController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:expense.list')->only(['index']);
        $this->middleware('can:expense.create')->only(['store']);
        $this->middleware('can:expense.edit')->only(['update']);
        $this->middleware('can:expense.delete')->only(['destroy']);
    }

    private function currentBranchId(): int
    {
        return (int) auth('branch')->user()->branch_id;
    }

    private function isMainBranch(): bool
    {
        $branch = auth('branch')->user()?->branch;

        return (bool) ($branch && ($branch->is_main || (int) $branch->id === Branch::MAIN_BRANCH_ID));
    }

    public function index(Request $request)
    {
        $isMainBranch = $this->isMainBranch();
        $branchId = $this->currentBranchId();
        $canEdit = auth('branch')->user()->can('expense.edit');
        $canDelete = auth('branch')->user()->can('expense.delete');

        if ($request->ajax()) {
            $query = ExpenseType::with('branch')->withCount('expenses')->latest('id');

            if ($isMainBranch) {
                if ($request->filled('branch_id')) {
                    $query->where('branch_id', (int) $request->branch_id);
                }
            } else {
                // Option 1: Sub-Branch sees its own types + Main Branch shared types
                $query->where(function ($q) use ($branchId) {
                    $q->where('branch_id', $branchId)
                        ->orWhere('branch_id', Branch::MAIN_BRANCH_ID)
                        ->orWhereNull('branch_id');
                });
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $search = trim((string) ($request->input('search_text') ?: $request->input('search.value', '')));
            if ($search !== '') {
                $query->where('name', 'LIKE', "%{$search}%");
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('name', fn ($r) => '<strong class="text-dark">' . e($r->name) . '</strong>')
                ->addColumn('scope_badge', function ($r) {
                    $isShared = is_null($r->branch_id) || (int) $r->branch_id === Branch::MAIN_BRANCH_ID || (bool) ($r->branch?->is_main);
                    if ($isShared) {
                        return '<span class="badge badge-light-primary">Main Branch (Shared)</span>';
                    }

                    return '<span class="badge badge-light-info">' . e($r->branch?->name ?? ('Branch #' . $r->branch_id)) . '</span>';
                })
                ->addColumn('status_badge', function ($r) {
                    $cls = $r->status === 'active' ? 'success' : 'secondary';

                    return '<span class="badge badge-light-' . $cls . ' text-uppercase">' . e($r->status) . '</span>';
                })
                ->addColumn('expenses_count_badge', fn ($r) => '<span class="badge badge-light-secondary">' . (int) $r->expenses_count . '</span>')
                ->addColumn('action', function ($r) use ($isMainBranch, $branchId, $canEdit, $canDelete) {
                    $canManageThis = $isMainBranch || ((int) $r->branch_id === $branchId);
                    if (!$canManageThis) {
                        return '<span class="text-muted small">Shared (Read-only)</span>';
                    }

                    $html = '<div class="d-inline-flex align-items-center justify-content-end" style="gap: 5px;">';
                    if ($canEdit) {
                        $html .= '<button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center text-nowrap editTypeBtn" style="gap: 4px;"'
                            . ' data-id="' . $r->id . '"'
                            . ' data-name="' . e($r->name) . '"'
                            . ' data-status="' . e($r->status) . '"'
                            . ' data-branch-id="' . (int) ($r->branch_id ?? Branch::MAIN_BRANCH_ID) . '">'
                            . '<i data-feather="edit-2"></i><span>Edit</span></button>';
                    }
                    if ($canDelete) {
                        $html .= '<button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center text-nowrap deleteTypeBtn" style="gap: 4px;"'
                            . ' data-id="' . $r->id . '"'
                            . ' data-name="' . e($r->name) . '">'
                            . '<i data-feather="trash-2"></i><span>Delete</span></button>';
                    }
                    $html .= '</div>';

                    return $html;
                })
                ->rawColumns(['name', 'scope_badge', 'status_badge', 'expenses_count_badge', 'action'])
                ->make(true);
        }

        $branches = $isMainBranch
            ? Branch::orderByDesc('is_main')->orderBy('name')->get()
            : collect();

        return view('branch.expense_type.index', compact('isMainBranch', 'branches'));
    }

    public function store(Request $request)
    {
        $isMainBranch = $this->isMainBranch();
        $branchUser = auth('branch')->user();
        $targetBranchId = ($isMainBranch && $request->filled('branch_id'))
            ? (int) $request->input('branch_id')
            : $this->currentBranchId();

        $validated = $request->validate([
            'name'      => [
                'required',
                'string',
                'max:255',
                Rule::unique('expense_types', 'name')
                    ->where(fn ($q) => $q->where('branch_id', $targetBranchId)->whereNull('deleted_at')),
            ],
            'status'    => 'required|in:active,inactive',
            'branch_id' => $isMainBranch ? 'nullable|integer|exists:branches,id' : 'nullable',
        ]);

        $type = ExpenseType::create([
            'branch_id'      => $targetBranchId,
            'name'           => trim($validated['name']),
            'status'         => $validated['status'],
            'branch_user_id' => $branchUser->id,
        ]);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Expense type created successfully.',
                'data'    => $type,
            ]);
        }

        return redirect()->route('branch.expense-types.index')->with('success', 'Expense type created successfully.');
    }

    public function update(Request $request, string $id)
    {
        $isMainBranch = $this->isMainBranch();
        $branchId = $this->currentBranchId();

        $query = ExpenseType::query();
        if (!$isMainBranch) {
            $query->where('branch_id', $branchId);
        }
        $type = $query->findOrFail($id);

        $targetBranchId = ($isMainBranch && $request->filled('branch_id'))
            ? (int) $request->input('branch_id')
            : (int) $type->branch_id;

        $validated = $request->validate([
            'name'      => [
                'required',
                'string',
                'max:255',
                Rule::unique('expense_types', 'name')
                    ->where(fn ($q) => $q->where('branch_id', $targetBranchId)->whereNull('deleted_at'))
                    ->ignore($type->id),
            ],
            'status'    => 'required|in:active,inactive',
            'branch_id' => $isMainBranch ? 'nullable|integer|exists:branches,id' : 'nullable',
        ]);

        $type->update([
            'branch_id' => $targetBranchId,
            'name'      => trim($validated['name']),
            'status'    => $validated['status'],
        ]);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Expense type updated successfully.',
            ]);
        }

        return redirect()->route('branch.expense-types.index')->with('success', 'Expense type updated successfully.');
    }

    public function destroy(Request $request, string $id)
    {
        $isMainBranch = $this->isMainBranch();
        $branchId = $this->currentBranchId();

        $query = ExpenseType::query();
        if (!$isMainBranch) {
            $query->where('branch_id', $branchId);
        }
        $type = $query->findOrFail($id);

        if ($type->expenses()->exists()) {
            $msg = 'Cannot delete this expense type because it is used in existing expenses.';
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $type->delete();

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Expense type deleted successfully.',
            ]);
        }

        return redirect()->route('branch.expense-types.index')->with('success', 'Expense type deleted successfully.');
    }
}
