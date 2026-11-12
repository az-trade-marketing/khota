<?php

namespace App\Services\Individual;

use App\Models\Child;
use App\Models\Group;
use App\Models\Halaqa;
use App\Models\User;
use App\Services\ChildDataService;
use App\Services\Settings;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * UPDATE-03 W4 «حسابي الفردي» — one person, no teacher/family/group: a personal group (type فردي) with ONE member who is
 * the learner AND his own teacher. His memorisation record is a "self" Child row (self_user_id = him) — the same record
 * model as children, so plans, goals, tasmee, Mushaf, deeds all work unchanged and the record follows him into a group.
 */
class IndividualAccount
{
    public const MIN_AGE = 16;

    public function create(array $d): array
    {
        return DB::transaction(function () use ($d) {
            $u = User::create(['name' => $d['name'], 'mobile' => $d['mobile'], 'email' => $d['email'] ?: null, 'password' => $d['password'],
                'must_change_password' => false, 'is_active' => true, 'prefs' => ['individual' => true]]);
            [$g, $child] = $this->makeSelf($u, 'حساب '.$d['name'], $d);
            activity('individual')->causedBy($u)->performedOn($child)->log('individual account created');

            return ['user' => $u, 'group' => $g, 'child' => $child];
        });
    }

    /** The personal group + «مجموعتي» halaqa + the self record (learner and his own teacher). Shared by signup and «ملفي أنا». */
    private function makeSelf(User $u, string $groupName, array $d): array
    {
        $g = Group::create(['type' => 'individual', 'name' => $groupName, 'created_by' => $u->id, 'storage_quota_mb' => 512]);
        $child = GroupContext::run($g->id, function () use ($u, $g, $d) {
            $u->assignRole('parent');
            $h = Halaqa::create(['group_id' => $g->id, 'name' => 'مجموعتي', 'teacher_id' => $u->id, 'gender' => 'mixed', 'active' => true, 'schedule' => ['days' => []]]);
            $h->responsibles()->syncWithoutDetaching([$u->id => ['kind' => 'guardian']]);
            $c = Child::create(['name' => $d['name'], 'birth_date' => $d['birth_date'], 'gender' => $d['gender'], 'halaqa_id' => $h->id,
                'joined_at' => now()->toDateString(), 'status' => 'active', 'prefs' => ['garden' => false, 'individual' => true] + ($d['prefs'] ?? [])]);
            $c->forceFill(['self_user_id' => $u->id])->save();
            DB::table('guardians')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'relation' => 'self', 'is_primary' => true, 'family_teacher' => true, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('consents')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'policy_version' => (string) app(Settings::class)->get('policy_version'),
                'accepted_at' => now(), 'ip' => request()->ip(), 'created_at' => now(), 'updated_at' => now()]);

            return $c;
        });

        return [$g, $child];
    }

    /**
     * UPDATE-04 W4 «ملفي أنا» / «احفظ معاهم»: an adult MEMBER (guardian, teacher, manager, owner) gets his own learner record —
     * the same model as the individual learner, in his own PRIVATE personal group (nobody else sees it). Sharing it with a
     * group = the same record also listed in that group (child_group), exactly like an individual who joined.
     */
    public function enableSelf(User $u, array $d = []): Child
    {
        if ($c = self::selfChild($u)) {
            return $c;
        }
        $child = DB::transaction(fn () => $this->makeSelf($u, 'ملفي — '.$u->name, [
            'name' => $u->name, 'gender' => in_array($d['gender'] ?? null, ['boy', 'girl'], true) ? $d['gender'] : 'boy',
            'birth_date' => $d['birth_date'] ?? now()->subYears(30)->toDateString(), 'prefs' => ['member_self' => true],
        ])[1]);
        activity('individual')->causedBy($u)->performedOn($child)->log('«ملفي أنا» enabled (private)');

        return $child;
    }

    /** «اعرض حفظي في المجموعة»: list (or stop listing) the member's own record in one of HIS groups. Audited. */
    public function share(User $u, int $groupId, bool $on): void
    {
        $c = self::selfChild($u) ?? abort(404);
        $g = Group::findOrFail($groupId);
        abort_if($g->type === 'individual' || ! in_array($g->id, GroupContext::groupsFor($u), true), 403);
        if ($on) {
            DB::table('child_group')->insertOrIgnore(['child_id' => $c->id, 'group_id' => $g->id, 'halaqa_id' => null, 'joined_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        } else {
            DB::table('child_group')->where('child_id', $c->id)->where('group_id', $g->id)->delete();
        }
        activity('individual')->causedBy($u)->performedOn($c)->withProperties(['group' => $g->id, 'shared' => $on])->log($on ? 'my record shared with the group' : 'my record hidden from the group');
    }

    /** True for a member's «ملفي أنا» record (vs. a person who signed up alone). */
    public static function isMemberSelf(User $u): bool
    {
        return ! $u->pref('individual') && self::selfChild($u) !== null;
    }

    /** The member's personal group id (where his private rows live). */
    public static function personalGroupId(User $u): ?int
    {
        $c = self::selfChild($u);

        return $c ? (int) (DB::table('child_group')->join('groups', 'groups.id', '=', 'child_group.group_id')->where('child_group.child_id', $c->id)
            ->where('groups.type', 'individual')->value('groups.id') ?: 0) ?: null : null;
    }

    /** A member's main group (never his personal one): his chosen group if it is a real group, else his first real group. */
    public static function mainGroupId(User $u): ?int
    {
        $all = GroupContext::groupsFor($u);
        $real = DB::table('groups')->whereIn('id', $all ?: [0])->where('type', '!=', 'individual')->orderBy('id')->pluck('id')->map(fn ($i) => (int) $i)->all();
        $pref = (int) ($u->pref('group_id') ?? 0);

        return in_array($pref, $real, true) ? $pref : ($real[0] ?? null);
    }

    public static function selfChild(User $u): ?Child
    {
        return Child::withoutGlobalScopes()->where('self_user_id', $u->id)->whereNull('deleted_at')->first();
    }

    /** Join a group by its invite link: membership (parent) + the SAME record into the group. */
    public function join(User $u, Group $g): void
    {
        $c = self::selfChild($u) ?? abort(404);
        abort_if($g->type === 'individual' || $g->status !== 'active', 404);
        DB::transaction(function () use ($u, $g, $c) {
            GroupContext::run($g->id, fn () => $u->hasRole('parent') ?: $u->assignRole('parent'));
            DB::table('child_group')->insertOrIgnore(['child_id' => $c->id, 'group_id' => $g->id, 'halaqa_id' => null, 'joined_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        });
        activity('individual')->causedBy($u)->performedOn($c)->withProperties(['group' => $g->id])->log('joined a group (record kept)');
    }

    /** Leave a group: his record stays his; the group keeps its own past rows. */
    public function leave(User $u, Group $g): void
    {
        $c = self::selfChild($u) ?? abort(404);
        abort_if($g->type === 'individual', 422);
        DB::transaction(function () use ($u, $g, $c) {
            GroupContext::run($g->id, fn () => $u->syncRoles([]));
            DB::table('child_group')->where('child_id', $c->id)->where('group_id', $g->id)->delete();
        });
        activity('individual')->causedBy($u)->performedOn($c)->withProperties(['group' => $g->id])->log('left a group');
    }

    /** Delete account: his record, his personal group, his user. Irreversible (export first). */
    public function delete(User $u): void
    {
        $c = self::selfChild($u);
        DB::transaction(function () use ($u, $c) {
            if ($c) {
                app(ChildDataService::class)->purge($c, $u->id);
            }
            $groups = Group::where('type', 'individual')->where('created_by', $u->id)->get();
            DB::table('model_has_roles')->where('model_type', User::class)->where('model_id', $u->id)->delete();
            foreach ($groups as $g) {
                Halaqa::withoutGlobalScopes()->withTrashed()->where('group_id', $g->id)->forceDelete();
                $g->delete();
            }
            $u->forceFill(['mobile' => null, 'email' => null, 'name' => 'حساب محذوف', 'is_active' => false, 'password' => Str::random(40)])->saveQuietly();
            $u->delete();
        });
    }
}
