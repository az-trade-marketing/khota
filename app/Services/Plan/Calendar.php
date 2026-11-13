<?php

namespace App\Services\Plan;

use App\Models\Child;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Working (memorisation) days: the learner's own «أيام الحفظ» (UPDATE-07 W3, child prefs plan_days) if chosen, else the
 * halaqa's schedule days, else 6/7 (every day except Friday) for family-only children (§5.4).
 */
class Calendar
{
    public static function chosen(Child $c): ?array
    {
        $d = $c->prefs['plan_days'] ?? null;

        return is_array($d) && $d ? array_values(array_unique(array_map('intval', $d))) : null;
    }

    public static function days(Child $c): array
    {
        if ($own = self::chosen($c)) {
            return $own;
        }
        $d = $c->halaqa?->scheduleDays() ?? [];

        return $d ?: [0, 1, 2, 3, 4, 6];
    }

    public static function isWorking(Child $c, CarbonInterface $day): bool
    {
        return in_array($day->dayOfWeek, self::days($c), true);
    }

    /** Working days in [from, to] inclusive. */
    public static function count(Child $c, CarbonInterface $from, CarbonInterface $to): int
    {
        $days = self::days($c);
        $n = 0;
        for ($d = Carbon::parse($from)->startOfDay(); $d->lte($to); $d->addDay()) {
            if (in_array($d->dayOfWeek, $days, true)) {
                $n++;
            }
        }

        return $n;
    }

    /** The date on which the $n-th working day falls, counting $from itself (consistent with count()). */
    public static function addWorkingDays(Child $c, CarbonInterface $from, float $n): Carbon
    {
        $days = self::days($c);
        $d = Carbon::parse($from)->startOfDay();
        $left = (int) ceil($n);
        if ($left <= 0) {
            return $d;
        }
        while (true) {
            if (in_array($d->dayOfWeek, $days, true) && --$left === 0) {
                return $d;
            }
            $d->addDay();
        }
    }
}
