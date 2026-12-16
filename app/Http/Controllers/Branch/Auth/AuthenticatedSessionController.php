<?php

namespace App\Http\Controllers\Branch\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\BranchAuth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('branch.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        return redirect()->intended(RouteServiceProvider::BRANCH_HOME);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('branch')->logout();
        session()->forget('impersonating_branch_from_admin');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('branch.login');
    }

    public function returnToAdmin(Request $request): RedirectResponse
    {
        Auth::guard('branch')->logout();
        session()->forget('impersonating_branch_from_admin');

        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.branch.index');
        }

        return redirect()->route('admin.login');
    }
}
