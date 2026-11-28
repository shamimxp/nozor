<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Admin\Concerns\HandlesTrash;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\User;
use App\Services\Deletion\SoftDeleteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Yajra\DataTables\Facades\DataTables;

class CustomerController extends Controller
{
    use HandlesTrash, AuthorizesAdminModule;

    protected function trashModuleKey(): string
    {
        return 'customer';
    }

    public function __construct()
    {
        $this->authorizeAdminModule('customer', [
            'customer.edit' => ['getStatus'],
        ]);
    }


    public function index(Request $request)
    {
        if ($request->ajax()) {
            $customers = Customer::with('addresses')->latest()->get();
            return DataTables::of($customers)
                ->addIndexColumn()
                ->addColumn('addresses', function ($row) {
                    $addresses = $row->addresses->pluck('address')->toArray();
                    return implode(', ', $addresses);
                })
                ->addColumn('action', function ($row) {
                    $btn = perm_html('customer.edit', '<a href="javascript:void(0)" data-id="' . $row->id . '" class="btn btn-primary btn-sm editCustomer"><i data-feather="edit"></i></a>');
                    $btn .= perm_html('customer.delete', ' <a href="javascript:void(0)" data-id="' . $row->id . '" class="btn btn-danger btn-sm deleteCustomer"><i data-feather="trash"></i></a>');
                    return $btn;
                })
                ->rawColumns(['action'])
                ->make(true);
        }
        return view('admin.customer.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'phone' => 'required|unique:customers,phone|unique:users,phone',
            'email' => 'nullable|email|unique:customers,email|unique:users,email',
            'address' => 'nullable|array',
            'address.*' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make('12345678'),
            ]);

            $customer = Customer::create([
                'user_id' => $user->id,
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
            ]);

            if ($request->address) {
                foreach ($request->address as $addr) {
                    if ($addr) {
                        CustomerAddress::create([
                            'customer_id' => $customer->id,
                            'address' => $addr,
                        ]);
                    }
                }
            }

            DB::commit();
            return response()->json([
                'success' => 'Customer created successfully.',
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'phone' => $customer->phone
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Something went wrong. ' . $e->getMessage()], 500);
        }
    }

    public function edit($id)
    {
        $customer = Customer::with('addresses')->findOrFail($id);
        return response()->json($customer);
    }

    public function update(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);

        $phoneRules = ['required', 'unique:customers,phone,' . $id];
        $emailRules = ['nullable', 'email', 'unique:customers,email,' . $id];
        if ($customer->user_id) {
            $phoneRules[] = 'unique:users,phone,' . $customer->user_id;
            $emailRules[] = 'unique:users,email,' . $customer->user_id;
        }

        $request->validate([
            'name' => 'required',
            'phone' => $phoneRules,
            'email' => $emailRules,
            'address' => 'nullable|array',
            'address.*' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            if ($customer->user_id) {
                $user = User::find($customer->user_id);
                if ($user) {
                    $user->update([
                        'name' => $request->name,
                        'email' => $request->email,
                        'phone' => $request->phone,
                    ]);
                }
            }

            $customer->update([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
            ]);

            // Simple way: delete old addresses and add new ones
            $customer->addresses()->delete();
            if ($request->address) {
                foreach ($request->address as $addr) {
                    if ($addr) {
                        CustomerAddress::create([
                            'customer_id' => $customer->id,
                            'address' => $addr,
                        ]);
                    }
                }
            }

            DB::commit();
            return response()->json(['success' => 'Customer updated successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Something went wrong. ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id, SoftDeleteService $softDeleteService)
    {
        return $this->softDeleteRecord($id, $softDeleteService);
    }
}
