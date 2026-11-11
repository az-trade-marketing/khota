<?php

namespace App\Services\Memory;

use App\Models\Child;
use App\Models\Segment;
use App\Services\Quran\QuranRepo;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** Aggregates over a child's segments (counts by category, average strength, memorised words). */
class ChildMemory
{
    /** @return array{counts:array, avg:?float, memorised:int, words:int} */
    public function summary(Child $child, ?CarbonInterface $at = null): array
    {
        $at ??= now();
        $counts = ['strong' => 0, 'review' => 0, 'weak' => 0, 'none' => 0];
        $sum = 0.0;
        $n = 0;
        $words = 0;
        $segs = Segment::where('child_id', $child->id)->get(['surah_no', 'ayah_from', 'word_from', 'ayah_to', 'word_to', 'status', 'stability_days', 'last_quality', 'last_reviewed_at']);
        $wcBySurah = [];
        foreach ($segs as $s) {
            $st = Strength::of($s, $at);
            $counts[Strength::category($st)]++;
            if ($s->status === 'memorised' && $st !== null) {
                $sum += $st;
                $n++;
                $wcBySurah[$s->surah_no] ??= app(QuranRepo::class)->wordCounts($s->surah_no);
                $words += self::wordsIn($s, $wcBySurah[$s->surah_no]);
            }
        }

        return ['counts' => $counts, 'avg' => $n ? $sum / $n : null, 'memorised' => $n, 'words' => $words];
    }

    /** Number of words a segment covers. */
    public static function wordsIn(object $s, array $wc): int
    {
        if ($s->ayah_from === $s->ayah_to) {
            return $s->word_to - $s->word_from + 1;
        }
        $t = ($wc[$s->ayah_from] ?? 1) - $s->word_from + 1;
        for ($a = $s->ayah_from + 1; $a < $s->ayah_to; $a++) {
            $t += $wc[$a] ?? 1;
        }

        return $t + $s->word_to;
    }

    public function snapshot(Child $child, ?CarbonInterface $day = null): void
    {
        $day ??= now();
        $sum = $this->summary($child, $day->copy()->endOfDay()->min(now()));
        DB::table('strength_snapshots')->updateOrInsert(
            ['child_id' => $child->id, 'day' => $day->toDateString()],
            ['avg_strength' => $sum['avg'], 'memorised_segments' => $sum['memorised'], 'counts' => json_encode($sum['counts']),
                'memorised_words' => $sum['words'], 'updated_at' => now(), 'created_at' => now()]
        );
    }
}
