<?php

use App\Livewire\Parent\AddChild;
use App\Models\Child;
use App\Models\Consent;
use App\Models\ErrorType;
use App\Models\Goal;
use App\Models\Group;
use App\Models\Halaqa;
use App\Models\Segment;
use App\Models\User;
use App\Services\Eval\EvaluationService;
use App\Services\GroupTransfer;
use App\Services\Kid\Garden;
use App\Services\Memory\PriorBalanceService;
use App\Services\Memory\RecitationService;
use App\Services\Memory\SegmentationService;
use App\Services\Memory\Strength;
use App\Services\Plan\GoalService;
use App\Services\Plan\PlanService;
use App\Services\Settings;
use App\Support\GroupContext;
use App\Support\Protection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\World;

/** Onboard N members of a group from a temp secrets file (same format as the installer's). */
function onboardFile(string $group, array $members, string $pw = 'Temp٢٠٢٦ab'): string
{
    $f = tempnam(sys_get_temp_dir(), 'onb');
    $lines = ["GROUP_NAME={$group}", 'GROUP_TYPE=family', "TEMP_PASSWORD={$pw}"];
    foreach ($members as [$n, $m]) {
        $lines[] = "MEMBER={$n}|{$m}";
    }
    file_put_contents($f, implode("\n", $lines)."\n");

    return $f;
}

function memberChild(User $u, string $name = 'طفل'): Child
{
    // UPDATE-02 W2: a member's child lives in the member's group, in the member's own sub-group
    $g = Group::where('name', $u->onboard_group)->firstOrFail();
    $sub = Halaqa::withoutGlobalScopes()->where('group_id', $g->id)->where('teacher_id', $u->id)->value('id');

    return GroupContext::run($g->id, function () use ($u, $name, $g, $sub) {
        $c = Child::create(['name' => $name, 'birth_date' => now()->subYears(8), 'status' => 'active', 'halaqa_id' => $sub]);
        $c->forceFill(['onboard_group' => $g->name, 'protected' => (bool) $g->protected])->save();
        $c->guardians()->attach($u->id, ['relation' => 'father', 'is_primary' => true, 'family_teacher' => true]);
        Consent::create(['user_id' => $u->id, 'child_id' => $c->id, 'policy_version' => (string) app(Settings::class)->get('policy_version'), 'accepted_at' => now()]);

        return $c;
    });
}

test('prior balance «جزء عمّ كله / متين»: q 0.9, stability 30, strength 0.94; no achievement, no badge, plan continues from 77, goal juz 29 untouched', function () {
    Carbon::setTestNow('2026-11-11 10:00:00');
    World::quran(true);
    $w = World::make();
    $c = $w->familyChild;
    $svc = app(PriorBalanceService::class);
    $picks = [];
    foreach ($svc->juzRanges(30) as $s => [$f, $t]) {
        $picks[$s] = ['from' => $f, 'to' => $t, 'level' => 'strong'];
    }
    $goal = Goal::create(['child_id' => $c->id, 'title' => 'جزء تبارك', 'target_type' => 'juz', 'target' => ['juz' => 29], 'start_date' => now(), 'due_date' => now()->addMonths(3), 'status' => 'active', 'created_by' => $w->familyParent->id]);
    $before = app(GoalService::class)->remaining($goal, $c);
    $res = $svc->save($c, $w->familyParent, $picks);

    $segs = Segment::where('child_id', $c->id)->whereBetween('surah_no', [78, 114])->get();
    expect($res['surahs'])->toBe(37)->and($segs->count())->toBe($res['segments'])
        ->and($segs->every(fn ($g) => $g->status === 'memorised' && $g->prior_balance && abs($g->last_quality - 0.9) < 1e-9 && $g->stability_days == 30.0))->toBeTrue()
        ->and(round(Strength::of($segs->first(), now()), 3))->toBe(0.94);
    expect(DB::table('segment_reviews')->count())->toBe(0)
        ->and(app(EvaluationService::class)->pagesMemorised($c, now()->startOfMonth(), now()->endOfMonth()))->toEqual(0.0)
        ->and(app(Garden::class)->awardBadges($c))->toBe([])
        ->and(app(GoalService::class)->remaining($goal, $c))->toBe($before);
    $plan = app(PlanService::class)->build($c, now(), false);
    expect($plan['new']['surah'])->toBe(77)->and($plan['new']['from'])->toBe(1)
        ->and($plan['near'])->toBe([]); // prior balance is never «ربط»
    Carbon::setTestNow();
});

