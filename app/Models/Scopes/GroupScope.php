<?php

namespace App\Models\Scopes;

use App\Models\User;
use App\Support\GroupContext;
use App\Support\Viewer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * UPDATE-02 W2 data isolation: a signed-in user only ever sees rows of the ACTIVE group.
 *  - Child: member of the group (child_group)            - User: has a role in the group (or is the viewer)
 *  - per-group rows (goals, evaluations, reports, halaqat, attendance): group_id = active group
 * No viewer (console, queue, kid session, login lookups) → no filter. Callers that must look across groups use
 * withoutGlobalScopes() explicitly (login, codes, uniqueness, owner «المجموعات»).
 */
class GroupScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        // filter whenever a group is active (web requests, per-group batch runs); a signed-in viewer without any group sees nothing
        $gid = GroupContext::id();
        $viewer = Viewer::user();
        if (! $gid) {
            if ($viewer) {
                // no group yet (e.g. the session guard is still loading the user): a viewer only ever sees himself.
                // NOT 1=0 on users — that would null the guard's own user lookup (re-entrant load) and log everyone out.
                $model->getTable() === 'users' ? $builder->where('users.id', $viewer->getKey()) : $builder->whereRaw('1 = 0');
            }

            return;
        }
        $table = $model->getTable();
        match ($table) {
            'children' => $builder->whereExists(fn ($q) => $q->selectRaw('1')->from('child_group')
                ->whereColumn('child_group.child_id', 'children.id')->where('child_group.group_id', $gid)),
            'users' => $builder->where(fn ($w) => $w->where('users.id', $viewer?->getKey() ?? 0)->orWhereExists(fn ($q) => $q->selectRaw('1')
                ->from('model_has_roles')->whereColumn('model_has_roles.model_id', 'users.id')
                ->where('model_has_roles.model_type', User::class)->where('model_has_roles.team_id', $gid))),
            default => $builder->where($model->qualifyColumn('group_id'), $gid),
        };
    }
}
