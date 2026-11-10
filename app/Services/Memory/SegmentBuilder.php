<?php

namespace App\Services\Memory;

use InvalidArgumentException;

/**
 * Pure segmentation (CLAUDE.md §5.1 — this wins over the prototype's segsOf()).
 * Output segments: ['ayah_from','word_from','ayah_to','word_to'] (word_* always filled; whole ayah = 1..lastWord).
 */
class SegmentBuilder
{
    /** Even distribution of a run of n whole ayat. Returns the list of run lengths. */
    public static function evenSplit(int $n, int $size, int $extra = 4): array
    {
        if ($n <= 0) {
            return [];
        }
        if ($size < 1) {
            throw new InvalidArgumentException('segment size must be >= 1');
        }
        if ($n <= $size + $extra) {
            return [$n];
        }
        $count = (int) ceil($n / $size);
        $base = intdiv($n, $count);
        $r = $n % $count;
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $out[] = $base + ($i < $r ? 1 : 0);
        }

        return $out;
    }

    /**
     * @param  int  $ayatCount  ayat in the surah
     * @param  array<int,int>  $wordCounts  ayah_no => word count (needed for every ayah; at least for split ayat)
     * @param  string  $mode  size|manual
     * @param  int[]  $manualStarts  start ayah of each segment (manual mode)
     * @param  array<int,int[]>  $splits  ayah_no => ascending cut positions (split AFTER these word numbers)
     */
    public static function build(int $ayatCount, array $wordCounts, string $mode = 'size', int $size = 10, int $extra = 4, array $manualStarts = [], array $splits = []): array
    {
        $splits = array_filter($splits, fn ($cuts) => ! empty($cuts));
        ksort($splits);
        if ($mode === 'manual') {
            self::validateManual($manualStarts, $ayatCount);
            $starts = array_flip(array_map('intval', $manualStarts));
        }
        $wc = fn (int $a) => (int) ($wordCounts[$a] ?? 1);
        $segs = [];
        $runStart = 1;
        $flushRun = function (int $from, int $to) use (&$segs, $mode, $size, $extra, &$starts, $wc) {
            if ($to < $from) {
                return;
            }
            if ($mode === 'manual') {
                $cur = $from;
                for ($a = $from + 1; $a <= $to + 1; $a++) {
                    if ($a === $to + 1 || isset($starts[$a])) {
                        $segs[] = ['ayah_from' => $cur, 'word_from' => 1, 'ayah_to' => $a - 1, 'word_to' => $wc($a - 1)];
                        $cur = $a;
                    }
                }

                return;
            }
            $a = $from;
            foreach (self::evenSplit($to - $from + 1, $size, $extra) as $len) {
                $segs[] = ['ayah_from' => $a, 'word_from' => 1, 'ayah_to' => $a + $len - 1, 'word_to' => $wc($a + $len - 1)];
                $a += $len;
            }
        };
        foreach ($splits as $ayah => $cuts) {
            $ayah = (int) $ayah;
            if ($ayah < 1 || $ayah > $ayatCount) {
                throw new InvalidArgumentException("split ayah $ayah outside surah");
            }
            $flushRun($runStart, $ayah - 1);
            foreach (self::parts($wc($ayah), $cuts) as [$wf, $wt]) {
                $segs[] = ['ayah_from' => $ayah, 'word_from' => $wf, 'ayah_to' => $ayah, 'word_to' => $wt];
            }
            $runStart = $ayah + 1;
        }
        $flushRun($runStart, $ayatCount);

        return $segs;
    }

    /** Word ranges of a split ayah. Cuts are "after word k" (1..W-1), ascending, unique. */
    public static function parts(int $words, array $cuts, int $minPart = 1): array
    {
        $cuts = array_values(array_unique(array_map('intval', $cuts)));
        sort($cuts);
        $out = [];
        $from = 1;
        foreach ($cuts as $c) {
            if ($c < $from || $c >= $words) {
                throw new InvalidArgumentException("invalid cut $c");
            }
            $out[] = [$from, $c];
            $from = $c + 1;
        }
        $out[] = [$from, $words];
        foreach ($out as [$a, $b]) {
            if ($b - $a + 1 < $minPart) {
                throw new InvalidArgumentException('part shorter than minimum');
            }
        }

        return $out;
    }

    public static function validateManual(array $starts, int $ayatCount): void
    {
        $s = array_map('intval', $starts);
        $sorted = $s;
        sort($sorted);
        if (! $s || $sorted !== $s || count(array_unique($s)) !== count($s) || $s[0] !== 1 || end($s) > $ayatCount) {
            throw new InvalidArgumentException('manual starts must be ascending, unique, start at 1 and stay inside the surah');
        }
    }

    /**
     * Suggested cuts for a long ayah: target ≈ partWords per part, cut at the waqf word closest to each ideal
     * boundary (fallback: the ideal word itself), every part ≥ minPart words. $waqfAfter = word numbers carrying a pause mark.
     */
    public static function suggestCuts(int $words, array $waqfAfter, int $partWords = 30, int $minPart = 3): array
    {
        $n = max(1, (int) round($words / max(1, $partWords)));
        if ($n < 2) {
            return [];
        }
        $cuts = [];
        $prev = 0;
        for ($i = 1; $i < $n; $i++) {
            $ideal = (int) round($words * $i / $n);
            $cands = array_filter($waqfAfter, fn ($w) => $w - $prev >= $minPart && $words - $w >= $minPart && $w > $prev);
            $best = null;
            foreach ($cands as $w) {
                if ($best === null || abs($w - $ideal) < abs($best - $ideal)) {
                    $best = $w;
                }
            }
            // accept a waqf only if reasonably close (within half a part), else cut at the ideal word
            $c = ($best !== null && abs($best - $ideal) <= $partWords / 2) ? $best : $ideal;
            if ($c - $prev >= $minPart && $words - $c >= $minPart) {
                $cuts[] = $c;
                $prev = $c;
            }
        }

        return $cuts;
    }
}
