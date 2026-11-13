<?php

use App\Livewire\App\PlanSetup;
use App\Models\Goal;
use App\Models\Segment;
use App\Services\Memory\SegmentationService;
use App\Services\Plan\PlanService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\World;

/** UPDATE-04 W6: goals editable in place + per-learner «أعد التقسيم» (only the not-memorised part). */
test('runStarts: N ayat / page / half page / lines (pure)', function () {
    $wc = array_fill(1, 30, 10);
    $pages = array_combine(range(1, 30), array_merge(array_fill(0, 13, 562), array_fill(0, 17, 563)));
    expect(SegmentationService::runStarts(11, 30, 'ayat', 5, $wc, $pages))->toBe([11, 16, 21, 26])
        ->and(SegmentationService::runStarts(1, 30, 'page', 1, $wc, $pages))->toBe([1, 14])
        ->and(SegmentationService::runStarts(1, 30, 'half_page', 1, $wc, $pages))->toBe([1, 8, 14, 23])
        ->and(SegmentationService::runStarts(1, 10, 'lines', 2, $wc, $pages))->toBe([1, 3, 5, 7, 9]); // 2 lines ≈ 17 words → every 2 ayat of 10 words
});

/** a memorised segment's full state (the checksum we compare) */
function w6sum($rows): string
{
    return md5(json_encode($rows->map(fn ($s) => [$s->id, $s->ayah_from, $s->word_from, $s->ayah_to, $s->word_to, $s->status,
        (string) $s->memorised_at, (float) $s->stability_days, (float) $s->last_quality, (string) $s->last_reviewed_at])->values()));
}

test('re-split mid-surah keeps memorised segments + strength IDENTICAL (checksum, same rows, reviews intact); plan «new» follows the new split', function () {
    World::quran(true);
    $w = World::make();
    $svc = app(SegmentationService::class);
    $c = $w->childA;
    $svc->setPlan($c, 67, 'size', 10, [], $w->teacherA); // 1–10 · 11–20 · 21–30
    $segs = $svc->segments($c, 67);
    $first = $segs->first();
    $first->forceFill(['status' => 'memorised', 'memorised_at' => now()->subDays(20), 'stability_days' => 7.5, 'last_quality' => 0.9, 'last_reviewed_at' => now()->subDays(2)])->save();
    DB::table('segment_reviews')->insert(['segment_id' => $first->id, 'recitation_id' => null, 'score_used' => 9, 'stability_before' => 3, 'stability_after' => 7.5, 'reviewed_at' => now()->subDays(2), 'created_at' => now(), 'updated_at' => now()]);
    $before = w6sum(Segment::where('child_id', $c->id)->where('surah_no', 67)->where('status', '!=', 'none')->orderBy('idx')->get());
    $starts = $svc->resplitRemaining($c, 67, 'ayat', 5, $w->teacherA);
    expect($starts)->toBe([1, 11, 16, 21, 26]);
    $after = Segment::where('child_id', $c->id)->where('surah_no', 67)->orderBy('idx')->get();
    expect($after->map(fn ($s) => [$s->ayah_from, $s->ayah_to])->all())->toBe([[1, 10], [11, 15], [16, 20], [21, 25], [26, 30]])
        ->and(w6sum($after->where('status', '!=', 'none')))->toBe($before)
        ->and(DB::table('segment_reviews')->where('segment_id', $first->id)->count())->toBe(1);
    // the next day's «new» = the learner's own next portion (11–15)
    $plan = app(PlanService::class)->today($c->fresh());
    if ($plan['new'] && $plan['new']['surah'] === 67) {
        expect([$plan['new']['from'], $plan['new']['to']])->toBe([11, 15]);
    }
    // a memorised segment is never cut: memorise 11–15 too, then «page» → 1–10 and 11–15 stay, the rest by page
    Segment::where('child_id', $c->id)->where('surah_no', 67)->where('ayah_from', 11)->update(['status' => 'memorised', 'memorised_at' => now(), 'stability_days' => 3, 'last_quality' => 1, 'last_reviewed_at' => now()]);
    $svc->resplitRemaining($c, 67, 'page', 1, $w->teacherA);
    $segs2 = Segment::where('child_id', $c->id)->where('surah_no', 67)->orderBy('idx')->get();
    expect($segs2->take(2)->map(fn ($s) => [$s->ayah_from, $s->ayah_to])->all())->toBe([[1, 10], [11, 15]])
        ->and($segs2->firstWhere('ayah_from', 1)->id)->toBe($first->id);
    expect(DB::table('activity_log')->where('log_name', 'segmentation')->where('description', 'like', 're-split%')->count())->toBe(2);
});

