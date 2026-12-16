<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class RoleController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:role.show')->only('index');
        $this->middleware('can:role.add')->only(['create', 'store']);
        $this->middleware('can:role.edit')->only(['edit', 'update']);
        $this->middleware('can:role.delete')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        if ($request->ajax()) {
            $canEdit = auth('branch')->user()->can('role.edit');
            $canDelete = auth('branch')->user()->can('role.delete');
            $query = Role::with('permissions')->where('guard_name', 'branch')->where('branch_id', $branchId)->orderByDesc('id');

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('name', fn ($r) => '<strong>' . e($r->name) . '</strong>')
                ->addColumn('permissions_count', fn ($r) => '<span class="badge badge-light-info">' . $r->permissions->count() . ' permissions</span>')
                ->addColumn('action', function ($r) use ($canEdit, $canDelete) {
                    $html = '';
                    if ($canEdit) {
                        $html .= '<a href="' . route('branch.role.edit', $r->id) . '" class="btn btn-sm btn-outline-primary mr-25">Edit</a>';
                    }
                    if ($canDelete && $r->name !== 'Branch Admin') {
                        $html .= '<form action="' . route('branch.role.destroy', $r->id) . '" method="POST" class="d-inline" onsubmit="return confirm(\'Delete role?\')">'
                            . csrf_field() . method_field('DELETE')
                            . '<button class="btn btn-sm btn-outline-danger">Delete</button></form>';
                    }
                    return $html ?: '—';
                })
                ->rawColumns(['name', 'permissions_count', 'action'])
                ->make(true);
        }

        return view('branch.access_control.role.index');
    }

    public function create()
    {
        $permissions = Permission::where('guard_name', 'branch')->get()->groupBy('module_name');
        return view('branch.access_control.role.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        $branchId = (int) auth('branch')->user()->branch_id;

        $request->validate([
            'name' => [
                'required',
                'string',
                'min:2',
                'max:40',
                Rule::unique('roles')->where(fn ($q) => $q->where('guard_name', 'branch')->where('branch_id', $branchId)),
            ],
            'permissions' => 'required|array|min:1',
        ]);

        $role = new Role();
        $role->name = trim($request->name);
        $role->guard_name = 'branch';
        $role->branch_id = $branchId;
        $role->save();

        $validPermissions = Permission::where('guard_name', 'branch')
            ->whereIn('name', (array) $request->input('permissions'))
            ->pluck('name')
            ->all();

        $role->syncPermissions($validPermissions);

        Toastr::success('Role created successfully!', 'Success');
        return redirect()->route('branch.role.index');
    }

    public function edit(string $id)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $role = Role::where('guard_name', 'branch')
            ->where('branch_id', $branchId)
            ->findOrFail($id);

        $permissions = Permission::where('guard_name', 'branch')->get()->groupBy('module_name');
        return view('branch.access_control.role.edit', compact('role', 'permissions'));
    }

    public function update(Request $request, string $id)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $role = Role::where('guard_name', 'branch')
            ->where('branch_id', $branchId)
            ->findOrFail($id);

        $request->validate([
            'name' => [
                'required',
                'string',
                'min:2',
                'max:40',
                Rule::unique('roles')
                    ->ignore($role->id)
                    ->where(fn ($q) => $q->where('guard_name', 'branch')->where('branch_id', $branchId)),
            ],
            'permissions' => 'required|array|min:1',
        ]);

        $role->name = trim($request->name);
        $role->save();

        $validPermissions = Permission::where('guard_name', 'branch')
            ->whereIn('name', (array) $request->input('permissions'))
            ->pluck('name')
            ->all();

        $role->syncPermissions($validPermissions);

        Toastr::success('Role updated successfully!', 'Success');
        return redirect()->route('branch.role.index');
    }

    public function destroy(string $id)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $role = Role::where('guard_name', 'branch')
            ->where('branch_id', $branchId)
            ->findOrFail($id);

        if ($role->name === 'Branch Admin') {
            Toastr::error('Default Branch Admin role cannot be deleted.', 'Error');
            return back();
        }

        $role->delete();
        Toastr::success('Role deleted successfully!', 'Success');
        return back();
    }
}
