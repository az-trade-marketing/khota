<?php

namespace App\Support;

use App\Models\Child;

/** UPDATE-08 W0: «افتح في المصحف» / ▶ = the Mushaf AT the range, marked, playing from its start with the repeat sheet open. */
class MushafLink
{
    public static function url(Child $c, int $surah, int $from = 1, ?int $to = null, bool $play = true, ?int $wf = null, ?int $wt = null, ?int $each = null): string
    {
        $to ??= app(\App\Services\Quran\QuranRepo::class)->ayatCount($surah);

        return route('app.mushaf', array_filter([$c, 'surah' => $surah, 'ayah' => max(1, $from), 'to' => $to, 'wf' => $wf, 'wt' => $wt,
            'play' => $play ? 1 : null, 'each' => $each], fn ($v) => $v !== null && $v !== 0));
    }
}
