<?php

namespace App\Http\Controllers;

use App\Policies\ChildPolicy;
use App\Services\Individual\IndividualAccount;
use App\Support\GroupContext;
use Illuminate\Http\Request;

/** Role-based landing. */
class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        $u = $request->user();
        // UPDATE-03 W4: an individual learner (in his personal group) lands on his own plan
        if (GroupContext::group()?->type === 'individual' && ($self = IndividualAccount::selfChild($u))) {
            return redirect()->route('app.plan', $self);
        }
        if ($u->hasAnyRole(['owner', 'admin', 'supervisor'])) {
            return redirect()->route('admin.dashboard');
        }
        if ($u->hasRole('teacher')) {
            return redirect()->route('app.home');
        }
        if ($u->hasRole('parent')) {
            return redirect()->route('parent.home');
        }
        abort(403, 'الحساب ده مالوش دور في النظام لسه. كلم إدارة الدار.');
    }

    /** /app → last opened child (if still visible) or the first one in the switcher. */
    public function app(Request $request)
    {
        $u = $request->user();
        $q = ChildPolicy::visibleQuery($u)->where('status', 'active');
        $last = $u->pref('last_child_id');
        $child = ($last ? (clone $q)->whereKey($last)->first() : null) ?? $q->orderBy('name')->first();
        if ($child && $u->can('view', $child)) {
            return redirect()->route('app.map', $child);
        }
        if ($u->hasRole('parent')) {
            return redirect()->route('parent.home');
        }

        return view('app-empty');
    }
}