test('partial «لحد آية»: Al-Baqarah up to 25 → a boundary at 26 and only whole segments ≤ 25 memorised; levels map to q/stability', function () {
    World::quran(true);
    $w = World::make();
    $c = $w->familyChild;
    app(PriorBalanceService::class)->save($c, $w->familyParent, [2 => ['from' => 1, 'to' => 25, 'level' => 'weak'], 67 => ['level' => 'review']]);
    $b = Segment::where('child_id', $c->id)->where('surah_no', 2)->orderBy('idx')->get();
    expect($b->where('ayah_from', 26)->count())->toBe(1)
        ->and($b->where('status', 'memorised')->max('ayah_to'))->toBe(25)
        ->and($b->where('status', 'memorised')->every(fn ($g) => $g->stability_days == 3.0 && abs($g->last_quality - 0.6) < 1e-9))->toBeTrue()
        ->and($b->where('ayah_from', '>', 25)->every(fn ($g) => $g->status === 'none'))->toBeTrue();
    $m = Segment::where('child_id', $c->id)->where('surah_no', 67)->get();
    expect($m->every(fn ($g) => $g->stability_days == 7.0 && abs($g->last_quality - 0.75) < 1e-9))->toBeTrue();
    expect(DB::table('activity_log')->where('log_name', 'prior_balance')->count())->toBe(1);
});

test('real history wins: a segment memorised by recitation is never overwritten; removing a pick resets only untouched prior segments', function () {
    World::quran(true);
    $w = World::make();
    $c = $w->familyChild;
    app(SegmentationService::class)->forSurahs($c, [114, 113]);
    Segment::where('child_id', $c->id)->where('surah_no', 114)->update(['status' => 'memorised', 'stability_days' => 12, 'last_quality' => 1, 'memorised_at' => now(), 'last_reviewed_at' => now()]);
    $svc = app(PriorBalanceService::class);
    $svc->save($c, $w->familyParent, [114 => ['level' => 'weak'], 113 => ['level' => 'strong']]);
    $s114 = Segment::where('child_id', $c->id)->where('surah_no', 114)->first();
    expect($s114->prior_balance)->toBeFalse()->and($s114->stability_days)->toBe(12.0);
    $svc->save($c, $w->familyParent, [114 => ['level' => 'weak']]);
    expect(Segment::where('child_id', $c->id)->where('surah_no', 113)->first()->status)->toBe('none');
});

test('prior balance needs teach rights: a non-teaching guardian / other parent gets 403', function () {
    World::quran();
    $w = World::make();
    $this->actingAs($w->parentB)->get(route('app.prior', $w->childB))->assertForbidden();
    $this->actingAs($w->parentB)->get(route('app.prior', $w->familyChild))->assertForbidden();
    $this->actingAs($w->familyParent)->get(route('app.prior', $w->familyChild))->assertOk()->assertSee('حافظ إيه قبل كده؟');
});

