<?php

namespace App\Http\Middleware;

use App\Models\Child;
use Closure;
use Illuminate\Http\Request;

/** Child view session: `kid_child_id` set by PIN login or by a guardian's "switch to child view". */
class KidMode
{
    public function handle(Request $request, Closure $next)
    {
        $id = $request->session()->get('kid_child_id');
        $child = $id ? Child::find($id) : null;
        if (! $child) {
            $request->session()->forget('kid_child_id');

            return redirect()->route('kid.login');
        }
        $request->attributes->set('kid', $child);

        return $next($request);
    }
}
