<?php

use App\Models\ErrorType;
use App\Models\Recitation;
use App\Models\Segment;
use App\Models\SegmentReview;
use App\Services\Memory\RecitationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Tests\Support\World;

function et(string $name): int
{
    return ErrorType::where('name_ar', $name)->value('id');
}

test('per-segment scoring rule: 3 segments, 2 errors in seg 2 (1 + 0.5) → 8.5; seg1 10, seg2 8.5, seg3 10', function () {
    $segs = [
        ['id' => 1, 'ayah_from' => 1, 'word_from' => 1, 'ayah_to' => 10, 'word_to' => 9],
        ['id' => 2, 'ayah_from' => 11, 'word_from' => 1, 'ayah_to' => 20, 'word_to' => 9],
        ['id' => 3, 'ayah_from' => 21, 'word_from' => 1, 'ayah_to' => 30, 'word_to' => 9],
    ];
    $r = RecitationService::score($segs, [['ayah' => 12, 'word' => null, 'cost' => 1.0], ['ayah' => 15, 'word' => 3, 'cost' => 0.5]]);
    expect($r['auto'])->toBe(8.5)->and($r['segments'])->toBe([1 => 10.0, 2 => 8.5, 3 => 10.0]);
    // adjusted by +1 → every segment shifted and clamped
    expect(RecitationService::shift($r['segments'], 1.0))->toBe([1 => 10.0, 2 => 9.5, 3 => 10.0]);
});

test('split ayah: errors go to the part containing the word', function () {
    $segs = [['id' => 7, 'ayah_from' => 282, 'word_from' => 1, 'ayah_to' => 282, 'word_to' => 31], ['id' => 8, 'ayah_from' => 282, 'word_from' => 32, 'ayah_to' => 282, 'word_to' => 64]];
    expect(RecitationService::segmentFor($segs, 282, 40))->toBe(8)->and(RecitationService::segmentFor($segs, 282, 5))->toBe(7);
});

test('acceptance: Al-Falaq with 2 errors → 8.5, segment memorised (stability 3), review row written; idempotent offline uuid', function () {
    World::quran();
    $w = World::make();
    $svc = app(RecitationService::class);
    $uuid = RecitationService::newUuid();
    $data = ['kind' => 'new', 'surah' => 113, 'ayah_from' => 1, 'ayah_to' => 5, 'offline_uuid' => $uuid,
        'errors' => [['ayah' => 2, 'type_id' => et('نسيان')], ['ayah' => 4, 'type_id' => et('تردد')]]];
    $r = $svc->record($w->childA, $w->teacherA, $data);
    expect($r->auto_score)->toBe(8.5)->and($r->final_score)->toBe(8.5)->and($r->grade)->toBe('جيد جدًا');
    $seg = Segment::where('child_id', $w->childA->id)->where('surah_no', 113)->first();
    expect($seg->status)->toBe('memorised')->and($seg->stability_days)->toBe(3.0)->and($seg->last_quality)->toEqualWithDelta(0.85, 1e-9)
        ->and(SegmentReview::where('segment_id', $seg->id)->count())->toBe(1);
    $again = $svc->record($w->childA, $w->teacherA, $data);
    expect($again->id)->toBe($r->id)->and(Recitation::count())->toBe(1);
});

test('adjustment rules: 7→8.5 OK, 9.5 rejected for teacher but allowed for admin; parent on teacher recitation → 403', function () {
    World::quran();
    $w = World::make();
    $svc = app(RecitationService::class);
    $r = $svc->record($w->childA, $w->teacherA, ['kind' => 'test', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6,
        'errors' => [['ayah' => 1, 'type_id' => et('نسيان')], ['ayah' => 2, 'type_id' => et('نسيان')], ['ayah' => 3, 'type_id' => et('لحن جلي')]]]);
    expect($r->auto_score)->toBe(7.0);
    expect($svc->adjust($r, 8.5, $w->teacherA, 'تجويد ممتاز')->final_score)->toBe(8.5);
    expect(fn () => $svc->adjust($r->fresh(), 9.5, $w->teacherA))->toThrow(ValidationException::class);
    expect($svc->adjust($r->fresh(), 9.5, $w->admin)->final_score)->toBe(9.5);
    expect(fn () => $svc->adjust($r->fresh(), 7.5, $w->parentA))->toThrow(AuthorizationException::class);
    expect($r->fresh()->isAdjusted())->toBeTrue();
});