test('onboard command: idempotent, forced change, 14-day expiry, Arabic-digit typing, password never touched once changed', function () {
    World::quran();
    World::make();
    $f = onboardFile('عائلة تجربة', [['أ', '01055500001'], ['ب', '01055500002']]);
    Artisan::call('khota:onboard-group', ['--file' => $f]);
    expect(Artisan::output())->toContain('created 2')->not->toContain('0105550');
    $a = User::withoutGlobalScopes()->where('mobile', '01055500001')->first();
    $g = Group::where('name', 'عائلة تجربة')->first();
    expect($g->protected)->toBeTrue()->and($g->type)->toBe('family')
        ->and(GroupContext::run($g->id, fn () => $a->fresh()->hasRole('parent')))->toBeTrue()
        ->and(Halaqa::withoutGlobalScopes()->where('group_id', $g->id)->where('teacher_id', $a->id)->value('name'))->toBe('مجموعة أ');
    expect($a->must_change_password)->toBeTrue()->and($a->protected)->toBeTrue()
        ->and($a->temp_password_expires_at->diffInDays(now(), true))->toBeGreaterThan(13.9);
    // Arabic-digit + Western typing of the temp password both work, then forced change
    $this->post('/login', ['login' => '01055500001', 'password' => 'Temp2026ab'])->assertRedirect(route('home'));
    $this->get('/parent')->assertRedirect(route('password.change'));
    $this->post(route('password.change.save'), ['current_password' => 'Temp٢٠٢٦ab', 'password' => 'mynew1234', 'password_confirmation' => 'mynew1234'])->assertRedirect(route('home'));
    auth()->logout();
    // re-run: a's password untouched, b re-issued
    Artisan::call('khota:onboard-group', ['--file' => $f]);
    expect(Artisan::output())->toContain('created 0')->toContain('already active 1');
    expect(Hash::check('mynew1234', $a->fresh()->password))->toBeTrue();
    // expiry
    User::withoutGlobalScopes()->where('mobile', '01055500002')->update(['temp_password_expires_at' => now()->subMinute()]);
    $this->post('/login', ['login' => '01055500002', 'password' => 'Temp2026ab'])->assertSessionHasErrors('login');
    $this->assertGuest();
    unlink($f);
});

test('onboard command refuses to take over an existing non-group account', function () {
    World::quran();
    World::make();
    $f = onboardFile('عائلة تجربة', [['x', '01099910000']]); // = demo ParentA
    expect(fn () => Artisan::call('khota:onboard-group', ['--file' => $f]))->toThrow(RuntimeException::class);
    expect(User::where('mobile', '01099910000')->first()->onboard_group)->toBeNull();
    unlink($f);
});

test('isolation: members see only their own children; demo admin/parents never see the group; owner sees all', function () {
    World::quran();
    $w = World::make();
    $f = onboardFile('عائلة تجربة', [['أ', '01055500001'], ['ب', '01055500002']]);
    Artisan::call('khota:onboard-group', ['--file' => $f]);
    User::withoutGlobalScopes()->where('onboard_group', 'عائلة تجربة')->update(['must_change_password' => false]);
    [$a, $b] = [User::withoutGlobalScopes()->where('mobile', '01055500001')->first(), User::withoutGlobalScopes()->where('mobile', '01055500002')->first()];
    $ca = memberChild($a, 'ابن أ');
    $cb = memberChild($b, 'ابن ب');

    $this->actingAs($a)->get(route('app.map', $ca))->assertOk();
    $this->actingAs($a)->get(route('app.map', $cb))->assertForbidden();
    $this->actingAs($a)->get(route('app.map', $w->childA))->assertNotFound(); // demo Dar child: invisible
    $this->actingAs($a)->get('/parent')->assertSee('ابن أ')->assertDontSee('ابن ب')->assertDontSee('يوسف');

    $this->actingAs($w->admin)->get(route('app.map', $ca))->assertNotFound();
    $this->actingAs($w->admin)->get(route('admin.children'))->assertOk()->assertDontSee('ابن أ');
    $this->actingAs($w->admin)->get(route('admin.parents'))->assertOk()->assertDontSee('01055500001');
    $this->actingAs($w->supervisor)->get(route('app.map', $cb))->assertNotFound();

    // the owner enters any group (switcher) and sees that group only
    $g = Group::where('name', 'عائلة تجربة')->first();
    $this->actingAs($w->owner)->withSession(['group_id' => $g->id])->get(route('app.map', $ca))->assertOk();
    $this->actingAs($w->owner)->withSession(['group_id' => $g->id])->get(route('admin.children'))->assertOk()->assertSee('ابن أ')->assertSee('ابن ب')->assertDontSee('يوسف');
    $this->actingAs($w->owner)->withSession(['group_id' => $w->group->id])->get(route('admin.children'))->assertOk()->assertSee('يوسف')->assertDontSee('ابن أ');
    unlink($f);
});

