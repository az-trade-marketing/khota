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
            // UPDATE-04 W4 «ملفي أنا»: pages about MY OWN record run in my personal group; leaving it (a page about one of my
            // children/halaqa, or any other page) returns to my main group. Only groups I belong to; policies still decide access.
            $route = $request->route();
            $cid = $route?->parameter('child');
            if ($cid === null && is_numeric($rid = $route?->parameter('recitation'))) {
                $cid = \Illuminate\Support\Facades\DB::table('recitations')->where('id', (int) $rid)->value('child_id');
            }
            $cid = $cid instanceof \App\Models\Child ? $cid->getKey() : $cid;
            $personal = $id && ! $u->pref('individual') && \Illuminate\Support\Facades\DB::table('groups')->where('id', $id)->value('type') === 'individual';
            if (is_numeric($cid) && $id) {
                // ONLY two moves (UPDATE-02 isolation otherwise unchanged): into MY OWN record's group, or out of my personal group
                $of = GroupContext::groupsOfChild((int) $cid);
                $mine = (int) \Illuminate\Support\Facades\DB::table('children')->where('id', (int) $cid)->value('self_user_id') === (int) $u->getKey();
                if ($mine && ! $u->pref('individual') && ($pg = \App\Services\Individual\IndividualAccount::personalGroupId($u))) {
                    $id = $pg; // a member's «ملفي أنا» rows always live in his personal group (shared or not) — never stamped with the dar
                } elseif (($mine || $personal) && $of && ! in_array($id, $of, true) && ($both = array_values(array_intersect($of, GroupContext::groupsFor($u))))) {
                    $id = $both[0];
                }
            } elseif ($id && $request->isMethod('GET') && ! $request->ajax() && str_contains((string) $request->header('Accept'), 'text/html')
                && $personal) {
                // a member's private personal group is only "active" on pages about his own record — any other page = his main group
                $id = \App\Services\Individual\IndividualAccount::mainGroupId($u) ?? $id;
            }
            // UPDATE-05 W6: a Livewire update about MY OWN «أنا» record always runs in my personal group (whatever another tab or
            // page did to the session meanwhile) — request-only, the session group is left alone
            if ($request->is('livewire/update') && ! $u->pref('individual') && ($self = \Illuminate\Support\Facades\DB::table('children')->where('self_user_id', $u->getKey())->whereNull('deleted_at')->value('id'))
                && preg_match('/Models\\\\+Child\\\\*"[^}]{0,40}?key\\\\*"\s*:\s*'.(int) $self.'\b/', (string) $request->getContent())
                && ($pg = \App\Services\Individual\IndividualAccount::personalGroupId($u))) {
                GroupContext::set($pg);

                return $next($request);
            }
            GroupContext::set($id);
            if ($id && (int) $request->session()->get('group_id') !== $id) {
                $request->session()->put('group_id', $id);
            }
        }

        return $next($request);
    }
}
