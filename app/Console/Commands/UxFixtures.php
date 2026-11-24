<?php

namespace App\Console\Commands;

use App\Models\Child;
use App\Models\Goal;
use App\Models\Halaqa;
use App\Models\User;
use App\Services\ChildDataService;
use App\Services\Individual\IndividualAccount;
use App\Services\Kid\KidAccount;
use App\Services\Plan\GoalService;
use App\Services\Plan\PlanService;
use App\Services\Plan\SplitDefaults;
use App\Services\Settings;
use App\Support\GroupContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * UPDATE-09 W0/W6 usability fixtures (STAGING only, TEST clones in the TEST-W1 group + one individual group):
 *  a guardian with one child · b guardian-teacher with three · c teacher with a sub-group of four · d individual adult ·
 *  e child account (username + PIN). `create` prints ONE JSON line (logins, passwords, ids); `purge` removes every TEST row
 *  it created (by the «TEST UX» name prefix). Never touches real users / the protected group.
 */
class UxFixtures extends Command
{
    protected $signature = 'khota:ux-fixtures {action : create|purge} {--fresh : no plan yet (first-run flow)}';

    protected $description = 'UPDATE-09 usability personas (TEST clones) — create / purge';

    public const GROUP = 13; // TEST-W1

    public const PREFIX = 'TEST UX';

    public function handle(): int
    {
        if (config('app.instance') === 'live' || app()->environment('production')) {
            $this->error('refused on production');

            return self::FAILURE;
        }
        if ($this->argument('action') === 'purge') {
            $this->purge();
            $this->line('R:ok');

            return self::SUCCESS;
        }
        $this->purge();
        $out = GroupContext::run(self::GROUP, fn () => $this->create());
        $this->line('R:'.json_encode($out, JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }

    private function user(string $name, string $role): array
    {
        $pw = 'ux'.Str::random(10);
        $mobile = '0109'.str_pad((string) random_int(1000000, 8999999), 7, '0', STR_PAD_LEFT);
        $u = User::create(['name' => $name.' ('.self::PREFIX.')', 'mobile' => $mobile, 'password' => $pw, 'must_change_password' => false, 'is_active' => true]);
        $u->assignRole($role);

        return [$u, ['login' => $mobile, 'password' => $pw, 'id' => $u->id]];
    }

    private function child(string $name, int $age, ?int $halaqa = null): Child
    {
        return Child::create(['name' => $name.' ('.self::PREFIX.')', 'birth_date' => now()->subYears($age)->toDateString(), 'gender' => 'boy', 'halaqa_id' => $halaqa,
            'status' => 'active', 'joined_at' => now()->toDateString()]);
    }

    private function guard(User $u, Child $c, bool $teacher = false): void
    {
        DB::table('guardians')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'relation' => 'father', 'is_primary' => true, 'family_teacher' => $teacher, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('consents')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'policy_version' => (string) app(Settings::class)->get('policy_version'), 'accepted_at' => now(), 'ip' => '127.0.0.1', 'created_at' => now(), 'updated_at' => now()]);
    }

    /** the same plan «خطة الحفظ» saves: جزء تبارك, 3 ayat a day, every day except Friday */
    private function plan(Child $c, User $by): void
    {
        if ($this->option('fresh')) {
            return;
        }
        auth()->setUser($by);
        $c->forceFill(['prefs' => array_merge($c->prefs ?? [], ['plan_days' => [6, 0, 1, 2, 3, 4]])])->save();
        $g = new Goal(['child_id' => $c->id, 'title' => 'ختم جزء تبارك', 'target_type' => 'juz', 'target' => ['juz' => 29], 'start_date' => now()->toDateString(),
            'due_date' => now()->addMonths(4)->toDateString(), 'daily_ayat' => 3, 'status' => 'active']);
        $g->forceFill(['created_by' => $by->id, 'created_role' => 'parent'])->save();
        app(GoalService::class)->refresh($g);
        app(SplitDefaults::class)->apply($c, $g, 3, $by);
        app(PlanService::class)->build($c, now());
    }

