<?php

use App\Services\Eval\EvaluationService;

test('worked test: 88 / 100 / 84 / 92 with 40/30/20/10 → 91', function () {
    expect(EvaluationService::combine(['quality' => 88, 'achievement' => 100, 'retention' => 84, 'commitment' => 92],
        ['quality' => 40, 'achievement' => 30, 'retention' => 20, 'commitment' => 10]))->toBe(91);
    // inactive component dropped from the denominator
    expect(EvaluationService::combine(['quality' => 80, 'achievement' => 60], ['quality' => 50, 'achievement' => 50]))->toBe(70);
});