test('REPLAY: adjusting 5.5 → 6.5 on the latest review changes stability from ×0.5 to ×1.3 of stability_before', function () {
    World::quran();
    $w = World::make();
    $svc = app(RecitationService::class);
    $base = ['kind' => 'far_review', 'surah' => 112, 'ayah_from' => 1, 'ayah_to' => 4];
    $svc->record($w->childA, $w->teacherA, $base + ['errors' => [], 'recorded_at' => now()->subDays(10)]);           // first → 3
    $svc->record($w->childA, $w->teacherA, $base + ['errors' => [], 'recorded_at' => now()->subDays(5)]);            // 10 → ×2.5 = 7.5
    $nis = et('نسيان');
    $r = $svc->record($w->childA, $w->teacherA, $base + ['errors' => array_fill(0, 4, ['ayah' => 1, 'type_id' => $nis]) + [4 => ['ayah' => 2, 'type_id' => et('تردد')]]]); // 5.5
    expect($r->auto_score)->toBe(5.5);
    $seg = Segment::where('child_id', $w->childA->id)->where('surah_no', 112)->first();
    expect($seg->stability_days)->toEqualWithDelta(7.5 * 0.5, 1e-6);
    $svc->adjust($r, 6.5, $w->teacherA, 'أداء أحسن من الأخطاء المسجلة');
    expect($seg->fresh()->stability_days)->toEqualWithDelta(7.5 * 1.3, 1e-6)->and($seg->fresh()->last_quality)->toEqualWithDelta(0.65, 1e-9);
});

test('replay re-applies later reviews in order when an older recitation is adjusted', function () {
    World::quran();
    $w = World::make();
    $svc = app(RecitationService::class);
    $base = ['kind' => 'far_review', 'surah' => 112, 'ayah_from' => 1, 'ayah_to' => 4];
    $svc->record($w->childA, $w->teacherA, $base + ['errors' => [], 'recorded_at' => now()->subDays(20)]);  // 3
    $nis = et('نسيان');
    $mid = $svc->record($w->childA, $w->teacherA, $base + ['errors' => array_fill(0, 4, ['ayah' => 1, 'type_id' => $nis]), 'recorded_at' => now()->subDays(10)]); // 6 → ×1.3 = 3.9
    $svc->record($w->childA, $w->teacherA, $base + ['errors' => [], 'recorded_at' => now()->subDays(2)]);  // 10 → ×2.5 = 9.75
    $seg = Segment::where('child_id', $w->childA->id)->where('surah_no', 112)->first();
    expect($seg->stability_days)->toEqualWithDelta(3 * 1.3 * 2.5, 1e-6);
    $svc->adjust($mid, 8, $w->teacherA);                       // mid → ×2.2 = 6.6, then ×2.5 = 16.5
    expect($seg->fresh()->stability_days)->toEqualWithDelta(3 * 2.2 * 2.5, 1e-6);
});

test('late offline review is inserted in time order (replay)', function () {
    World::quran();
    $w = World::make();
    $svc = app(RecitationService::class);
    $base = ['kind' => 'far_review', 'surah' => 112, 'ayah_from' => 1, 'ayah_to' => 4, 'errors' => []];
    $svc->record($w->childA, $w->teacherA, $base + ['recorded_at' => now()->subDays(10)]);  // 3
    $svc->record($w->childA, $w->teacherA, $base + ['recorded_at' => now()->subDays(1)]);   // ×2.5 = 7.5
    $svc->record($w->childA, $w->teacherA, $base + ['recorded_at' => now()->subDays(5)]);   // late: between → 3×2.5×2.5
    $seg = Segment::where('child_id', $w->childA->id)->where('surah_no', 112)->first();
    expect($seg->stability_days)->toEqualWithDelta(18.75, 1e-6)->and($seg->last_reviewed_at->isSameDay(now()->subDays(1)))->toBeTrue();
});

test('a failed first recitation leaves the segment learning (never متين)', function () {
    World::quran();
    $w = World::make();
    $nis = et('نسيان');
    app(RecitationService::class)->record($w->childA, $w->teacherA, ['kind' => 'new', 'surah' => 112, 'ayah_from' => 1, 'ayah_to' => 4, 'errors' => array_fill(0, 5, ['ayah' => 1, 'type_id' => $nis])]);
    $seg = Segment::where('child_id', $w->childA->id)->where('surah_no', 112)->first();
    expect($seg->status)->toBe('learning')->and($seg->category())->not->toBe('strong');
});
