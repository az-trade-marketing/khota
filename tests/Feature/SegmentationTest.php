<?php

use Illuminate\Support\Facades\DB;
use App\Models\Segment;
use App\Services\Memory\SegmentationService;
use App\Services\Memory\Strength;
use App\Services\Quran\QuranRepo;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;
use Tests\Support\World;

function memorise(Segment $s, float $q, float $stability, int $daysAgo): void
{
    $s->update(['status' => 'memorised', 'memorised_at' => now()->subDays(30), 'stability_days' => $stability, 'last_quality' => $q, 'last_reviewed_at' => now()->subDays($daysAgo)]);
}

test('Al-Mulk default → 3 segments, size 15 merge inherits the WEAKEST, old rows soft-deleted', function () {
    World::quran();
    $w = World::make();
    $svc = app(SegmentationService::class);
    $segs = $svc->segments($w->childA, 67);
    expect($segs)->toHaveCount(3);
    memorise($segs[0], 1.0, 30, 1);   // strong
    memorise($segs[1], 0.6, 3, 6);    // weak
    memorise($segs[2], 0.9, 10, 2);
    $weak = Strength::of($segs[1]->fresh(), now());

    $svc->setPlan($w->childA, 67, 'size', 15, [], $w->teacherA);
    $new = $svc->segments($w->childA, 67);
    expect($new)->toHaveCount(2);
    // segment 1 (ayat 1–15) overlaps old 1 (1–10) + old 2 (11–20) → inherits old 2
    expect(Strength::of($new[0], now()))->toEqualWithDelta($weak, 1e-6)
        ->and(Strength::of($new[0], now()))->toBeLessThanOrEqual(Strength::of($segs[0]->fresh(), now()));
    expect(Segment::onlyTrashed()->where('child_id', $w->childA->id)->count())->toBe(3);
});

test('a new segment overlapping any unmemorised old segment is not memorised (never inflate)', function () {
    World::quran();
    $w = World::make();
    $svc = app(SegmentationService::class);
    $segs = $svc->segments($w->childA, 67);
    memorise($segs[0], 1.0, 30, 1);
    $svc->setPlan($w->childA, 67, 'size', 15, [], $w->teacherA);
    expect($svc->segments($w->childA, 67)->pluck('status')->all())->toBe(['none', 'none']);
});

test('acceptance: parent (family mode) sets Yusuf\'s Al-Mulk to size 5 → 6 segments, weakest inherited, audit says parent', function () {
    World::quran();
    $w = World::make();
    $svc = app(SegmentationService::class);
    $segs = $svc->segments($w->childA, 67);
    foreach ($segs as $i => $s) {
        memorise($s, [1.0, 0.7, 0.8][$i], [20, 4, 8][$i], [1, 5, 2][$i]);
    }
    $before = $segs->map(fn ($s) => Strength::of($s->fresh(), now()))->all();
    // UPDATE-05 W2: «ولي الأمر هو المحفظ» on → guardian AND teacher both have rights (owner = teacher no longer blocks him);
    // a plain guardian while a teacher exists is still blocked
    DB::table('guardians')->where(['user_id' => $w->parentA->id, 'child_id' => $w->childA->id])->update(['family_teacher' => false]);
    expect(fn () => $svc->setPlan($w->childA, 67, 'size', 5, [], $w->parentA))->toThrow(AuthorizationException::class);
    DB::table('guardians')->where(['user_id' => $w->parentA->id, 'child_id' => $w->childA->id])->update(['family_teacher' => true]);
    $svc->setOwner($w->childA, 'parent', $w->teacherA);   // «مين بيحدد» → ولي الأمر
    $svc->setPlan($w->childA, 67, 'size', 5, [], $w->parentA);
    $new = $svc->segments($w->childA, 67);
    expect($new)->toHaveCount(6);
    foreach ($new as $i => $s) {
        expect(Strength::of($s, now()))->toEqualWithDelta($before[intdiv($i, 2)], 1e-6);
    }
    $a = Activity::where('log_name', 'segmentation')->latest('id')->first();
    expect($a->properties['role'])->toBe('parent')->and($a->properties['new']['size'])->toBe(5)->and($a->causer_id)->toBe($w->parentA->id);
});

test('parent without family mode / other teacher cannot change segmentation', function () {
    World::quran();
    $w = World::make();
    $svc = app(SegmentationService::class);
    expect(fn () => $svc->setPlan($w->childB, 67, 'size', 5, [], $w->parentB))->toThrow(AuthorizationException::class);
    expect(fn () => $svc->setPlan($w->childA, 67, 'size', 5, [], $w->teacherB))->toThrow(AuthorizationException::class);
});

test('ayah split: 2:282 in 4 parts → Al-Baqarah 34 segments, part segments are their own', function () {
    World::quran();
    $w = World::make();
    $svc = app(SegmentationService::class);
    expect($svc->segments($w->childA, 2))->toHaveCount(29);
    $svc->setSplit($w->childA, 2, 282, [31, 64, 97], $w->teacherA);
    $segs = $svc->segments($w->childA, 2);
    expect($segs)->toHaveCount(34);
    $parts = $segs->where('ayah_from', 282)->values();
    expect($parts)->toHaveCount(4)->and($parts[1]->word_from)->toBe(32)->and($parts[1]->word_to)->toBe(64)
        ->and($parts[3]->word_to)->toBe(app(QuranRepo::class)->wordCount(2, 282));
    // removing the split restores 29
    $svc->setSplit($w->childA, 2, 282, [], $w->teacherA);
    expect($svc->segments($w->childA, 2))->toHaveCount(29);
});
