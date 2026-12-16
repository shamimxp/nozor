<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Branch\BranchUser;
use App\Models\BranchProduct;
use App\Models\Product;
use App\Services\BranchAnalyticsService;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class BranchController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:branch.list')->only(['index', 'show', 'assignProducts', 'dashboard']);
        $this->middleware('can:branch.create')->only(['create', 'store']);
        $this->middleware('can:branch.edit')->only(['edit', 'update', 'toggleStatus', 'storeAssignedProducts', 'removeAssignedProduct', 'loginAsBranch']);
        $this->middleware('can:branch.delete')->only(['destroy']);
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $admin = auth('admin')->user();
            $canEdit = $admin->can('branch.edit');
            $canDelete = $admin->can('branch.delete');

            $query = Branch::withCount(['users', 'branchProducts', 'posOrders'])
                ->orderByDesc('is_main')
                ->orderBy('id');

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('name', function ($b) {
                    return '<strong>' . e($b->name) . '</strong>' . ($b->is_main ? ' <span class="badge badge-light-primary ml-25">Main Branch</span>' : '');
                })
                ->editColumn('code', fn ($b) => '<code>' . e($b->code) . '</code>')
                ->addColumn('contact', fn ($b) => e($b->phone ?? '-') . '<br><small class="text-muted">' . e($b->email ?? '-') . '</small>')
                ->addColumn('status_badge', fn ($b) => $b->status ? '<span class="badge badge-light-success">Active</span>' : '<span class="badge badge-light-danger">Inactive</span>')
                ->addColumn('action', function ($b) use ($canEdit, $canDelete) {
                    $html = '<a href="' . route('admin.branch.dashboard', $b->id) . '" class="btn btn-sm btn-outline-dark mr-25" title="Branch Dashboard">Dashboard</a>';
                    $html .= '<a href="' . route('admin.branch.show', $b->id) . '" class="btn btn-sm btn-outline-info mr-25">View</a>';
                    if ($canEdit) {
                        if (!$b->is_main && $b->status && $b->users_count > 0) {
                            $html .= '<form action="' . route('admin.branch.login-as', $b->id) . '" method="POST" class="d-inline mr-25" target="_blank">' . csrf_field() . '<button type="submit" class="btn btn-sm btn-primary">Login as Branch</button></form>';
                        }
                        $html .= '<a href="' . route('admin.branch.assign-products', $b->id) . '" class="btn btn-sm btn-outline-success mr-25">Products</a>';
                        $html .= '<a href="' . route('admin.branch.edit', $b->id) . '" class="btn btn-sm btn-outline-primary mr-25">Edit</a>';
                        if (!$b->is_main) {
                            $html .= '<form action="' . route('admin.branch.toggle-status', $b->id) . '" method="POST" class="d-inline mr-25">' . csrf_field() . '<button type="submit" class="btn btn-sm btn-outline-warning">' . ($b->status ? 'Deactivate' : 'Activate') . '</button></form>';
                        }
                    }
                    if ($canDelete && !$b->is_main) {
                        $html .= '<form action="' . route('admin.branch.destroy', $b->id) . '" method="POST" class="d-inline" onsubmit="return confirm(\'Delete this branch?\')">' . csrf_field() . method_field('DELETE') . '<button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form>';
                    }
                    return $html;
                })
                ->rawColumns(['name', 'code', 'contact', 'status_badge', 'action'])
                ->make(true);
        }

        return view('admin.branch.index');
    }

    public function create()
    {
        return view('admin.branch.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'code' => 'required|string|max:32|alpha_dash|unique:branches,code',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:120',
            'address' => 'nullable|string|max:500',
            'status' => 'nullable|boolean',
            // Initial Branch Admin account
            'admin_name' => 'required|string|max:120',
            'admin_email' => 'required|email|max:120|unique:branch_users,email',
            'admin_phone' => 'nullable|string|max:30',
            'admin_password' => 'required|string|min:6|confirmed',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $branch = Branch::create([
                'name' => trim($validated['name']),
                'code' => strtoupper(trim($validated['code'])),
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'] ?? null,
                'is_main' => false,
                'status' => $request->boolean('status', true),
                'created_by' => auth('admin')->id(),
            ]);

            $branchUser = BranchUser::create([
                'branch_id' => $branch->id,
                'code' => $branch->code,
                'name' => trim($validated['admin_name']),
                'email' => strtolower(trim($validated['admin_email'])),
                'phone_number' => $validated['admin_phone'] ?? null,
                'password' => Hash::make($validated['admin_password']),
                'status' => true,
                'email_verified_at' => now(),
            ]);

            // Create/find Branch Admin role for this branch and sync all branch guard permissions
            $role = Role::where('name', 'Branch Admin')
                ->where('guard_name', 'branch')
                ->where('branch_id', $branch->id)
                ->first();

            if (!$role) {
                $role = new Role();
                $role->name = 'Branch Admin';
                $role->guard_name = 'branch';
                $role->branch_id = $branch->id;
                $role->save();
            }

            $branchPermissions = Permission::where('guard_name', 'branch')->pluck('name')->all();
            if (!empty($branchPermissions)) {
                $role->syncPermissions($branchPermissions);
            }
            $branchUser->assignRole($role);
        });

        Toastr::success('Branch and initial Branch Admin created successfully!', 'Success');
        return redirect()->route('admin.branch.index');
    }

    public function show(string $id)
    {
        $branch = Branch::with(['users.roles'])->findOrFail($id);

        $branchProducts = BranchProduct::with('product.category')
            ->where('branch_id', $branch->id)
            ->orderByDesc('id')
            ->get();

        return view('admin.branch.show', compact('branch', 'branchProducts'));
    }

    public function edit(string $id)
    {
        $branch = Branch::findOrFail($id);
        return view('admin.branch.edit', compact('branch'));
    }

    public function update(Request $request, string $id)
    {
        $branch = Branch::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'code' => 'required|string|max:32|alpha_dash|unique:branches,code,' . $branch->id,
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:120',
            'address' => 'nullable|string|max:500',
            'status' => 'nullable|boolean',
        ]);

        $branch->update([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'status' => $branch->is_main ? true : $request->boolean('status', true),
        ]);

        Toastr::success('Branch updated successfully!', 'Success');
        return redirect()->route('admin.branch.index');
    }

    public function toggleStatus(string $id)
    {
        $branch = Branch::findOrFail($id);
        if ($branch->is_main) {
            return back()->with('error', 'Main Branch cannot be deactivated.');
        }

        $branch->status = !$branch->status;
        $branch->save();

        Toastr::success('Branch status updated.', 'Success');
        return back();
    }

    public function destroy(string $id)
    {
        $branch = Branch::findOrFail($id);
        if ($branch->is_main) {
            Toastr::error('Main Branch cannot be deleted.', 'Error');
            return back();
        }

        $branch->delete();
        Toastr::success('Branch deleted successfully.', 'Success');
        return redirect()->route('admin.branch.index');
    }

    /**
     * Branch-wise Product Assignment UI (Super Admin assigns products to any branch).
     */
    public function assignProducts(string $id)
    {
        $branch = Branch::findOrFail($id);
        $assigned = BranchProduct::with('product.category')
            ->where('branch_id', $branch->id)
            ->orderByDesc('id')
            ->get();

        $assignedIds = $assigned->pluck('product_id')->all();
        $availableProducts = Product::with('category')
            ->where('status', 1)
            ->whereNotIn('id', $assignedIds)
            ->orderBy('name')
            ->get();

        $categories = \App\Models\Category::where('status', 1)->orderBy('name')->get();

        return view('admin.branch.assign_products', compact('branch', 'assigned', 'availableProducts', 'categories'));
    }

    /**
     * Assign selected products to a branch (initial stock = 0; stock arrives via Stock Transfer or Branch Purchase).
     */
    public function storeAssignedProducts(Request $request, string $id)
    {
        $branch = Branch::findOrFail($id);

        $mode = $request->input('assign_mode', 'selected');
        $productIds = [];

        if ($mode === 'all') {
            $productIds = Product::where('status', 1)->pluck('id')->all();
        } elseif ($mode === 'category') {
            $request->validate(['category_id' => 'required|integer|exists:categories,id']);
            $productIds = Product::where('status', 1)
                ->where('category_id', (int) $request->input('category_id'))
                ->pluck('id')
                ->all();
        } else {
            $validated = $request->validate([
                'product_ids' => 'required|array|min:1',
                'product_ids.*' => 'integer|exists:products,id',
                'selling_price' => 'nullable|numeric|min:0',
            ]);
            $productIds = $validated['product_ids'];
        }

        $sellingPrice = $request->filled('selling_price') ? (float) $request->input('selling_price') : null;
        $count = 0;

        foreach ($productIds as $productId) {
            $bp = BranchProduct::firstOrCreate(
                ['branch_id' => $branch->id, 'product_id' => (int) $productId],
                [
                    'stock' => 0,
                    'selling_price' => $sellingPrice,
                    'status' => true,
                    'assigned_by' => auth('admin')->id(),
                ]
            );
            if ($bp->wasRecentlyCreated) {
                $count++;
            }
        }

        Toastr::success("{$count} product(s) assigned to {$branch->name}.", 'Success');
        return back();
    }

    /**
     * Remove an assigned product from a branch (only if branch stock is 0).
     */
    public function removeAssignedProduct(string $branchId, string $branchProductId)
    {
        $bp = BranchProduct::where('branch_id', $branchId)->findOrFail($branchProductId);
        if ((float) $bp->stock > 0) {
            Toastr::error('Cannot remove a product that still has stock in this branch.', 'Error');
            return back();
        }

        $bp->delete();
        Toastr::success('Product unassigned from branch.', 'Success');
        return back();
    }

    /**
     * Impersonate / Login directly into a Branch Panel from Admin Branch List.
     */
    public function loginAsBranch(string $id)
    {
        $branch = Branch::findOrFail($id);

        if (!$branch->status) {
            Toastr::error('Cannot login to an inactive branch.', 'Error');
            return back();
        }

        // Prefer Branch Admin user, else first active user of this branch
        $branchUser = BranchUser::where('branch_id', $branch->id)
            ->where('status', true)
            ->whereHas('roles', fn ($q) => $q->where('name', 'Branch Admin'))
            ->first()
            ?? BranchUser::where('branch_id', $branch->id)->where('status', true)->orderBy('id')->first();

        if (!$branchUser) {
            Toastr::error('No active user found for this branch. Please create a branch user first.', 'Error');
            return back();
        }

        \Illuminate\Support\Facades\Auth::guard('branch')->login($branchUser);
        session(['impersonating_branch_from_admin' => auth('admin')->id()]);

        Toastr::success("Logged in as {$branch->name} ({$branchUser->name}).", 'Success');
        return redirect()->route('branch.dashboard');
    }

    public function dashboard(Request $request, string $id, BranchAnalyticsService $branchAnalytics)
    {
        $branch = Branch::withCount(['users', 'branchProducts'])->findOrFail($id);
        $allBranches = Branch::orderByDesc('is_main')->orderBy('id')->get(['id', 'name', 'code', 'is_main', 'status']);

        $range = (string) $request->input('range', 'all');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $data = $branchAnalytics->getBranchDashboardData($branch, $range, $startDate, $endDate);

        return view('admin.branch.dashboard', array_merge($data, [
            'allBranches' => $allBranches,
        ]));
    }
}
