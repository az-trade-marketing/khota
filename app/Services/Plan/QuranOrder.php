<?php

namespace App\Services\Plan;

use App\Models\Child;
use App\Services\Settings;

/** Memorisation direction (§5.3): backward = "من الناس للبقرة" (Al-Fatiha first, then 114 → 2); forward = 1 → 114. */
class QuranOrder
{
    public static function direction(Child $c): string
    {
        return $c->plan_direction ?: (string) app(Settings::class)->get('plan_direction_default', 'backward');
    }

    public static function surahs(Child $c): array
    {
        return self::direction($c) === 'forward' ? range(1, 114) : array_merge([1], range(114, 2));
    }
}
