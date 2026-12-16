<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = auth('branch')->user();
        return view('branch.profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $user = auth('branch')->user();
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'phone_number' => 'nullable|string|max:30',
        ]);

        $user->update($validated);
        Toastr::success('Profile updated successfully.', 'Success');
        return back();
    }

    public function updatePassword(Request $request)
    {
        $user = auth('branch')->user();
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password does not match.']);
        }

        $user->update(['password' => Hash::make($request->password)]);
        Toastr::success('Password changed successfully.', 'Success');
        return back();
    }
}
