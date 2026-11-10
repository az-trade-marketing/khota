<?php

use App\Services\Memory\SegmentBuilder;

function lens(array $segs): array
{
    return array_map(fn ($s) => $s['ayah_to'] - $s['ayah_from'] + 1, $segs);
}

test('Al-Fatiha 7 ayat → 1 segment', function () {
    expect(SegmentBuilder::build(7, [], 'size', 10))->toHaveCount(1);
});

test('Al-Mulk 30 → 3 × 10', function () {
    expect(lens(SegmentBuilder::build(30, [], 'size', 10)))->toBe([10, 10, 10]);
});

test('Al-Baqarah 286 → 29 segments: 25 of 10 then 4 of 9', function () {
    $l = lens(SegmentBuilder::build(286, [], 'size', 10));
    expect($l)->toHaveCount(29)->and(array_slice($l, 0, 25))->toBe(array_fill(0, 25, 10))->and(array_slice($l, 25))->toBe([9, 9, 9, 9])->and(array_sum($l))->toBe(286);
});

test('Al-Baqarah with 2:282 split into 4 parts → 34 segments', function () {
    $wc = array_fill(1, 286, 10);
    $wc[282] = 128;
    $segs = SegmentBuilder::build(286, $wc, 'size', 10, 4, [], [282 => [32, 64, 96]]);
    expect($segs)->toHaveCount(34);
    $run1 = array_slice($segs, 0, 29);
    expect(lens($run1))->toBe(array_merge(array_fill(0, 20, 10), array_fill(0, 9, 9)));
    $parts = array_slice($segs, 29, 4);
    expect(array_map(fn ($s) => [$s['ayah_from'], $s['word_from'], $s['word_to']], $parts))->toBe([[282, 1, 32], [282, 33, 64], [282, 65, 96], [282, 97, 128]]);
    expect($segs[33])->toBe(['ayah_from' => 283, 'word_from' => 1, 'ayah_to' => 286, 'word_to' => 10]);
});

test('Al-Mulk size 5 → 6 segments; short surah threshold = size + 4', function () {
    expect(lens(SegmentBuilder::build(30, [], 'size', 5)))->toBe([5, 5, 5, 5, 5, 5])
        ->and(SegmentBuilder::build(14, [], 'size', 10))->toHaveCount(1)
        ->and(SegmentBuilder::build(15, [], 'size', 10))->toHaveCount(2);
});

test('manual mode validates contiguous full coverage', function () {
    expect(lens(SegmentBuilder::build(30, [], 'manual', 10, 4, [1, 8, 20])))->toBe([7, 12, 11]);
    expect(fn () => SegmentBuilder::build(30, [], 'manual', 10, 4, [2, 8]))->toThrow(InvalidArgumentException::class);
    expect(fn () => SegmentBuilder::build(30, [], 'manual', 10, 4, [1, 8, 8]))->toThrow(InvalidArgumentException::class);
    expect(fn () => SegmentBuilder::build(30, [], 'manual', 10, 4, [1, 31]))->toThrow(InvalidArgumentException::class);
});

test('ayah parts: never cut outside the ayah, minimum part size', function () {
    expect(SegmentBuilder::parts(10, [3, 7]))->toBe([[1, 3], [4, 7], [8, 10]]);
    expect(fn () => SegmentBuilder::parts(10, [10]))->toThrow(InvalidArgumentException::class);
    expect(fn () => SegmentBuilder::parts(10, [2], 3))->toThrow(InvalidArgumentException::class);
});

test('suggested cuts prefer waqf marks near equal parts', function () {
    // 128 words, part ≈ 30 → 4 parts; waqf after words 30, 33, 66, 95
    expect(SegmentBuilder::suggestCuts(128, [30, 33, 66, 95], 30, 3))->toBe([33, 66, 95]);
    expect(SegmentBuilder::suggestCuts(35, [10], 30, 3))->toBe([]);   // ~1 part → no cut
});
