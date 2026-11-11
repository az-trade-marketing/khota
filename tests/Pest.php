<?php

use App\Models\Child;
use App\Models\Consent;
use App\Models\Group;
use App\Models\Halaqa;
use App\Models\User;
use App\Services\Settings;
use App\Support\GroupContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\World;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

// UPDATE-02 shared fixture (W2/W4 tests)
/** A second group (mosque) with its own manager, teacher, parent and child. */
function secondGroup(World $w): array
{
    $g = Group::create(['type' => 'mosque', 'name' => 'مسجد التقوى']);

    return GroupContext::run($g->id, function () use ($g) {
        $mk = function (string $n, string $m, string $role) {
            $u = User::create(['name' => $n, 'mobile' => $m, 'password' => 'secret123']);
            $u->assignRole($role);

            return $u;
        };
        $mgr = $mk('مسؤول المسجد', '01077700001', 'admin');
        $t = $mk('محفظ المسجد', '01077700002', 'teacher');
        $p = $mk('ولي أمر المسجد', '01077700003', 'parent');
        $h = Halaqa::create(['name' => 'حلقة العصر', 'teacher_id' => $t->id, 'schedule' => ['days' => [0, 2]]]);
        $c = Child::create(['name' => 'زياد', 'birth_date' => now()->subYears(10), 'halaqa_id' => $h->id]);
        $c->guardians()->attach($p->id, ['relation' => 'father', 'is_primary' => true, 'family_teacher' => false]);
        Consent::create(['user_id' => $p->id, 'child_id' => $c->id, 'policy_version' => (string) app(Settings::class)->get('policy_version'), 'accepted_at' => now()]);

        return compact('g', 'mgr', 't', 'p', 'h', 'c');
    });
}
