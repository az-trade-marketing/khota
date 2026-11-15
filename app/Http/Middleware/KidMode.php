<?php

namespace App\Http\Middleware;

use App\Models\Child;
use App\Support\GroupContext;
use App\Support\Viewer;
use Closure;
use Illuminate\Http\Request;

/** Child view session: `kid_child_id` set by PIN login or by a guardian's "switch to child view". */
class KidMode
{
    public function handle(Request $request, Closure $next)
    {
        // UPDATE-02: a kid session is scoped to its own child only — never to an adult logged in on the same device
        Viewer::$override = ['user' => null];
        GroupContext::clear(); // the child's own record only, whatever adult group is active on this device
        $id = $request->session()->get('kid_child_id');
        $child = $id ? Child::find($id) : null;
        // UPDATE-08 W4: a PIN / QR session ends the moment the adult changes the PIN, rotates the QR or closes the account
        if ($child && $request->session()->get('kid_via') !== 'parent' && $request->session()->has('kid_sig')
            && ! hash_equals(\App\Services\Kid\KidAccount::deviceValue($child), (string) $request->session()->get('kid_sig'))) {
            $child = null;
        }
        if ($child && $request->session()->get('kid_via') === 'qr' && ! $child->kid_account) {
            $child = null;
        }
        if (! $child && ($dev = \App\Services\Kid\KidAccount::fromDevice($request->cookie(\App\Services\Kid\KidAccount::COOKIE)))) {
            $child = $dev; // this device stays signed in (child account)
            $request->session()->put(['kid_child_id' => $child->id, 'kid_via' => 'device', 'kid_sig' => \App\Services\Kid\KidAccount::deviceValue($child)]);
        }
        if (! $child) {
            $request->session()->forget(['kid_child_id', 'kid_via', 'kid_sig']);

            return redirect()->route('kid.login')->withoutCookie(\App\Services\Kid\KidAccount::COOKIE);
        }
        $request->attributes->set('kid', $child);

        return $next($request);
    }
}
