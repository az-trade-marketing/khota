<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Forced password change on first login (owner/admin + invited users with temp passwords). */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && $u->must_change_password && ! $request->routeIs('password.change', 'password.change.save', 'logout', 'livewire.*')) {
            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