    private function create(): array
    {
        $out = [];
        // a — guardian, one child, no teacher (the guardian teaches automatically)
        [$a, $out['a']] = $this->user('ولي أمر', 'parent');
        $ca = $this->child('يوسف', 9);
        $this->guard($a, $ca);
        $this->plan($ca, $a);
        $out['a']['children'] = [$ca->id];
        // b — guardian-teacher, three children
        [$b, $out['b']] = $this->user('ولي محفظ', 'parent');
        foreach (['مريم' => 7, 'عمر' => 10, 'سلمى' => 12] as $n => $age) {
            $c = $this->child($n, $age);
            $this->guard($b, $c, true);
            $this->plan($c, $b);
            $out['b']['children'][] = $c->id;
        }
        // c — teacher, a sub-group of four
        [$t, $out['c']] = $this->user('محفظ', 'teacher');
        $h = Halaqa::create(['group_id' => self::GROUP, 'name' => 'حلقة ('.self::PREFIX.')', 'teacher_id' => $t->id, 'gender' => 'mixed', 'active' => true, 'schedule' => ['days' => [6, 0, 1, 2, 3, 4]]]);
        foreach (['خالد' => 8, 'حمزة' => 9, 'آدم' => 11, 'زياد' => 13] as $n => $age) {
            $c = $this->child($n, $age, $h->id);
            $this->plan($c, $t);
            $out['c']['children'][] = $c->id;
        }
        $out['c']['halaqa'] = $h->id;
        // e — child account (its guardian = a)
        [$ea] = $this->user('ولي أمر رقية', 'parent');
        $ce = $this->child('رقية', 8);
        $this->guard($ea, $ce);
        $this->plan($ce, $ea);
        $user = 'uxkid'.Str::lower(Str::random(6));
        $ce->forceFill(['kid_account' => true, 'kid_username' => $user])->save();
        KidAccount::setPin($ce, '4826');
        $out['e'] = ['login' => $user, 'pin' => '4826', 'children' => [$ce->id]];
        // d — individual adult (his own personal group)
        $pw = 'ux'.Str::random(10);
        $mobile = '0109'.str_pad((string) random_int(1000000, 8999999), 7, '0', STR_PAD_LEFT);
        $r = GroupContext::run(null, fn () => app(IndividualAccount::class)->create(['name' => 'فرد ('.self::PREFIX.')', 'mobile' => $mobile, 'email' => null, 'password' => $pw,
            'birth_date' => now()->subYears(30)->toDateString(), 'gender' => 'boy']));
        GroupContext::run($r['group']->id, fn () => $this->plan($r['child'], $r['user']));
        $out['d'] = ['login' => $mobile, 'password' => $pw, 'id' => $r['user']->id, 'children' => [$r['child']->id], 'group' => $r['group']->id];

        return $out;
    }

    private function purge(): void
    {
        $svc = app(ChildDataService::class);
        $users = User::withoutGlobalScopes()->where('name', 'like', '%'.self::PREFIX.'%')->pluck('id')->all();
        foreach (Child::withoutGlobalScopes()->where('name', 'like', '%'.self::PREFIX.'%')->get() as $c) {
            foreach (['plan_marks', 'child_group', 'schedule_days', 'sync_events'] as $t) {
                if (\Illuminate\Support\Facades\Schema::hasTable($t) && \Illuminate\Support\Facades\Schema::hasColumn($t, 'child_id')) {
                    DB::table($t)->where('child_id', $c->id)->delete();
                }
            }
            $svc->purge($c, $users[0] ?? 1);
        }
        Halaqa::withoutGlobalScopes()->where('name', 'like', '%'.self::PREFIX.'%')->forceDelete();
        foreach (DB::table('groups')->where('type', 'individual')->where('name', 'like', '%'.self::PREFIX.'%')->pluck('id') as $gid) {
            DB::table('halaqat')->where('group_id', $gid)->delete();
            DB::table('groups')->where('id', $gid)->delete();
        }
        if ($users) {
            DB::table('notifications')->where('notifiable_type', User::class)->whereIn('notifiable_id', $users)->delete();
            DB::table('model_has_roles')->where('model_type', User::class)->whereIn('model_id', $users)->delete();
            DB::table('sessions')->whereIn('user_id', $users)->delete();
            User::withoutGlobalScopes()->whereIn('id', $users)->forceDelete();
        }
    }
}
