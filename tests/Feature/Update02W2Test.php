<?php

use App\Livewire\Admin\Deeds;
use App\Livewire\Admin\Groups;
use App\Livewire\Admin\Rubric;
use App\Livewire\Admin\Users;
use App\Models\Child;
use App\Models\Consent;
use App\Models\Goal;
use App\Models\Group;
use App\Models\Halaqa;
use App\Models\Segment;
use App\Models\User;
use App\Services\Eval\EvaluationService;
use App\Services\Memory\RecitationService;
use App\Services\PeopleService;
use App\Services\Settings;
use App\Support\GroupConfig;
use App\Support\GroupContext;
use Database\Seeders\DeedSeeder;
use Database\Seeders\EvaluationConfigSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\World;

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

test('cross-group isolation per role: every role of group A gets 404 on group B children/halaqat, and B never sees A', function () {
    World::quran();
    $w = World::make();
    $b = secondGroup($w);
    foreach (['admin', 'supervisor', 'teacherA', 'parentA', 'familyParent'] as $role) {
        $u = $w->{$role};
        $this->actingAs($u)->get(route('app.map', $b['c']))->assertNotFound();
        $this->actingAs($u)->get(route('attendance.sheet', $b['h']))->assertNotFound();
    }
    foreach (['mgr', 't', 'p'] as $role) {
        $this->actingAs($b[$role])->get(route('app.map', $w->childA))->assertNotFound();
    }
    $this->actingAs($w->admin)->get(route('admin.children'))->assertOk()->assertSee('يوسف')->assertDontSee('زياد');
    $this->actingAs($b['mgr'])->get(route('admin.children'))->assertOk()->assertSee('زياد')->assertDontSee('يوسف');
    $this->actingAs($b['mgr'])->get(route('admin.users'))->assertOk()->assertDontSee('TeacherA');
    // the group manager is admin INSIDE his group only
    $this->actingAs($b['t'])->get(route('app.map', $b['c']))->assertOk();
    $this->actingAs($b['p'])->get(route('app.map', $b['c']))->assertOk();
    $this->actingAs($b['mgr'])->get(route('admin.groups'))->assertForbidden();
    $this->actingAs($w->owner)->get(route('admin.groups'))->assertOk()->assertSee('مسجد التقوى')->assertSee('دار النور');
});

test('switcher: a member of two groups switches; only own groups allowed; the owner may enter any group', function () {
    World::quran();
    $w = World::make();
    $b = secondGroup($w);
    GroupContext::run($b['g']->id, fn () => $w->teacherA->assignRole('teacher'));
    $this->actingAs($w->teacherA)->post(route('group.switch'), ['group_id' => $b['g']->id])->assertRedirect(route('home'));
    $this->actingAs($w->teacherA)->get(route('admin.children'))->assertForbidden(); // a teacher, not staff
    $this->actingAs($w->teacherA)->get(route('app.map', $w->childA))->assertNotFound(); // group A child hidden while in B
    $this->actingAs($w->parentB)->post(route('group.switch'), ['group_id' => $b['g']->id])->assertForbidden();
    $this->actingAs($w->owner)->post(route('group.switch'), ['group_id' => $b['g']->id])->assertRedirect();
    $this->actingAs($w->owner)->get(route('app.map', $b['c']))->assertOk();
});

test('multi-membership: inviting a mobile from another group JOINS it (no password reset link)', function () {
    World::quran();
    $w = World::make();
    $b = secondGroup($w);
    $hash = $w->parentA->fresh()->password;
    $r = GroupContext::run($b['g']->id, fn () => app(PeopleService::class)->createWithInvite('x', $w->parentA->mobile, 'parent', $b['mgr']));
    expect($r['joined'] ?? false)->toBeTrue()->and($r['invite']['url'])->toBe(route('login'))
        ->and($w->parentA->fresh()->password)->toBe($hash)
        ->and(GroupContext::groupsFor($w->parentA))->toBe([$w->group->id, $b['g']->id])
        ->and(DB::table('invites')->where('user_id', $w->parentA->id)->count())->toBe(0);
    // and a manager cannot issue a password link to a multi-group account
    GroupContext::set($b['g']->id);
    Livewire::actingAs($b['mgr'])->test(Users::class)->call('reset_', $w->parentA->id)->assertForbidden();
});

test('ONE CHILD, ONE RECORD: memorisation is shared; goals/plans are per group; who recorded shows the group', function () {
    World::quran(true);
    $w = World::make();
    $b = secondGroup($w);
    // childA also joins the mosque group (sub-group حلقة العصر)
    DB::table('child_group')->insert(['child_id' => $w->childA->id, 'group_id' => $b['g']->id, 'halaqa_id' => $b['h']->id, 'created_at' => now(), 'updated_at' => now()]);
    $rec = GroupContext::run($b['g']->id, fn () => app(RecitationService::class)->record($w->childA, $b['t'], ['kind' => 'new', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'errors' => [], 'offline_uuid' => (string) Str::uuid()]));
    expect($rec->group_id)->toBe($b['g']->id);
    GroupContext::set($w->group->id);
    expect(Segment::where('child_id', $w->childA->id)->where('surah_no', 114)->first()->status)->toBe('memorised'); // shared record
    GroupContext::run($w->group->id, fn () => Goal::create(['child_id' => $w->childA->id, 'title' => 'A', 'target_type' => 'juz', 'target' => ['juz' => 30], 'start_date' => now(), 'due_date' => now()->addMonth(), 'status' => 'active']));
    GroupContext::run($b['g']->id, fn () => Goal::create(['child_id' => $w->childA->id, 'title' => 'B', 'target_type' => 'juz', 'target' => ['juz' => 29], 'start_date' => now(), 'due_date' => now()->addMonth(), 'status' => 'active']));
    expect(GroupContext::run($w->group->id, fn () => Goal::where('child_id', $w->childA->id)->pluck('title')->all()))->toBe(['A'])
        ->and(GroupContext::run($b['g']->id, fn () => Goal::where('child_id', $w->childA->id)->pluck('title')->all()))->toBe(['B']);
    // the mosque teacher teaches childA inside the mosque group only
    expect(GroupContext::run($b['g']->id, fn () => $b['t']->can('teach', $w->childA)))->toBeTrue()
        ->and(GroupContext::run($w->group->id, fn () => $b['t']->can('teach', $w->childA)))->toBeFalse();
});

