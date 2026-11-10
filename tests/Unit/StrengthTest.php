<?php

use App\Services\Memory\Strength;

// CLAUDE.md §5.2 fixed-number tests (tolerance 0.001)
test('strength formula fixed numbers', function () {
    expect(Strength::value(1.0, 3, 3))->toEqualWithDelta(0.750, 0.001)
        ->and(Strength::value(1.0, 7.2, 3))->toEqualWithDelta(0.501, 0.001)
        ->and(Strength::value(0.7, 0, 3))->toEqualWithDelta(0.820, 0.001)
        ->and(Strength::value(0.7, 1, 3))->toEqualWithDelta(0.745, 0.001)
        ->and(Strength::value(0.85, 2, 6.6))->toEqualWithDelta(0.834, 0.001)
        ->and(Strength::value(0.5, 0, 3))->toEqualWithDelta(0.700, 0.001);
    expect(Strength::category(Strength::value(0.5, 0, 3)))->not->toBe('strong'); // a failed recitation is never متين
});

test('stability multipliers and clamps', function () {
    expect(Strength::nextStability(null, 10, true))->toBe(3.0)
        ->and(Strength::nextStability(3, 9.5, false))->toEqualWithDelta(7.5, 1e-9)
        ->and(Strength::nextStability(3, 8, false))->toEqualWithDelta(6.6, 1e-9)
        ->and(Strength::nextStability(3, 6, false))->toEqualWithDelta(3.9, 1e-9)
        ->and(Strength::nextStability(3, 5.5, false))->toEqualWithDelta(2.0, 1e-9)
        ->and(Strength::nextStability(10, 5, false))->toEqualWithDelta(5.0, 1e-9)
        ->and(Strength::nextStability(100, 10, false))->toBe(180.0);
});

test('categories', function () {
    expect(Strength::category(0.75))->toBe('strong')->and(Strength::category(0.5))->toBe('review')
        ->and(Strength::category(0.2))->toBe('weak')->and(Strength::category(null))->toBe('none');
});
