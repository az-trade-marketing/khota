<?php

namespace App\Services\Memory;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Memory model — CLAUDE.md §5.2, implemented EXACTLY. */
class Strength
{
    public const MIN_STABILITY = 2.0;

    public const MAX_STABILITY = 180.0;

    public const FIRST_STABILITY = 3.0;

    public const CATS = [
        'strong' => ['label' => 'متين', 'color' => '#1E6B47', 'text' => '#1E6B47'],
        'review' => ['label' => 'يراجَع', 'color' => '#E3A53A', 'text' => '#8A5A0B'],
        'weak' => ['label' => 'بيتنسي', 'color' => '#B4310A', 'text' => '#B4310A'],
        'none' => ['label' => 'لسه', 'color' => '#DDD9CE', 'text' => '#55645D'],
    ];

    /** strength = (0.4 + 0.6 q) · 0.75^(elapsed / stability), q in 0..1 */
    public static function value(float $quality, float $elapsedDays, float $stabilityDays): float
    {
        $q = max(0.0, min(1.0, $quality));
        $s = max(self::MIN_STABILITY, $stabilityDays);

        return (0.4 + 0.6 * $q) * pow(0.75, max(0.0, $elapsedDays) / $s);
    }

    public static function elapsedDays(?CarbonInterface $last, CarbonInterface $now): float
    {
        return $last ? max(0.0, ($now->getTimestamp() - $last->getTimestamp()) / 86400) : 0.0;
    }

    /** Strength of a segment row/array at $now (null when never reviewed / not memorised). */
    public static function of(object|array $seg, CarbonInterface $now): ?float
    {
        $seg = (object) $seg;
        if (($seg->status ?? 'none') === 'none' || $seg->last_reviewed_at === null) {
            return null;
        }
        $last = $seg->last_reviewed_at instanceof CarbonInterface ? $seg->last_reviewed_at : Carbon::parse($seg->last_reviewed_at);

        return self::value((float) $seg->last_quality, self::elapsedDays($last, $now), (float) $seg->stability_days);
    }

    /** New stability after a review with segment score $q (0..10). $first = first time memorised → 3, no multiplier. */
    public static function nextStability(?float $before, float $q, bool $first): float
    {
        if ($first || $before === null) {
            return self::FIRST_STABILITY;
        }
        $s = match (true) {
            $q >= 9.5 => $before * 2.5,
            $q >= 8 => $before * 2.2,
            $q >= 6 => $before * 1.3,
            default => max(self::MIN_STABILITY, $before * 0.5),
        };

        return max(self::MIN_STABILITY, min(self::MAX_STABILITY, $s));
    }

    public static function category(?float $strength): string
    {
        return match (true) {
            $strength === null || $strength <= 0 => 'none',
            $strength >= 0.75 => 'strong',
            $strength >= 0.5 => 'review',
            default => 'weak',
        };
    }
}
