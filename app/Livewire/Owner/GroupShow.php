<?php

namespace App\Livewire\Owner;

use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * UPDATE-07 W0 owner's view of ANY group (no membership needed): members + role, sub-groups with responsibles and
 * learner counts, learners, links to the group's feature switches / settings, and «ادخل المجموعة كمالك» (switches
 * the active group, so every group screen works as for its manager). The protected «عائلة عادل» is Nasser's own
 * group — visible and manageable here by the owner (never by automated tests).
 */
#[Layout('layouts.admin', ['title' => 'مجموعة'])]
class GroupShow extends Component
{
    public int $groupId;

    public function mount(int $group): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
        $this->groupId = Group::findOrFail($group)->id;
    }

    public function render()
    {
        abort_unless(auth()->user()->isOwner(), 403);
        $g = Group::findOrFail($this->groupId);
        $roleRows = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->join('users', 'users.id', '=', 'model_has_roles.model_id')
            ->where('model_has_roles.team_id', $g->id)->where('model_type', User::class)
            ->get(['users.id', 'users.name', 'users.last_login_at', 'users.is_active', 'roles.name as role'])->groupBy('id');
        $kidIds = DB::table('child_group')->where('group_id', $g->id)->pluck('child_id');
        $guardians = DB::table('guardians')->join('users', 'users.id', '=', 'guardians.user_id')->whereIn('child_id', $kidIds->push(0))
            ->whereNotIn('users.id', $roleRows->keys()->push(0))->get(['users.id', 'users.name', 'users.last_login_at', 'users.is_active'])->unique('id');
        $subs = DB::table('halaqat')->leftJoin('users', 'users.id', '=', 'halaqat.teacher_id')->where('halaqat.group_id', $g->id)->whereNull('halaqat.deleted_at')
            ->orderBy('halaqat.name')->get(['halaqat.id', 'halaqat.name', 'users.name as teacher', 'users.id as teacher_id']);
        $subCounts = DB::table('child_group')->where('group_id', $g->id)->whereNotNull('halaqa_id')->selectRaw('halaqa_id, count(*) n')->groupBy('halaqa_id')->pluck('n', 'halaqa_id');
        $resp = DB::table('halaqa_responsibles')->join('users', 'users.id', '=', 'halaqa_responsibles.user_id')->whereIn('halaqa_id', $subs->pluck('id')->push(0))
            ->get(['halaqa_id', 'users.name', 'kind'])->groupBy('halaqa_id');

        return view('livewire.owner.group-show', [
            'g' => $g, 'members' => $roleRows, 'guardians' => $guardians, 'subs' => $subs, 'subCounts' => $subCounts, 'resp' => $resp,
            'kids' => DB::table('children')->whereIn('id', $kidIds->push(0))->whereNull('deleted_at')->orderBy('name')->limit(200)->get(['id', 'name', 'code', 'self_user_id']),
            'kidCount' => $kidIds->count() - 1,
        ]);
    }
}
