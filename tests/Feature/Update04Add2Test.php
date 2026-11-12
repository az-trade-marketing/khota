<?php

use App\Models\User;
use App\Services\Individual\IndividualAccount;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Tests\Support\World;

/**
 * UPDATE-04-ADD2 regression gate: every bottom-nav target (الرئيسية · السور · سمّع · المصحف · التقييم) returns 200 for
 * EVERY role on a learner it may see — never a raw 403. A guardian who is not the teacher gets the guardian tasmee screen.
 */
test('every nav target per role → 200 (owner, manager, supervisor, teacher, guardian, family-teacher, adult «أنا», individual)', function () {
    World::quran(true);
    $w = World::make();
    $this->withoutVite();
    GroupContext::reset();
    $selfT = app(IndividualAccount::class)->enableSelf($w->teacherA, ['gender' => 'boy']);
    $ind = app(IndividualAccount::class)->create(['name' => 'متعلم فردي', 'mobile' => '01044400002', 'email' => null,
        'password' => 'learn2026', 'gender' => 'girl', 'birth_date' => now()->subYears(30)->toDateString()]);
    // the parent of child A is a plain guardian (not family teacher) — the case Nasser hit
    DB::table('guardians')->where(['user_id' => $w->parentA->id, 'child_id' => $w->childA->id])->update(['family_teacher' => false]);
    expect((bool) DB::table('guardians')->where(['user_id' => $w->parentA->id, 'child_id' => $w->childA->id])->value('family_teacher'))->toBeFalse();
    $cases = [
        ['owner', $w->owner, $w->childA], ['manager', $w->admin, $w->childA], ['supervisor', $w->supervisor, $w->childA],
        ['teacher', $w->teacherA, $w->childA], ['guardian', $w->parentA, $w->childA], ['family-teacher', $w->familyParent, $w->familyChild],
        ['adult «أنا»', $w->teacherA, $selfT], ['individual', $ind['user'], $ind['child']],
    ];
    $bad = [];
    foreach ($cases as [$label, $u, $c]) {
        foreach (['app.plan', 'app.map', 'app.tasmee', 'app.mushaf', 'app.eval'] as $r) {
            w4_fresh_redirector();
            $st = $this->actingAs($u)->get(route($r, $c))->baseResponse->getStatusCode();
            if ($st !== 200) {
                $bad[] = "$label $r → $st";
            }
        }
    }
    expect($bad)->toBe([]);
    // the guardian sees the record-it screen, not the marking screen
    w4_fresh_redirector();
    $this->actingAs($w->parentA)->get(route('app.tasmee', $w->childA))->assertOk()->assertSee('سمّع بصوتك')->assertDontSee('اسمع وعلّم الأخطاء');
});

test('a guardian with no learner yet → friendly screen («ضيف طفل» / «فعّل ملفي أنا»), not an error', function () {
    World::quran();
    $w = World::make();
    $this->withoutVite();
    GroupContext::set($w->group->id);
    $u = User::create(['name' => 'ولي أمر جديد', 'mobile' => '01055500001', 'password' => 'x12345678', 'must_change_password' => false, 'is_active' => true]);
    $u->assignRole('teacher');
    GroupContext::reset();
    w4_fresh_redirector();
    $this->actingAs($u)->get(route('app.home'))->assertOk()->assertSee('فعّل «ملفي أنا»');
});

test('branded Arabic error pages (404 / 403) — never the raw Laravel screen', function () {
    World::quran();
    $w = World::make();
    $this->withoutVite();
    $this->get('/no-such-page-xyz')->assertNotFound()->assertSee('خُطا')->assertSee('الصفحة دي مش موجودة')->assertSee('الرئيسية')->assertDontSee('NOT FOUND');
    w4_fresh_redirector();
    $this->actingAs($w->parentB)->get(route('app.voice.consent', $w->childA))->assertStatus(405);
    $r = $this->actingAs($w->teacherA)->post(route('app.voice.consent', $w->childA), ['on' => 1]);
    $r->assertForbidden()->assertSee('مش متاحة لحسابك')->assertDontSee('FORBIDDEN');
});
