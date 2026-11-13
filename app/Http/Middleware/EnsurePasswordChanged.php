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
        // UPDATE-07 W0: suspended accounts and «اعمل خروج من كل الأجهزة» (owner) end the session on the next request
        // (sessions live in Redis — we cannot list them per user, so each session carries its login time)
        if ($u && $request->hasSession()) {
            $at = (int) $request->session()->get('auth_at', 0);
            if (! $at) {
                $request->session()->put('auth_at', $at = time());
            }
            $suspended = $u->is_active !== null && ! $u->is_active; // a model created in this request may not carry the DB default yet
            if ($suspended || $at < (int) ($u->pref('force_logout_at') ?? 0)) {
                \Illuminate\Support\Facades\Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('status_warn', ! $suspended ? 'اتعمل خروج من الجهاز ده — ادخل تاني.' : 'الحساب ده موقوف — كلّم المسؤول.');
            }
        }
        if ($u && $u->must_change_password && ! $request->routeIs('password.change', 'password.change.save', 'logout', 'livewire.*')) {
            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
