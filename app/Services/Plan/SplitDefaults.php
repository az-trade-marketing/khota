<?php

namespace App\Services\Plan;

use App\Models\Child;
use App\Models\Goal;
use App\Models\User;
use App\Services\Memory\SegmentationService;
use Illuminate\Support\Facades\DB;

/**
 * UPDATE-07 W3/W4: the split of the surahs STILL TO MEMORISE follows the daily amount («يحفظ كام آية في اليوم؟»), weighted
 * by ayah length. Memorised / in-progress parts never change (resplitRemaining), word-level splits stay, everything is
 * audited as a normal plan change. Only users allowed to edit the split (SegmentationService::canEdit) — else nothing.
 */
class SplitDefaults
{
    public const MAX_SURAHS = 40; // the next 40 surahs of the goal (covers juz 29 + 30 whole; for the whole Quran: the next 40 in order)

    public function __construct(private SegmentationService $seg, private GoalService $goals) {}

    /** @return int[] surahs re-split */
    public function apply(Child $c, ?Goal $g, int $perDay, User $by, ?array $surahs = null): array
    {
        if (! SegmentationService::canEdit($by, $c) || $perDay < 1) {
            return [];
        }
        $surahs ??= array_keys($this->goals->targetAyat($g));
        $order = array_flip(QuranOrder::surahs($c));
        usort($surahs, fn ($a, $b) => ($order[$a] ?? 999) <=> ($order[$b] ?? 999));
        $done = DB::table('segments')->where('child_id', $c->id)->whereNull('deleted_at')->whereIn('surah_no', $surahs ?: [0])
            ->selectRaw("surah_no, SUM(CASE WHEN status = 'none' THEN 1 ELSE 0 END) open")->groupBy('surah_no')->pluck('open', 'surah_no');
        $out = [];
        foreach ($surahs as $s) {
            if (count($out) >= self::MAX_SURAHS) {
                break;
            }
            if (isset($done[$s]) && (int) $done[$s] === 0) {
                continue; // nothing left to memorise in this surah
            }
            $this->seg->resplitRemaining($c, (int) $s, 'weighted', min(60, $perDay), $by);
            $out[] = (int) $s;
        }

        return $out;
    }
}
