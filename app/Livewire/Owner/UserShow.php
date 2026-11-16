<?php

namespace App\Livewire\Owner;

use App\Livewire\Admin\Users as GroupUsers;
use App\Models\Child;
use App\Models\Group;
use App\Models\User;
use App\Services\Individual\IndividualAccount;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * UPDATE-07 W0 owner user page: groups & role per group (add / remove / change / make manager), linked children
 * («ولي الأمر هو المحفظ» per child, link / unlink), «ملفي أنا» + «اعرض حفظي في المجموعة», temporary password,
 * suspend / activate, force logout, push devices, recent activity. Every action is audit-logged.
 */
#[Layout('layouts.admin', ['title' => 'حساب'])]
class UserShow extends Component
{
    public int $userId;

    public int $addGroup = 0;

    public string $addRole = 'parent';

    public string $childQ = '';

    public string $relation = 'father';

    public array $tempResult = [];

    public const ROLES = ['admin' => 'مسؤول المجموعة', 'supervisor' => 'مشرف', 'teacher' => 'محفظ', 'parent' => 'ولي أمر'];

    public function mount(int $user): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
        $this->userId = User::withoutGlobalScopes()->findOrFail($user)->id;
    }

    private function u(): User
    {
        abort_unless(auth()->user()->isOwner(), 403);

        return User::withoutGlobalScopes()->findOrFail($this->userId);
    }

    private function log(string $what, array $props = [], $subject = null): void
    {
        activity('owner')->causedBy(auth()->user())->performedOn($subject ?? $this->u())->withProperties($props)->log($what);
    }

    /** add / remove one role in one group (spatie team = group) */
    public function setRole(int $gid, string $role, bool $on): void
    {
        $u = $this->u();
        abort_unless(isset(self::ROLES[$role]), 422);
        $g = Group::findOrFail($gid);
        abort_if($g->type === 'individual', 422);
        GroupContext::run($g->id, function () use ($u, $role, $on) {
            $u->unsetRelation('roles');
            $on ? $u->assignRole($role) : $u->removeRole($role);
        });
        $this->log($on ? 'role added in group' : 'role removed in group', ['group' => $g->id, 'role' => $role]);
        $this->dispatch('toast', msg: $on ? 'اتضاف الدور ✓' : 'اتشال الدور ✓');
    }

    public function addMembership(): void
    {
        $this->validate(['addGroup' => 'required|integer|min:1', 'addRole' => 'required|in:'.implode(',', array_keys(self::ROLES))]);
        $this->setRole($this->addGroup, $this->addRole, true);
        $this->addGroup = 0;
    }

    public function toggleTeacher(int $childId): void
    {
        $u = $this->u();
        $row = DB::table('guardians')->where('user_id', $u->id)->where('child_id', $childId)->first() ?? abort(404);
        DB::table('guardians')->where('id', $row->id)->update(['family_teacher' => ! $row->family_teacher, 'updated_at' => now()]);
        $this->log('guardian-is-teacher switched', ['child' => $childId, 'on' => ! $row->family_teacher]);
    }

    public function unlinkChild(int $childId): void
    {
        $u = $this->u();
        DB::table('guardians')->where('user_id', $u->id)->where('child_id', $childId)->delete();
        $this->log('guardian unlinked', ['child' => $childId]);
        $this->dispatch('toast', msg: 'اتفك الربط ✓ (حفظ الطفل زي ما هو)');
    }

    public function linkChild(int $childId): void
    {
        $u = $this->u();
        $c = Child::withoutGlobalScopes()->findOrFail($childId);
        abort_unless(in_array($this->relation, ['father', 'mother', 'guardian', 'other'], true), 422);
        DB::table('guardians')->insertOrIgnore(['user_id' => $u->id, 'child_id' => $c->id, 'relation' => $this->relation, 'is_primary' => false,
            'family_teacher' => false, 'created_at' => now(), 'updated_at' => now()]);
        $this->log('guardian linked', ['child' => $c->id, 'relation' => $this->relation]);
        $this->childQ = '';
        $this->dispatch('toast', msg: 'اتربط بالطفل ✓');
    }

    public function enableSelf(IndividualAccount $acc): void
    {
        $c = $acc->enableSelf($this->u());
        $this->log('«ملفي أنا» enabled by the owner', ['child' => $c->id]);
    }

    public function share(int $groupId, IndividualAccount $acc): void
    {
        $u = $this->u();
        $c = IndividualAccount::selfChild($u) ?? abort(404);
        $on = ! DB::table('child_group')->where('child_id', $c->id)->where('group_id', $groupId)->exists();
        $acc->share($u, $groupId, $on);
        $this->log('«اعرض حفظي في المجموعة» switched by the owner', ['group' => $groupId, 'on' => $on]);
    }

    public function tempPassword(): void
    {
        $u = $this->u();
        abort_if($u->isOwner(), 403, 'حساب مالك النظام بيتغيّر من «كلمة السر» بس.');
        $this->tempResult = GroupUsers::issueTemp($u, auth()->user());
    }

    public function toggleActive(): void
    {
        $u = $this->u();
        abort_if($u->isOwner() || $u->id === auth()->id(), 403);
        $u->forceFill(['is_active' => ! $u->is_active])->save();
        if (! $u->is_active) {
            $this->killSessions($u);
        } else {
            \App\Services\Account\AccountDeletion::cancelFor($u, auth()->user()); // UPDATE-08 W8: re-activating cancels a pending deletion
        }
        $this->log($u->is_active ? 'account activated' : 'account suspended');
        app(\App\Services\Notify\Notifier::class)->notice($u, $u->is_active ? 'حسابك اتفتح تاني — خُطى' : 'حسابك اتوقف — خُطى',
            $u->is_active ? 'حسابك في «خُطى» رجع يشتغل. تقدر تدخل عادي.' : 'حسابك في «خُطى» اتوقف مؤقتًا. للاستفسار ردّ على الرسالة دي.'); // UPDATE-08 W2
    }

    public function forceLogout(): void
    {
        $u = $this->u();
        abort_if($u->id === auth()->id(), 422);
        $this->killSessions($u);
        $this->log('forced logout');
        $this->dispatch('toast', msg: 'اتعمل خروج من كل الأجهزة ✓');
    }

    private function killSessions(User $u): void
    {
        // sessions are in Redis: every session older than this moment ends on its next request (EnsurePasswordChanged)
        $u->setPref('force_logout_at', time() + 1);
        $u->forceFill(['remember_token' => Str::random(60)])->save();
    }

    public function render()
    {
        $u = $this->u();
        $memberships = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->leftJoin('groups', 'groups.id', '=', 'model_has_roles.team_id')->where('model_type', User::class)->where('model_id', $u->id)
            ->orderBy('model_has_roles.team_id')->get(['roles.name as role', 'model_has_roles.team_id as gid', 'groups.name as gname', 'groups.type as gtype', 'groups.protected'])
            ->groupBy('gid');
        $children = DB::table('guardians')->join('children', 'children.id', '=', 'guardians.child_id')->where('guardians.user_id', $u->id)
            ->get(['children.id', 'children.name', 'children.code', 'children.self_user_id', 'guardians.relation', 'guardians.family_teacher']);
        $childGroups = DB::table('child_group')->join('groups', 'groups.id', '=', 'child_group.group_id')->leftJoin('halaqat', 'halaqat.id', '=', 'child_group.halaqa_id')
            ->whereIn('child_group.child_id', $children->pluck('id')->push(0))->get(['child_group.child_id', 'groups.name as gname', 'halaqat.name as hname'])->groupBy('child_id');
        $self = IndividualAccount::selfChild($u);
        $found = mb_strlen(trim($this->childQ)) >= 2 ? Child::withoutGlobalScopes()->where(fn ($w) => $w->where('name', 'like', '%'.trim($this->childQ).'%')->orWhere('code', trim($this->childQ)))
            ->whereNull('deleted_at')->limit(8)->get(['id', 'name', 'code']) : collect();

        return view('livewire.owner.user-show', [
            'u' => $u, 'memberships' => $memberships, 'children' => $children, 'childGroups' => $childGroups,
            'responsible' => DB::table('halaqat')->join('groups', 'groups.id', '=', 'halaqat.group_id')->whereNull('halaqat.deleted_at')
                ->where(fn ($w) => $w->where('teacher_id', $u->id)->orWhereIn('halaqat.id', DB::table('halaqa_responsibles')->where('user_id', $u->id)->select('halaqa_id')))
                ->get(['halaqat.id', 'halaqat.name', 'groups.name as gname']),
            'self' => $self, 'selfGroups' => $self ? DB::table('child_group')->where('child_id', $self->id)->pluck('group_id')->all() : [],
            'realGroups' => DB::table('groups')->where('type', '!=', 'individual')->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'push' => DB::table('push_subscriptions')->where('subscribable_type', User::class)->where('subscribable_id', $u->id)->orderByDesc('updated_at')->get(['endpoint', 'created_at', 'updated_at']),
            'activity' => DB::table('activity_log')->where(fn ($w) => $w->where(fn ($x) => $x->where('causer_type', User::class)->where('causer_id', $u->id))
                ->orWhere(fn ($x) => $x->where('subject_type', User::class)->where('subject_id', $u->id)))->orderByDesc('id')->limit(15)->get(['description', 'log_name', 'created_at', 'causer_id']),
            'found' => $found,
        ]);
    }
}
