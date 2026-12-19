<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\HrEmployee;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class HrEmployeeController extends Controller
{
    use AuthorizesAdminModule;

    public function __construct()
    {
        $this->authorizeAdminModule('hr');
    }

    public function index(Request $request)
    {
        $canEdit = auth('admin')->user()->can('hr.edit');
        $canDelete = auth('admin')->user()->can('hr.delete');

        if ($request->ajax()) {
            $query = HrEmployee::with('branch')->latest('id');

            if ($request->filled('branch_id')) {
                $query->where('branch_id', (int) $request->branch_id);
            }
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $search = trim((string) ($request->input('search_text') ?: $request->input('search.value', '')));
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('employee_code', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%")
                        ->orWhere('designation', 'LIKE', "%{$search}%")
                        ->orWhere('department', 'LIKE', "%{$search}%");
                });
            }

            $summary = [
                'total_employees'  => (clone $query)->reorder()->count(),
                'active_employees' => (clone $query)->reorder()->where('status', 'active')->count(),
                'monthly_payroll'  => number_format((float) (clone $query)->reorder()->where('status', 'active')->sum('monthly_salary'), 2),
            ];

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('employee_info', function ($r) {
                    $avatar = $r->photo
                        ? '<img src="' . e(asset('storage/' . ltrim($r->photo, '/'))) . '" style="width:40px;height:40px;border-radius:50%;object-fit:cover;border:1px solid #e2e8f0;flex-shrink:0;" alt="">'
                        : '<div style="width:40px;height:40px;border-radius:50%;background:#eef2f7;color:#111c38;font-weight:700;font-size:13px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">' . e(strtoupper(substr($r->name, 0, 2))) . '</div>';

                    $meta = array_filter([$r->phone, $r->email]);
                    $metaHtml = !empty($meta) ? '<div class="small text-muted">' . e(implode(' • ', $meta)) . '</div>' : '';

                    return '<div class="d-flex align-items-center" style="gap: 10px;">'
                        . $avatar
                        . '<div><strong class="text-dark d-block">' . e($r->name) . '</strong>' . $metaHtml . '</div>'
                        . '</div>';
                })
                ->editColumn('employee_code', fn ($r) => '<span class="badge badge-light-primary font-weight-bolder">' . e($r->employee_code) . '</span>')
                ->addColumn('branch_name', fn ($r) => '<span class="badge ' . ($r->branch?->is_main ? 'badge-light-primary' : 'badge-light-info') . '">' . e($r->branch?->name ?? 'Main Branch') . '</span>')
                ->addColumn('role_info', function ($r) {
                    $des = e($r->designation ?: '-');
                    $dept = $r->department ? '<div class="small text-muted">' . e($r->department) . '</div>' : '';

                    return '<strong>' . $des . '</strong>' . $dept;
                })
                ->editColumn('joining_date', fn ($r) => $r->joining_date ? $r->joining_date->format('d M, Y') : '-')
                ->editColumn('monthly_salary', fn ($r) => '<strong class="text-dark">৳ ' . number_format((float) $r->monthly_salary, 2) . '</strong>')
                ->addColumn('status_badge', fn ($r) => '<span class="badge badge-light-' . ($r->status === 'active' ? 'success' : 'secondary') . ' text-uppercase">' . e($r->status) . '</span>')
                ->addColumn('action', function ($r) use ($canEdit, $canDelete) {
                    $html = '<div class="d-inline-flex align-items-center justify-content-end" style="gap: 5px;">';
                    $html .= '<a href="' . route('admin.hr.employees.show', $r->id) . '" class="btn btn-sm btn-outline-info d-inline-flex align-items-center text-nowrap" style="gap:4px;"><i data-feather="eye"></i><span>Profile</span></a>';
                    if ($canEdit) {
                        $html .= '<a href="' . route('admin.hr.employees.edit', $r->id) . '" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center text-nowrap" style="gap:4px;"><i data-feather="edit-2"></i><span>Edit</span></a>';
                    }
                    if ($canDelete) {
                        $html .= '<button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center text-nowrap deleteEmployeeBtn" style="gap:4px;" data-id="' . $r->id . '" data-name="' . e($r->name) . '"><i data-feather="trash-2"></i></button>';
                    }
                    $html .= '</div>';

                    return $html;
                })
                ->rawColumns(['employee_info', 'employee_code', 'branch_name', 'role_info', 'monthly_salary', 'status_badge', 'action'])
                ->with(['summary' => $summary])
                ->make(true);
        }

        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();
        $totalEmployees = HrEmployee::count();
        $activeEmployees = HrEmployee::where('status', 'active')->count();
        $monthlyPayroll = (float) HrEmployee::where('status', 'active')->sum('monthly_salary');

        return view('admin.hr.employees.index', compact('branches', 'totalEmployees', 'activeEmployees', 'monthlyPayroll'));
    }

    public function create()
    {
        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();
        $nextCode = HrEmployee::generateEmployeeCode();

        return view('admin.hr.employees.create', compact('branches', 'nextCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id'       => 'required|integer|exists:branches,id',
            'employee_code'   => 'nullable|string|max:40|unique:hr_employees,employee_code',
            'name'            => 'required|string|max:255',
            'phone'           => 'nullable|string|max:30',
            'email'           => 'nullable|email|max:255',
            'designation'     => 'nullable|string|max:150',
            'department'      => 'nullable|string|max:150',
            'joining_date'    => 'nullable|date',
            'monthly_salary'  => 'required|numeric|min:0',
            'nid_number'      => 'nullable|string|max:50',
            'address'         => 'nullable|string|max:1000',
            'bank_name'       => 'nullable|string|max:150',
            'bank_account_no' => 'nullable|string|max:100',
            'status'          => 'required|in:active,inactive',
            'photo'           => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data = $validated;
        $data['employee_code'] = trim((string) ($validated['employee_code'] ?? '')) ?: HrEmployee::generateEmployeeCode();
        $data['monthly_salary'] = round((float) $validated['monthly_salary'], 2);
        $data['created_by'] = auth('admin')->id();

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('hr/employees', 'public');
        }

        HrEmployee::create($data);

        Toastr::success('Employee created successfully.', 'Success');

        return redirect()->route('admin.hr.employees.index');
    }

    public function show(Request $request, string $id)
    {
        $employee = HrEmployee::with([
            'branch',
            'payrolls' => fn ($q) => $q->with('payments')->orderByDesc('year')->orderByDesc('month')->take(12),
            'leaves'   => fn ($q) => $q->with('leaveType')->latest('start_date')->take(10),
        ])->findOrFail($id);

        $leaveYear = max(2020, min(2100, (int) $request->input('leave_year', date('Y'))));
        $leaveBalances = $employee->getLeaveBalances($leaveYear);

        return view('admin.hr.employees.show', compact('employee', 'leaveYear', 'leaveBalances'));
    }

    public function edit(string $id)
    {
        $employee = HrEmployee::findOrFail($id);
        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();

        return view('admin.hr.employees.edit', compact('employee', 'branches'));
    }

    public function update(Request $request, string $id)
    {
        $employee = HrEmployee::findOrFail($id);

        $validated = $request->validate([
            'branch_id'       => 'required|integer|exists:branches,id',
            'employee_code'   => 'required|string|max:40|unique:hr_employees,employee_code,' . $employee->id,
            'name'            => 'required|string|max:255',
            'phone'           => 'nullable|string|max:30',
            'email'           => 'nullable|email|max:255',
            'designation'     => 'nullable|string|max:150',
            'department'      => 'nullable|string|max:150',
            'joining_date'    => 'nullable|date',
            'monthly_salary'  => 'required|numeric|min:0',
            'nid_number'      => 'nullable|string|max:50',
            'address'         => 'nullable|string|max:1000',
            'bank_name'       => 'nullable|string|max:150',
            'bank_account_no' => 'nullable|string|max:100',
            'status'          => 'required|in:active,inactive',
            'photo'           => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data = $validated;
        $data['monthly_salary'] = round((float) $validated['monthly_salary'], 2);

        if ($request->hasFile('photo')) {
            if ($employee->photo) {
                Storage::disk('public')->delete($employee->photo);
            }
            $data['photo'] = $request->file('photo')->store('hr/employees', 'public');
        }

        $employee->update($data);

        Toastr::success('Employee updated successfully.', 'Success');

        return redirect()->route('admin.hr.employees.index');
    }

    public function destroy(Request $request, string $id)
    {
        $employee = HrEmployee::findOrFail($id);
        $employee->delete();

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Employee deleted successfully.']);
        }

        Toastr::success('Employee deleted successfully.', 'Success');

        return redirect()->route('admin.hr.employees.index');
    }
}
