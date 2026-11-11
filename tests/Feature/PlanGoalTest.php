<?php

use App\Models\ErrorType;
use App\Models\Goal;
use App\Models\Segment;
use App\Models\SegmentReview;
use App\Services\Memory\RecitationService;
use App\Services\Memory\SegmentationService;
use App\Services\Plan\Calendar;
use App\Services\Plan\GoalService;
use App\Services\Plan\PlanService;
use Illuminate\Support\Carbon;
use Tests\Support\World;

function mem(int $childId, int $surah, int $daysAgo, float $q = 1.0, float $stab = 10, ?int $memAgo = 30): void
{
    Segment::where('child_id', $childId)->where('surah_no', $surah)->update([
        'status' => 'memorised', 'memorised_at' => now()->subDays($memAgo ?? $daysAgo), 'stability_days' => $stab, 'last_quality' => $q, 'last_reviewed_at' => now()->subDays($daysAgo),
    ]);
}

test('daily plan: new after the furthest memorised point (من الناس للبقرة), near = last 7 days, far = weakest with tie → oldest', function () {
    Carbon::setTestNow('2026-11-10 09:00:00');
    World::quran();
    $w = World::make();
    app(SegmentationService::class)->forSurahs($w->childA, range(1, 114));
    mem($w->childA->id, 1, 3);
    mem($w->childA->id, 114, 2, 1.0, 30);
    mem($w->childA->id, 113, 20, 0.6, 3);     // weakest
    mem($w->childA->id, 112, 1, 1.0, 5, 3);   // memorised 3 days ago → near review
    mem($w->childA->id, 111, 9, 0.9, 4);      // second weakest
    $p = app(PlanService::class)->build($w->childA, now(), false);
    expect($p['new']['surah'])->toBe(110)->and($p['new']['from'])->toBe(1)
        ->and(array_column($p['near'], 'surah'))->toBe([112])
        ->and(array_column($p['far'], 'surah'))->toBe([113, 111, 1]);
    Carbon::setTestNow();
});

test('forward direction starts from Al-Fatiha → Al-Baqarah', function () {
    World::quran();
    $w = World::make();
    $w->childA->update(['plan_direction' => 'forward']);
    app(SegmentationService::class)->forSurahs($w->childA, range(1, 114));
    mem($w->childA->id, 1, 1);
    $p = app(PlanService::class)->build($w->childA, now(), false);
    expect($p['new']['surah'])->toBe(2)->and($p['new']['from'])->toBe(1);
});

test('working-day calendar uses halaqa days; family-only = 6/7', function () {
    $w = World::make();
    // halaqa A: Sat, Mon, Wed. 2026-11-07 is a Saturday.
    expect(Calendar::count($w->childA, Carbon::parse('2026-11-07'), Carbon::parse('2026-11-13')))->toBe(3)
        ->and(Calendar::count($w->familyChild, Carbon::parse('2026-11-07'), Carbon::parse('2026-11-13')))->toBe(6);
});

test('goal forecast on a fixed calendar: pace, on_track / at_risk / behind + alert', function () {
    Carbon::setTestNow('2026-11-07 10:00:00');  // Saturday
    World::quran();
    $w = World::make();
    $svc = app(SegmentationService::class);
    $svc->forSurahs($w->familyChild, range(1, 114));
    // family child memorised 18 ayat (Al-Kawthar 3 + Al-Ikhlas 4 + Al-Falaq 5 + An-Nas 6) over the last 4 weeks
    foreach ([[114, 26], [113, 19], [112, 12], [108, 5]] as [$s, $ago]) {
        $seg = Segment::where('child_id', $w->familyChild->id)->where('surah_no', $s)->first();
        $seg->update(['status' => 'memorised', 'memorised_at' => now()->subDays($ago), 'stability_days' => 3, 'last_quality' => 1, 'last_reviewed_at' => now()->subDays($ago)]);
        SegmentReview::create(['segment_id' => $seg->id, 'score_used' => 10, 'stability_after' => 3, 'first_memorised' => true, 'status_before' => 'none', 'reviewed_at' => now()->subDays($ago)]);
    }
    $gs = app(GoalService::class);
    // target: Al-Masad..An-Nas (111–114) → remaining = Al-Masad 5 ayat
    $g = Goal::create(['child_id' => $w->familyChild->id, 'title' => 'آخر ٤ سور', 'target_type' => 'surah_range', 'target' => ['from_surah' => 111, 'to_surah' => 114],
        'start_date' => '2026-10-01', 'due_date' => '2026-11-14', 'created_by' => $w->familyParent->id]);
    $f = $gs->forecast($g);
    // 6/7 working days from Sat 7 → Sat 14 inclusive = 7 days minus Friday = 7
    expect($f['remaining'])->toBe(5)->and($f['days_left'])->toBe(7)->and($f['daily_pace'])->toBe(1);
    // actual pace: 18 ayat over working days since first memorisation (26 days ago = Oct 12) … today
    $wd = Calendar::count($w->familyChild, Carbon::parse('2026-10-12'), Carbon::parse('2026-11-07'));
    expect($f['actual_pace'])->toEqualWithDelta(round(18 / $wd, 3), 0.001)->and($f['status'])->toBe('on_track');

    // a big goal (whole juz 30) due next week → behind, alert to parent
    $g2 = Goal::create(['child_id' => $w->familyChild->id, 'title' => 'جزء عمّ', 'target_type' => 'juz', 'target' => ['juz' => 30],
        'start_date' => '2026-10-01', 'due_date' => '2026-11-14', 'created_by' => $w->familyParent->id]);
    expect($gs->refresh($g2)['status'])->toBe('behind');
    expect($w->familyParent->notifications()->count())->toBe(1);
    // due far away but only slightly late → at_risk
    $rem = $gs->remaining($g2, $w->familyChild)['ayat'];
    $needDays = (int) ceil($rem / $f['actual_pace']);
    $fd = Calendar::addWorkingDays($w->familyChild, now(), $rem / $f['actual_pace']);
    $g2->update(['due_date' => $fd->copy()->subDays(7)->toDateString()]);
    expect($gs->forecast($g2->fresh())['status'])->toBe('at_risk');
    Carbon::setTestNow();
});

test('not enough data → «لسه بدري نتوقع»', function () {
    World::quran();
    $w = World::make();
    $g = Goal::create(['child_id' => $w->childA->id, 'title' => 'x', 'target_type' => 'juz', 'target' => ['juz' => 30], 'start_date' => now(), 'due_date' => now()->addMonth()]);
    $f = app(GoalService::class)->forecast($g);
    expect($f['status'])->toBeNull()->and(GoalService::statusLabel($f['status']))->toBe('لسه بدري نتوقع');
});

test('acceptance: after a tasmee the next day plan changes (new moves on, near review gains the segment)', function () {
    Carbon::setTestNow('2026-11-09 16:00:00');
    World::quran();
    $w = World::make();
    $ps = app(PlanService::class);
    $before = $ps->build($w->childA, now());
    expect($before['new']['surah'])->toBe(1);
    $nis = ErrorType::where('name_ar', 'نسيان')->value('id');
    app(RecitationService::class)->record($w->childA, $w->teacherA, ['kind' => 'new', 'surah' => 1, 'ayah_from' => 1, 'ayah_to' => 7, 'errors' => [['ayah' => 2, 'type_id' => $nis]]]);
    Carbon::setTestNow('2026-11-10 03:00:00');
    $after = $ps->build($w->childA, now());
    expect($after['new']['surah'])->toBe(114)->and(array_column($after['near'], 'surah'))->toBe([1]);
    Carbon::setTestNow();
});
