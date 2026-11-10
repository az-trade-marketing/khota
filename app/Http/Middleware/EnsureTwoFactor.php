<?php

namespace App\Http\Middleware;

use App\Services\Settings;
use Closure;
use Illuminate\Http\Request;

/** When admin_totp is on, owner/admin must pass TOTP once per session (set it up on first use). */
class EnsureTwoFactor
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && $u->isAdmin() && app(Settings::class)->get('admin_totp') && ! $request->session()->get('2fa_ok')
            && ! $request->routeIs('twofactor.*', 'logout', 'password.change', 'password.change.save', 'livewire.*')) {
            return redirect()->route('twofactor.show');
        }

        return $next($request);
    }
}
