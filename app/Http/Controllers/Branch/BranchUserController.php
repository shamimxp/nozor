<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Branch\BranchUser;
use Brian2694\Toastr\Facades\Toastr;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class BranchUserController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:user.show')->only('allUser');
        $this->middleware('can:user.add')->only(['userCreate', 'storeUser']);
        $this->middleware('can:user.edit')->only(['editUser', 'updateUser']);
        $this->middleware('can:user.delete')->only(['trashUser', 'userDeleted']);
        $this->middleware('can:user.restore')->only(['userRestore']);
        $this->middleware('can:user.delete-permanently')->only(['userDelete']);
    }

    public function allUser(Request $request)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        if ($request->ajax()) {
            $currentId = auth('branch')->id();
            $canEdit = auth('branch')->user()->can('user.edit');
            $canDelete = auth('branch')->user()->can('user.delete');

            return DataTables::of(BranchUser::with('roles')->where('branch_id', $branchId)->latest('id'))
                ->addIndexColumn()
                ->editColumn('name', fn ($u) => '<strong>' . e($u->name) . '</strong>')
                ->editColumn('phone_number', fn ($u) => e($u->phone_number ?: '-'))
                ->addColumn('roles_badges', function ($u) {
                    return $u->getRoleNames()->map(fn ($r) => '<span class="badge badge-light-primary mr-25">' . e($r) . '</span>')->implode('');
                })
                ->addColumn('action', function ($u) use ($currentId, $canEdit, $canDelete) {
                    if ($u->id === $currentId) {
                        return '<span class="text-muted small">Current User</span>';
                    }
                    $html = '';
                    if ($canEdit) {
                        $html .= '<a href="' . route('branch.user.edit', $u->id) . '" class="btn btn-sm btn-outline-primary mr-25">Edit</a>';
                    }
                    if ($canDelete) {
                        $html .= '<form action="' . route('branch.user.delete', $u->id) . '" method="POST" class="d-inline" onsubmit="return confirm(\'Move user to trash?\')">'
                            . csrf_field() . method_field('DELETE')
                            . '<button class="btn btn-sm btn-outline-danger">Trash</button></form>';
                    }
                    return $html ?: '—';
                })
                ->rawColumns(['name', 'roles_badges', 'action'])
                ->make(true);
        }

        return view('branch.access_control.user.index');
    }

    public function userCreate()
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $roles = Role::where('guard_name', 'branch')
            ->where('branch_id', $branchId)
            ->get();

        return view('branch.access_control.user.create', compact('roles'));
    }

    public function storeUser(Request $request)
    {
        $currentUser = auth('branch')->user();
        $branchId = (int) $currentUser->branch_id;

        $request->validate([
            'name' => 'required|string|max:100',
            'phone_number' => 'nullable|string|max:30',
            'email' => 'required|email|max:120|unique:branch_users,email',
            'password' => 'required|confirmed|string|min:6|max:64',
            'roles' => 'nullable|array',
        ]);

        $user = BranchUser::create([
            'branch_id' => $branchId,
            'code' => $currentUser->branch?->code,
            'email_verified_at' => Carbon::now(),
            'name' => trim($request->input('name')),
            'phone_number' => trim((string) $request->input('phone_number')),
            'email' => strtolower(trim($request->input('email'))),
            'password' => Hash::make($request->input('password')),
            'status' => true,
        ]);

        if ($request->filled('roles')) {
            $validRoles = Role::where('guard_name', 'branch')
                ->where('branch_id', $branchId)
                ->whereIn('id', (array) $request->input('roles'))
                ->get();
            $user->syncRoles($validRoles);
        }

        Toastr::success('Branch user created successfully!', 'Success');
        return redirect()->route('branch.user');
    }

    public function editUser(string $id)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $user = BranchUser::where('branch_id', $branchId)->findOrFail($id);
        $roles = Role::where('guard_name', 'branch')
            ->where('branch_id', $branchId)
            ->get();

        return view('branch.access_control.user.edit', compact('user', 'roles'));
    }

    public function updateUser(Request $request, string $id)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $user = BranchUser::where('branch_id', $branchId)->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:100',
            'phone_number' => 'nullable|string|max:30',
            'email' => 'required|email|max:120|unique:branch_users,email,' . $user->id,
            'password' => 'nullable|confirmed|string|min:6|max:64',
            'roles' => 'nullable|array',
        ]);

        $data = [
            'name' => trim($request->input('name')),
            'phone_number' => trim((string) $request->input('phone_number')),
            'email' => strtolower(trim($request->input('email'))),
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->input('password'));
        }

        $user->update($data);

        if ($request->has('roles')) {
            $validRoles = Role::where('guard_name', 'branch')
                ->where('branch_id', $branchId)
                ->whereIn('id', (array) $request->input('roles'))
                ->get();
            $user->syncRoles($validRoles);
        }

        Toastr::success('Branch user updated successfully!', 'Success');
        return redirect()->route('branch.user');
    }

    public function trashUser(string $id)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $user = BranchUser::where('branch_id', $branchId)->findOrFail($id);
        if ($user->id === auth('branch')->id()) {
            Toastr::error('You cannot delete your own account.', 'Error');
            return back();
        }
        $user->delete();
        Toastr::success('User moved to trash.', 'Success');
        return back();
    }

    public function userDeleted()
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $users = BranchUser::onlyTrashed()->where('branch_id', $branchId)->latest('id')->get();
        return view('branch.access_control.user.trash', compact('users'));
    }

    public function userRestore(string $id)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $user = BranchUser::withTrashed()->where('branch_id', $branchId)->findOrFail($id);
        $user->restore();
        Toastr::success('User restored.', 'Success');
        return back();
    }

    public function userDelete(string $id)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $user = BranchUser::withTrashed()->where('branch_id', $branchId)->findOrFail($id);
        $user->forceDelete();
        Toastr::success('User permanently deleted.', 'Success');
        return back();
    }
}