test('two children on Al-Mulk have DIFFERENT splits (per learner)', function () {
    World::quran(true);
    $w = World::make();
    $svc = app(SegmentationService::class);
    $svc->resplitRemaining($w->childA, 67, 'ayat', 5, $w->teacherA);
    $svc->resplitRemaining($w->familyChild, 67, 'page', 1, $w->familyParent);
    $a = $svc->segments($w->childA->fresh(), 67)->count();
    $b = $svc->segments($w->familyChild->fresh(), 67)->count();
    expect($a)->toBe(6)->and($b)->toBe(DB::table('ayat')->where('surah_no', 67)->distinct()->count('page'))->and($a)->not->toBe($b); // 30÷5 vs one per Madani page (562–564)
    // someone else cannot re-split a child that is not his
    expect(fn () => $svc->resplitRemaining($w->childA, 67, 'ayat', 3, $w->parentB))->toThrow(Illuminate\Auth\Access\AuthorizationException::class);
});

test('«عدّل الهدف» on «خطة الحفظ»: date / days / fixed daily amount / pause / resume / delete — same row, audited, plan recomputed', function () {
    World::quran(true);
    $w = World::make();
    Livewire::actingAs($w->parentA)->test(PlanSetup::class, ['child' => $w->childA])->set('what', 'juz30')->set('pace', 5)->call('save');
    $g = Goal::where('child_id', $w->childA->id)->where('status', 'active')->first();
    $due = now()->addMonths(5)->toDateString();
    Livewire::actingAs($w->teacherA)->test(PlanSetup::class, ['child' => $w->childA])->assertSet('editId', $g->id)
        ->set('pace', 0)->set('due', $due)->set('days', [6, 0, 1, 2, 3, 4])->call('save')->assertHasNoErrors();
    $g->refresh();
    expect($g->due_date->toDateString())->toBe($due)->and($g->daily_ayat)->toBeNull()
        ->and(\App\Models\Child::find($w->childA->id)->prefs['plan_days'])->toBe([6, 0, 1, 2, 3, 4]);
    Livewire::actingAs($w->teacherA)->test(PlanSetup::class, ['child' => $w->childA])->set('pace', 10)->call('save');
    expect($g->fresh()->daily_ayat)->toBe(10)->and(app(PlanService::class)->dailyNewAyat(\App\Models\Child::find($w->childA->id), now()))->toBe(10);
    $log = DB::table('activity_log')->where('log_name', 'goals')->where('description', 'goal edited')->latest('id')->first();
    expect(json_decode($log->properties, true)['new']['daily_ayat'])->toBe(10);
    // a past date is refused
    Livewire::actingAs($w->teacherA)->test(PlanSetup::class, ['child' => $w->childA])->set('pace', 0)->set('due', now()->subDay()->toDateString())->call('save')->assertHasErrors('due');
    // pause → resume
    Livewire::actingAs($w->teacherA)->test(PlanSetup::class, ['child' => $w->childA])->call('pause');
    expect($g->fresh()->status)->toBe('paused')->and($g->fresh()->paused_at)->not->toBeNull();
    Livewire::actingAs($w->teacherA)->test(PlanSetup::class, ['child' => $w->childA])->assertSet('editId', $g->id)->call('pause');
    expect($g->fresh()->status)->toBe('active');
    // delete asks first, keeps the row as history
    Livewire::actingAs($w->parentA)->test(PlanSetup::class, ['child' => $w->childA])->call('deleteGoal')->assertSet('confirmDelete', true)->call('deleteGoal');
    expect($g->fresh()->status)->toBe('deleted')->and(Goal::find($g->id))->not->toBeNull();
    // a stranger cannot edit
    Livewire::actingAs($w->parentB)->test(PlanSetup::class, ['child' => $w->childA])->assertForbidden();
});
