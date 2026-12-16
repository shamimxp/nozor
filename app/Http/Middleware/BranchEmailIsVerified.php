<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class BranchEmailIsVerified
{
    public function handle($request, Closure $next)
    {
        $user = Auth::guard('branch')->user();
        if (!$user) {
            return redirect()->route('branch.login');
        }

        if (!$user->status || ($user->branch && !$user->branch->status)) {
            Auth::guard('branch')->logout();
            return redirect()->route('branch.login')->withErrors([
                'email' => 'Your branch account or branch is currently inactive.',
            ]);
        }

        return $next($request);
    }
}
