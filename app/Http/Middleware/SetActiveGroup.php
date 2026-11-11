<?php

namespace App\Http\Middleware;

use App\Support\GroupContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** UPDATE-02 W2: resolve the active group (= permission team) BEFORE route-model binding and policies run. */
class SetActiveGroup
{
    public function handle(Request $request, Closure $next)
    {
        GroupContext::reset();
        $u = Auth::guard('web')->user();
        if ($u) {
            $id = GroupContext::resolveFor($u, (int) $request->session()->get('group_id') ?: null);
            GroupContext::set($id);
            if ($id && (int) $request->session()->get('group_id') !== $id) {
                $request->session()->put('group_id', $id);
            }
        }

        return $next($request);
    }
}