test('«+ أضف طفل»: member adds a child (age → approx birth, guardian+family teacher, consent, PIN once); demo parents cannot', function () {
    World::quran();
    $w = World::make();
    $f = onboardFile('عائلة تجربة', [['أ', '01055500001']]);
    Artisan::call('khota:onboard-group', ['--file' => $f]);
    $a = User::withoutGlobalScopes()->where('mobile', '01055500001')->first();
    $a->forceFill(['must_change_password' => false])->save();
    $this->actingAs($a)->get('/parent')->assertSee('+ أضف طفل');

    $lw = Livewire::actingAs($a)->test(AddChild::class)
        ->set('name', 'سلمى')->set('age', '٧')->set('gender', 'girl')->set('agree', true)->call('save')
        ->assertSet('step', 'pin')->assertSee('ابعت للطفل على واتساب');
    $c = Child::withoutGlobalScopes()->where('name', 'سلمى')->first();
    expect($c->onboard_group)->toBe('عائلة تجربة')->and($c->protected)->toBeTrue()->and($c->ageAt())->toBe(7)
        ->and(DB::table('guardians')->where(['user_id' => $a->id, 'child_id' => $c->id, 'family_teacher' => true])->exists())->toBeTrue()
        ->and(Hash::check($lw->get('pin'), $c->child_pin_hash))->toBeTrue()
        ->and($a->can('teach', $c))->toBeTrue();
    Livewire::actingAs($a)->test(AddChild::class)->set('name', 'x')->set('age', '5')->call('save')->assertHasErrors('agree');

    $this->actingAs($w->parentA)->get(route('parent.children.new'))->assertForbidden();
    unlink($f);
});

test('PROTECTED: running every seeder (incl. the staging demo history) leaves a protected group byte-identical', function () {
    World::quran(true);
    World::make();
    $f = onboardFile('عائلة محمية', [['أ', '01055500001']]);
    Artisan::call('khota:onboard-group', ['--file' => $f]);
    $a = User::withoutGlobalScopes()->where('mobile', '01055500001')->first();
    $c = memberChild($a, 'يوسف أحمد'); // same name as a demo child on purpose
    GroupContext::run(Group::where('name', 'عائلة محمية')->value('id'), fn () => app(PriorBalanceService::class)->save($c, $a, [114 => ['level' => 'strong']]));
    $snap = fn () => md5(json_encode([
        DB::table('users')->where('protected', true)->orderBy('id')->get()->map(fn ($r) => collect($r)->except(['updated_at'])->all()),
        DB::table('children')->where('protected', true)->orderBy('id')->get(),
        DB::table('segments')->whereIn('child_id', DB::table('children')->where('protected', true)->select('id'))->orderBy('id')->get(),
        DB::table('guardians')->where('user_id', $a->id)->get(), DB::table('recitations')->where('child_id', $c->id)->count(),
        DB::table('goals')->where('child_id', $c->id)->count(), DB::table('deed_logs')->where('child_id', $c->id)->count(),
    ]));
    $before = $snap();
    foreach (glob(database_path('seeders/*Seeder.php')) as $file) {
        $cls = 'Database\\Seeders\\'.basename($file, '.php');
        if ((new ReflectionClass($cls))->isAbstract()) {
            continue;
        }
        Artisan::call('db:seed', ['--class' => $cls, '--force' => true]);
    }
    expect($snap())->toBe($before);
    // and a direct write to a protected row while guarded throws
    expect(fn () => Protection::guard(fn () => Child::withoutGlobalScopes()->find($c->id)->update(['name' => 'x'])))->toThrow(RuntimeException::class);
    unlink($f);
})->group('slow');

