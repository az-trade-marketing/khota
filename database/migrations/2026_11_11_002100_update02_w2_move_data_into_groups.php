<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * UPDATE-02 W2 data move (no row is deleted or changed in meaning):
 *  - group #1 «دار النور» (type dar) ← every existing non-onboard child/halaqa/role (the demo Dar);
 *  - one group per users.onboard_group (type family, protected copied) with one sub-group «مجموعة <name>» per member
 *    (member = responsible), children → their guardian's sub-group; the platform owner = group manager (admin role);
 *  - roles get team ids (owner → team 0); per-group rows get the child's group.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('groups')->exists()) {
            return; // idempotent
        }
        if (! DB::table('children')->exists() && ! DB::table('halaqat')->exists()) {
            return; // fresh install (production / tests): the owner creates the first group from «المجموعات»
        }
        $now = now();
        $User = User::class;
        $roleId = fn (string $n) => DB::table('roles')->where('name', $n)->where('guard_name', 'web')->value('id');
        $ownerIds = DB::table('model_has_roles')->where('role_id', $roleId('owner'))->where('model_type', $User)->pluck('model_id')->all();

        $g1 = DB::table('groups')->insertGetId(['type' => 'dar', 'name' => 'دار النور', 'protected' => false, 'status' => 'active',
            'created_by' => $ownerIds[0] ?? null, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('halaqat')->update(['group_id' => $g1]);
        foreach (DB::table('halaqat')->whereNotNull('teacher_id')->get() as $h) {
            DB::table('halaqa_responsibles')->insertOrIgnore(['halaqa_id' => $h->id, 'user_id' => $h->teacher_id, 'kind' => 'teacher', 'created_at' => $now, 'updated_at' => $now]);
        }
        foreach (DB::table('children')->whereNull('onboard_group')->get(['id', 'halaqa_id', 'joined_at']) as $c) {
            DB::table('child_group')->insert(['child_id' => $c->id, 'group_id' => $g1, 'halaqa_id' => $c->halaqa_id, 'joined_at' => $c->joined_at, 'created_at' => $now, 'updated_at' => $now]);
        }
        // group #1 settings: the Dar's phone/logo become group settings (name = the group's name)
        foreach (['dar_phone', 'dar_logo'] as $k) {
            $v = DB::table('settings')->where('key', $k)->value('value');
            if ($v !== null) {
                DB::table('group_settings')->insert(['group_id' => $g1, 'key' => $k, 'value' => $v, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $teamOf = []; // user id => group id
        foreach (DB::table('users')->whereNotNull('onboard_group')->distinct()->pluck('onboard_group') as $name) {
            $members = DB::table('users')->where('onboard_group', $name)->orderBy('id')->get(['id', 'name', 'protected']);
            $gid = DB::table('groups')->insertGetId(['type' => 'family', 'name' => $name, 'protected' => $members->contains('protected', 1) || $members->contains('protected', true),
                'status' => 'active', 'created_by' => $ownerIds[0] ?? null, 'created_at' => $now, 'updated_at' => $now]);
            $sub = [];
            foreach ($members as $m) {
                $teamOf[$m->id] = $gid;
                $sub[$m->id] = DB::table('halaqat')->insertGetId(['group_id' => $gid, 'name' => 'مجموعة '.$m->name, 'teacher_id' => $m->id, 'gender' => 'mixed',
                    'active' => true, 'schedule' => json_encode(['days' => []]), 'created_at' => $now, 'updated_at' => $now]);
                DB::table('halaqa_responsibles')->insert(['halaqa_id' => $sub[$m->id], 'user_id' => $m->id, 'kind' => 'guardian', 'created_at' => $now, 'updated_at' => $now]);
            }
            foreach (DB::table('children')->where('onboard_group', $name)->get(['id', 'joined_at']) as $c) {
                $g = DB::table('guardians')->where('child_id', $c->id)->whereIn('user_id', array_keys($sub))->orderByDesc('is_primary')->orderBy('id')->value('user_id');
                $h = $g ? $sub[$g] : null;
                DB::table('child_group')->insert(['child_id' => $c->id, 'group_id' => $gid, 'halaqa_id' => $h, 'joined_at' => $c->joined_at, 'created_at' => $now, 'updated_at' => $now]);
                DB::table('children')->where('id', $c->id)->update(['halaqa_id' => $h]);
            }
            foreach ($ownerIds as $o) { // the platform owner manages the onboard group
                DB::table('model_has_roles')->insertOrIgnore(['team_id' => $gid, 'role_id' => $roleId('admin'), 'model_type' => $User, 'model_id' => $o]);
            }
        }
        // roles → teams (the rows still have team_id 0 from the schema migration)
        foreach (DB::table('model_has_roles')->where('team_id', 0)->get() as $r) {
            if (in_array($r->model_id, $ownerIds) && (int) $r->role_id === (int) $roleId('owner')) {
                continue; // platform level
            }
            DB::table('model_has_roles')->where((array) $r)->update(['team_id' => $teamOf[$r->model_id] ?? $g1]);
        }
        // per-group rows follow the child's group
        $childGroup = DB::table('child_group')->pluck('group_id', 'child_id')->all();
        foreach (['goals', 'evaluations', 'weekly_reports', 'daily_plans', 'recitations', 'home_recordings', 'deed_logs'] as $t) {
            foreach (array_unique($childGroup) as $gid) {
                DB::table($t)->whereNull('group_id')->whereIn('child_id', array_keys(array_filter($childGroup, fn ($g) => $g === $gid)))->update(['group_id' => $gid]);
            }
        }
        DB::table('attendance')->whereNull('group_id')->update(['group_id' => DB::raw('(SELECT group_id FROM halaqat WHERE halaqat.id = attendance.halaqa_id)')]);
    }

    public function down(): void {}
};