test('per-group rubric: a manager edits a COPY; the other group keeps the defaults; evaluations use their group rubric', function () {
    World::quran(true);
    $w = World::make();
    (new EvaluationConfigSeeder)->run();
    $b = secondGroup($w);
    GroupContext::set($b['g']->id);
    $lw = Livewire::actingAs($b['mgr'])->test(Rubric::class);
    $comps = collect($lw->get('comps'))->map(fn ($c) => array_merge($c, ['weight' => ['quality' => 70, 'achievement' => 10, 'retention' => 10, 'commitment' => 10][$c['key']] ?? 0]))->all();
    $lw->set('comps', $comps)->call('save')->assertHasNoErrors();
    $w8 = fn ($gid) => GroupConfig::table('eval_components', $gid)->pluck('weight', 'key');
    expect($w8($b['g']->id)['quality'])->toEqual(70)->and($w8($b['g']->id)->sum())->toEqual(100)
        ->and($w8($w->group->id)['quality'])->toEqual(40)
        ->and(DB::table('eval_components')->whereNull('group_id')->where('key', 'quality')->value('weight'))->toEqual(40);
    // evaluations are per group (same child, two rows when in two groups)
    DB::table('child_group')->insert(['child_id' => $w->childA->id, 'group_id' => $b['g']->id, 'halaqa_id' => $b['h']->id, 'created_at' => now(), 'updated_at' => now()]);
    $p = now()->format('Y-m');
    GroupContext::eachGroup(fn () => app(EvaluationService::class)->calculate(Child::find($w->childA->id), $p));
    expect(DB::table('evaluations')->where('child_id', $w->childA->id)->where('period', $p)->pluck('group_id')->sort()->values()->all())->toBe([$w->group->id, $b['g']->id]);
    $weights = DB::table('evaluations')->where('child_id', $w->childA->id)->where('group_id', $b['g']->id)->value('weights');
    expect(json_decode($weights, true)['quality'] ?? null)->toEqual(70);
});

test('group deed items: a manager hides a default in HIS group only and adds his own', function () {
    World::quran();
    $w = World::make();
    (new DeedSeeder)->run();
    $b = secondGroup($w);
    $first = DB::table('deed_items')->whereNull('group_id')->orderBy('sort')->first();
    GroupContext::set($b['g']->id);
    $lw = Livewire::actingAs($b['mgr'])->test(Deeds::class);
    $rows = $lw->get('rows');
    $rows[0]['active'] = false;
    $lw->set('rows', $rows)->call('save');
    expect(GroupConfig::deedItems($b['g']->id)->where('id', $first->id)->exists())->toBeFalse()
        ->and(GroupConfig::deedItems($w->group->id)->where('id', $first->id)->exists())->toBeTrue()
        ->and(DB::table('deed_items')->where('id', $first->id)->value('active'))->toEqual(1); // the shared default itself is untouched
});

test('settings are per group: name = group name, a group override never leaks', function () {
    World::quran();
    $w = World::make();
    $b = secondGroup($w);
    GroupContext::set($b['g']->id);
    app(Settings::class)->set('far_review_daily', 5);
    expect(app(Settings::class)->get('dar_name'))->toBe('مسجد التقوى')->and(app(Settings::class)->get('far_review_daily'))->toEqual(5);
    GroupContext::set($w->group->id);
    expect(app(Settings::class)->get('dar_name'))->toBe('دار النور')->and((int) app(Settings::class)->get('far_review_daily', 3))->toBe(3);
});

test('owner «المجموعات»: create a group + manager invite; manager lands in it as admin; suspend hides it', function () {
    World::quran();
    $w = World::make();
    Livewire::actingAs($w->owner)->test(Groups::class)
        ->set('f.type', 'family')->set('f.name', 'أسرة الهدى')->set('f.manager_name', 'أبو عمر')->set('f.manager_mobile', '01066600001')
        ->call('create')->assertSet('showInvite', true);
    $g = Group::where('name', 'أسرة الهدى')->first();
    $m = User::withoutGlobalScopes()->where('mobile', '01066600001')->first();
    expect(GroupContext::groupsFor($m))->toBe([$g->id])->and(GroupContext::run($g->id, fn () => $m->hasRole('admin')))->toBeTrue()
        ->and(GroupContext::run($w->group->id, fn () => $m->fresh()->hasRole('admin')))->toBeFalse();
    Livewire::actingAs($w->owner)->test(Groups::class)->call('toggleStatus', $g->id);
    expect(GroupContext::groupsFor($m->fresh()))->toBe([]);
});

test('REGRESSION: a real session login survives the next request (guard reload through the group scope)', function () {
    World::quran();
    $w = World::make();
    GroupContext::reset();
    $this->post('/login', ['login' => '01099990001', 'password' => 'secret123'])->assertRedirect(route('home'));
    app('auth')->forgetGuards(); // the next request reloads the user from the session (as in production)
    GroupContext::reset();
    $this->get('/admin')->assertOk()->assertSee('دار النور');
    app('auth')->forgetGuards();
    GroupContext::reset();
    $this->get(route('app.map', $w->childA))->assertOk();
});