test('export → delete → import round-trip keeps every record (ids remapped, dry-run writes nothing)', function () {
    World::quran(true);
    $w = World::make();
    $f = onboardFile('عائلة نقل', [['أ', '01055500001']]);
    Artisan::call('khota:onboard-group', ['--file' => $f]);
    $a = User::withoutGlobalScopes()->where('mobile', '01055500001')->first();
    $c = memberChild($a, 'مريم');
    $c->forceFill(['protected' => false])->save();
    $a->forceFill(['protected' => false])->save();
    Group::where('name', 'عائلة نقل')->update(['protected' => false]);
    app(PriorBalanceService::class)->save($c, $a, [114 => ['level' => 'strong'], 113 => ['level' => 'weak']]);
    $seg = Segment::where('child_id', $c->id)->where('surah_no', 112)->first() ?? app(SegmentationService::class)->segments($c, 112)->first();
    app(RecitationService::class)->record($c, $a, ['kind' => 'new', 'surah' => 112, 'ayah_from' => 1, 'ayah_to' => 4,
        'errors' => [['ayah' => 2, 'type_id' => ErrorType::first()->id]], 'offline_uuid' => (string) Str::uuid()]);
    $shape = fn () => [
        DB::table('segments')->whereIn('child_id', Child::withoutGlobalScopes()->where('onboard_group', 'عائلة نقل')->pluck('id'))->whereNull('deleted_at')->orderBy('surah_no')->orderBy('idx')
            ->get(['surah_no', 'idx', 'status', 'prior_balance', 'stability_days', 'last_quality'])->map(fn ($r) => (array) $r)->all(),
        DB::table('recitations')->join('children', 'children.id', '=', 'recitations.child_id')->where('children.onboard_group', 'عائلة نقل')->get(['recitations.auto_score', 'recitations.final_score', 'recitations.surah_no'])->map(fn ($r) => (array) $r)->all(),
        DB::table('prior_balance_entries')->count(), DB::table('recitation_errors')->count(), DB::table('segment_reviews')->count(),
    ];
    $before = $shape();
    $arc = sys_get_temp_dir().'/grp-'.uniqid().'.tar.gz';
    Artisan::call('khota:export-group', ['group' => 'عائلة نقل', '--out' => $arc]);
    expect(is_file($arc))->toBeTrue();
    // same instance: the group's users still exist → refused
    expect(fn () => app(GroupTransfer::class)->import($arc, true))->toThrow(RuntimeException::class);
    Artisan::call('khota:onboard-group', ['--purge' => 'عائلة نقل']);
    expect(User::withoutGlobalScopes()->where('onboard_group', 'عائلة نقل')->count())->toBe(0);
    Artisan::call('khota:import-group', ['file' => $arc]);
    expect(Artisan::output())->toContain('DRY-RUN')->and(User::withoutGlobalScopes()->where('onboard_group', 'عائلة نقل')->count())->toBe(0);
    Artisan::call('khota:import-group', ['file' => $arc, '--commit' => true]);
    expect(Artisan::output())->toContain('IMPORTED')->and($shape())->toBe($before);
    $a2 = User::withoutGlobalScopes()->where('mobile', '01055500001')->first();
    $g2 = Group::where('name', 'عائلة نقل')->first();
    expect($a2->id)->not->toBe($a->id)->and(GroupContext::run($g2->id, fn () => $a2->hasRole('parent')))->toBeTrue()
        ->and(DB::table('child_group')->where('group_id', $g2->id)->count())->toBe(1)
        ->and(DB::table('guardians')->where('user_id', $a2->id)->count())->toBe(1);
    unlink($arc);
    unlink($f);
});
