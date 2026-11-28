<?php

namespace App\Http\Controllers\Admin;


use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Admin\Concerns\HandlesTrash;
use App\Http\Controllers\Controller;
use App\Services\Deletion\SoftDeleteService;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    use HandlesTrash, AuthorizesAdminModule;

    protected function trashModuleKey(): string
    {
        return 'coupon';
    }

    public function __construct()
    {
        $this->authorizeAdminModule('coupon');
    }

    public function index()
    {
        $coupons = \App\Models\Coupon::latest()->get();
        return view('admin.page.coupon.index', compact('coupons'));
    }

    public function create()
    {
        return view('admin.page.coupon.create');
    }

    public function store(Request $request)
    {
        $amountRules = ['required', 'numeric', 'min:0.01'];
        if ($request->input('type') === 'percent') {
            $amountRules[] = 'max:100';
        }

        $validated = $request->validate([
            'code' => 'required|string|max:100|unique:coupons,code',
            'type' => 'required|in:fixed,percent',
            'amount' => $amountRules,
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'nullable|in:0,1',
        ]);

        \App\Models\Coupon::create($validated);

        return redirect()->route('admin.coupon.index')->with('success', 'Coupon created successfully');
    }

    public function edit($id)
    {
        $coupon = \App\Models\Coupon::findOrFail($id);
        return view('admin.page.coupon.edit', compact('coupon'));
    }

    public function update(Request $request, $id)
    {
        $amountRules = ['required', 'numeric', 'min:0.01'];
        if ($request->input('type') === 'percent') {
            $amountRules[] = 'max:100';
        }

        $validated = $request->validate([
            'code' => 'required|string|max:100|unique:coupons,code,' . $id,
            'type' => 'required|in:fixed,percent',
            'amount' => $amountRules,
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'nullable|in:0,1',
        ]);

        $coupon = \App\Models\Coupon::findOrFail($id);
        $coupon->update($validated);

        return redirect()->route('admin.coupon.index')->with('success', 'Coupon updated successfully');
    }

    public function destroy($id, SoftDeleteService $softDeleteService)
    {
        return $this->softDeleteRecord($id, $softDeleteService);
    }
}
