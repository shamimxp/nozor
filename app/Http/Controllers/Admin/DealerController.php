<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Admin\Concerns\HandlesTrash;
use App\Http\Controllers\Controller;
use App\Models\Dealer;
use App\Services\Deletion\SoftDeleteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class DealerController extends Controller
{
    use HandlesTrash, AuthorizesAdminModule;

    protected function trashModuleKey(): string
    {
        return 'dealer';
    }

    public function __construct()
    {
        $this->authorizeAdminModule('dealer', [
            'dealer.edit' => ['resetPassword'],
        ]);
    }


    public function index(Request $request)
    {
        if ($request->ajax()) {
            $dealers = Dealer::latest();
            
            // Apply filtering if provided in request
            if ($request->status != '') {
                $dealers->where('status', $request->status);
            }
            if ($request->is_special != '') {
                $dealers->where('is_special', $request->is_special);
            }
            if (!empty($request->phone)) {
                $dealers->where('phone', 'like', '%' . $request->phone . '%');
            }
            if (!empty($request->shop_name)) {
                $dealers->where('shop_name', 'like', '%' . $request->shop_name . '%');
            }

            return DataTables::of($dealers)
                ->addIndexColumn()
                ->editColumn('status', function ($row) {
                    if ($row->status == 1) {
                        return '<span class="badge badge-light-success">Active</span>';
                    }
                    return '<span class="badge badge-light-danger">Inactive</span>';
                })
                ->editColumn('is_special', function ($row) {
                    if ($row->is_special == 1) {
                        return '<span class="badge badge-light-info">Yes</span>';
                    }
                    return '<span class="badge badge-light-secondary">No</span>';
                })
                ->editColumn('profile_image', function($row){
                    if($row->profile_image) {
                        return '<img src="'.asset($row->profile_image).'" alt="Profile" style="width:50px;height:50px;object-fit:cover;border-radius:50%;">';
                    }
                    return '-';
                })
                ->addColumn('wallet_balance', function ($row) {
                    $bal = (float) ($row->wallet_balance ?? 0);
                    if ($bal > 0) {
                        return '<span class="badge badge-light-success font-weight-bolder font-small-3 px-1 py-50">৳ ' . number_format($bal, 2) . '</span>';
                    } elseif ($bal < 0) {
                        return '<span class="badge badge-light-danger font-weight-bolder font-small-3 px-1 py-50">৳ ' . number_format($bal, 2) . '</span>';
                    }
                    return '<span class="text-muted font-weight-bold font-small-3">৳ 0.00</span>';
                })
                ->addColumn('action', function ($row) {
                    $btn = perm_html('dealer.show', '<a href="'.route('admin.dealer.show', $row->id).'" class="btn btn-info btn-sm mr-1 viewDealer" title="View"><i data-feather="eye"></i></a>');
                    $btn .= perm_html('dealer.edit', '<a href="javascript:void(0)" data-id="' . $row->id . '" class="btn btn-primary btn-sm mr-1 editDealer" title="Edit"><i data-feather="edit"></i></a>');
                    $btn .= perm_html('dealer.edit', '<a href="javascript:void(0)" data-id="' . $row->id . '" data-name="' . e($row->name) . '" data-phone="' . e($row->phone) . '" data-shop="' . e($row->shop_name) . '" class="btn btn-outline-secondary btn-sm mr-1 resetPasswordBtn" title="Reset Password"><i data-feather="key"></i></a>');
                    $btn .= perm_html('dealer.edit', '<a href="'.route('admin.dealer.loginAs', $row->id).'" class="btn btn-success btn-sm mr-1" title="Login As Dealer"><i data-feather="log-in"></i></a>');
                    $btn .= perm_html('dealer.delete', '<a href="javascript:void(0)" data-id="' . $row->id . '" class="btn btn-danger btn-sm deleteDealer" title="Delete"><i data-feather="trash"></i></a>');
                    return $btn;
                })
                ->rawColumns(['status', 'is_special', 'profile_image', 'wallet_balance', 'action'])
                ->make(true);
        }
        return view('admin.dealer.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'shop_name' => 'required',
            'phone' => 'required|unique:dealers,phone',
            'email' => 'nullable|email',
            'password' => 'nullable|confirmed|min:6',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'nid_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'trade_license' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        try {
            DB::beginTransaction();

            $data = $request->except(['profile_image', 'nid_image', 'trade_license', '_token', 'dealer_id', '_method', 'password', 'password_confirmation', 'status', 'is_special']);
            
            if ($request->filled('password')) {
                $data['password'] = $request->password;
            } else {
                $data['password'] = $request->phone;
            }
            $data['status'] = $request->has('status') ? 1 : 0;
            $data['is_special'] = $request->has('is_special') ? 1 : 0;

            $destinationPath = public_path('uploads/dealers');
            if (($request->hasFile('profile_image') || $request->hasFile('nid_image') || $request->hasFile('trade_license')) && !is_dir($destinationPath)) {
                @mkdir($destinationPath, 0755, true);
            }
            if ($request->hasFile('profile_image')) {
                $image = $request->file('profile_image');
                $name = time().'_'.uniqid().'_profile.'.$image->getClientOriginalExtension();
                $image->move($destinationPath, $name);
                $data['profile_image'] = 'uploads/dealers/'.$name;
            }
            if ($request->hasFile('nid_image')) {
                $image = $request->file('nid_image');
                $name = time().'_'.uniqid().'_nid.'.$image->getClientOriginalExtension();
                $image->move($destinationPath, $name);
                $data['nid_image'] = 'uploads/dealers/'.$name;
            }
            if ($request->hasFile('trade_license')) {
                $image = $request->file('trade_license');
                $name = time().'_'.uniqid().'_trade.'.$image->getClientOriginalExtension();
                $image->move($destinationPath, $name);
                $data['trade_license'] = 'uploads/dealers/'.$name;
            }

            $dealer = Dealer::create($data);

            DB::commit();
            return response()->json([
                'success' => 'Dealer created successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Something went wrong. ' . $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $dealer = Dealer::findOrFail($id);
        return view('admin.dealer.show', compact('dealer'));
    }

    public function edit($id)
    {
        $dealer = Dealer::findOrFail($id);
        return response()->json($dealer);
    }

    public function update(Request $request, $id)
    {
        $dealer = Dealer::findOrFail($id);
        
        $request->validate([
            'name' => 'required',
            'shop_name' => 'required',
            'phone' => 'required|unique:dealers,phone,' . $id,
            'email' => 'nullable|email',
            'password' => 'nullable|confirmed|min:6',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'nid_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'trade_license' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        try {
            DB::beginTransaction();

            $data = $request->except(['profile_image', 'nid_image', 'trade_license', '_token', 'dealer_id', '_method', 'password', 'password_confirmation', 'status', 'is_special']);
            
            if ($request->filled('password')) {
                $data['password'] = $request->password;
            }
            $data['status'] = $request->has('status') ? 1 : 0;
            $data['is_special'] = $request->has('is_special') ? 1 : 0;

            $destinationPath = public_path('uploads/dealers');
            if (($request->hasFile('profile_image') || $request->hasFile('nid_image') || $request->hasFile('trade_license')) && !is_dir($destinationPath)) {
                @mkdir($destinationPath, 0755, true);
            }
            if ($request->hasFile('profile_image')) {
                if ($dealer->profile_image && file_exists(public_path($dealer->profile_image))) {
                    unlink(public_path($dealer->profile_image));
                }
                $image = $request->file('profile_image');
                $name = time().'_'.uniqid().'_profile.'.$image->getClientOriginalExtension();
                $image->move($destinationPath, $name);
                $data['profile_image'] = 'uploads/dealers/'.$name;
            }
            if ($request->hasFile('nid_image')) {
                if ($dealer->nid_image && file_exists(public_path($dealer->nid_image))) {
                    unlink(public_path($dealer->nid_image));
                }
                $image = $request->file('nid_image');
                $name = time().'_'.uniqid().'_nid.'.$image->getClientOriginalExtension();
                $image->move($destinationPath, $name);
                $data['nid_image'] = 'uploads/dealers/'.$name;
            }
            if ($request->hasFile('trade_license')) {
                if ($dealer->trade_license && file_exists(public_path($dealer->trade_license))) {
                    unlink(public_path($dealer->trade_license));
                }
                $image = $request->file('trade_license');
                $name = time().'_'.uniqid().'_trade.'.$image->getClientOriginalExtension();
                $image->move($destinationPath, $name);
                $data['trade_license'] = 'uploads/dealers/'.$name;
            }

            $dealer->update($data);

            DB::commit();
            return response()->json(['success' => 'Dealer updated successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Something went wrong. ' . $e->getMessage()], 500);
        }
    }

    public function resetPassword(Request $request, $id)
    {
        $dealer = Dealer::findOrFail($id);

        if ($request->input('mode') === 'default') {
            $dealer->password = $dealer->phone;
            $dealer->save();

            return response()->json([
                'success' => 'Password reset to dealer phone number (' . $dealer->phone . ') successfully.',
            ]);
        }

        $request->validate([
            'password' => 'required|string|min:6|confirmed',
        ]);

        $dealer->password = $request->password;
        $dealer->save();

        return response()->json([
            'success' => 'Dealer password updated successfully.',
        ]);
    }

    public function destroy($id, SoftDeleteService $softDeleteService)
    {
        return $this->softDeleteRecord($id, $softDeleteService);
    }
}
