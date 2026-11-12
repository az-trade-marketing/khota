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
            $g = Group::create(['type' => 'individual', 'name' => 'حساب '.$d['name'], 'created_by' => $u->id, 'storage_quota_mb' => 512]);
            $child = GroupContext::run($g->id, function () use ($u, $g, $d) {
                $u->assignRole('parent');
                $h = Halaqa::create(['group_id' => $g->id, 'name' => 'مجموعتي', 'teacher_id' => $u->id, 'gender' => 'mixed', 'active' => true, 'schedule' => ['days' => []]]);
                $h->responsibles()->syncWithoutDetaching([$u->id => ['kind' => 'guardian']]);
                $c = Child::create(['name' => $d['name'], 'birth_date' => $d['birth_date'], 'gender' => $d['gender'], 'halaqa_id' => $h->id,
                    'joined_at' => now()->toDateString(), 'status' => 'active', 'prefs' => ['garden' => false, 'individual' => true]]);
                $c->forceFill(['self_user_id' => $u->id])->save();
                DB::table('guardians')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'relation' => 'self', 'is_primary' => true, 'family_teacher' => true, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('consents')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'policy_version' => (string) app(Settings::class)->get('policy_version'),
                    'accepted_at' => now(), 'ip' => request()->ip(), 'created_at' => now(), 'updated_at' => now()]);

                return $c;
            });
            activity('individual')->causedBy($u)->performedOn($child)->log('individual account created');

            return ['user' => $u, 'group' => $g, 'child' => $child];
        });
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
