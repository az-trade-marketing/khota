<?php

namespace App\Services\Asr;

/**
 * UPDATE-04 W7 word alignment (Needleman–Wunsch) of the ASR transcript against the EXPECTED words of the chosen parts.
 * expected: [['k' => any key, 'a' => ayah, 'w' => word_no, 'text' => Uthmani word], …] in recitation order
 * heard:    [['text' => word, 't0' => ms, 't1' => ms], …]
 * → per expected word: ok | missed (omitted) | wrong (substituted) (+ time of the heard word), extra heard words,
 *   hesitation events (repeated word / long pause), and a confidence. Tajweed is NOT judged here.
 */
class Aligner
{
    public const MATCH = 0.7;   // normalised similarity that counts as the same word

    public const UNSURE = 0.45; // close but not equal → «unsure»: shown to the reviewer, never an automatic error

    public static function align(array $expected, array $heard, int $pauseMs = 3000): array
    {
        $E = array_map(fn ($e) => ArabicNorm::word($e['text']), $expected);
        $H = array_map(fn ($h) => ArabicNorm::word($h['text']), $heard);
        $H = array_values(array_filter($H, fn ($x) => $x !== '') === $H ? $H : $H);
        $n = count($E);
        $m = count($H);
        // DP: cost 0 match, 1 substitution / gap
        $D = array_fill(0, $n + 1, array_fill(0, $m + 1, 0.0));
        $B = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = 1; $i <= $n; $i++) {
            $D[$i][0] = $i;
            $B[$i][0] = 1;
        }
        for ($j = 1; $j <= $m; $j++) {
            $D[0][$j] = $j;
            $B[0][$j] = 2;
        }
        $S = [];
        for ($i = 1; $i <= $n; $i++) {
            for ($j = 1; $j <= $m; $j++) {
                $s = $S[$i][$j] = ArabicNorm::sim($E[$i - 1], $H[$j - 1]);
                $diag = $D[$i - 1][$j - 1] + ($s >= self::MATCH ? 0 : 1 + (1 - $s) * 0.01);
                $up = $D[$i - 1][$j] + 1;      // expected word not heard (omitted)
                $left = $D[$i][$j - 1] + 1;    // heard word not expected (added)
                // ties: an omission is placed as LATE as possible («برب الناس [ملك الناس] إله» → ayah 2 forgotten, not ayah 1's last word)
                if ($diag < $up && $diag <= $left) {
                    [$D[$i][$j], $B[$i][$j]] = [$diag, 0];
                } elseif ($up <= $left) {
                    [$D[$i][$j], $B[$i][$j]] = [$up, 1];
                } else {
                    [$D[$i][$j], $B[$i][$j]] = [$left, 2];
                }
            }
        }
        $words = array_fill(0, $n, null);
        $extra = [];
        for ($i = $n, $j = $m; $i > 0 || $j > 0;) {
            $b = $i > 0 && $j > 0 ? $B[$i][$j] : ($i > 0 ? 1 : 2);
            if ($b === 0) {
                $sv = $S[$i][$j] ?? 0;
                $words[$i - 1] = ['v' => $sv >= self::MATCH ? 'ok' : ($sv >= self::UNSURE ? 'unsure' : 'wrong'), 'h' => $j - 1, 'heard' => $heard[$j - 1]['text'] ?? '', 't0' => $heard[$j - 1]['t0'] ?? null, 't1' => $heard[$j - 1]['t1'] ?? null];
                $i--;
                $j--;
            } elseif ($b === 1) {
                $words[$i - 1] = ['v' => 'missed', 'h' => null, 'heard' => '', 't0' => null, 't1' => null];
                $i--;
            } else {
                $extra[] = ['h' => $j - 1, 'after' => $i - 1, 'text' => $heard[$j - 1]['text'] ?? '', 't0' => $heard[$j - 1]['t0'] ?? null];
                $j--;
            }
        }
        $extra = array_reverse($extra);
        // the model sometimes drops the first words of a recording (measured: Al-Fatiha's basmala inside a 1–7 clip) →
        // a short LEADING run of «missed» (≤ 4 words) is «unsure» for the reviewer, never an automatic «نسيان»
        $lead = 0;
        while ($lead < $n && $words[$lead]['v'] === 'missed') {
            $lead++;
        }
        if ($lead > 0 && $lead <= 4 && $lead < $n) {
            for ($k = 0; $k < $lead; $k++) {
                $words[$k]['v'] = 'unsure';
            }
        }
        // hesitation: an extra heard word that repeats the expected word before/after it, or a long pause before a word
        $hes = [];
        foreach ($extra as $x) {
            $norm = ArabicNorm::word($x['text']);
            foreach ([$x['after'], $x['after'] + 1] as $k) {
                if ($k >= 0 && $k < $n && ArabicNorm::sim($norm, $E[$k]) >= self::MATCH) {
                    $hes[$k] = 'repeat';
                    break;
                }
            }
        }
        // a long pause = real SILENCE before a word: measured from the previous HEARD word of any kind (a reciter's long madd
        // heard as an extra fragment fills the gap and is not a hesitation)
        foreach ($words as $k => $w) {
            $h = $w['h'] ?? null;
            if ($h !== null && $h > 0 && $w['t0'] !== null && ! isset($hes[$k])) {
                $prevEnd = $heard[$h - 1]['t1'] ?? $heard[$h - 1]['t0'] ?? null;
                if ($prevEnd !== null && $w['t0'] - $prevEnd > $pauseMs) {
                    $hes[$k] = 'pause';
                }
            }
        }
        $okN = count(array_filter($words, fn ($w) => $w['v'] === 'ok')) + 0.5 * count(array_filter($words, fn ($w) => $w['v'] === 'unsure'));
        $unexpected = count(array_filter($extra, fn ($x) => ! in_array($x['after'], array_keys($hes), true)));
        $confidence = $n ? max(0.0, min(1.0, $okN / $n - 0.5 * ($m ? $unexpected / $m : 0))) : 0.0;

        return ['words' => $words, 'extra' => $extra, 'hesitations' => $hes, 'matched' => $okN, 'expected' => $n, 'heard' => $m, 'confidence' => round($confidence, 3)];
    }

    /**
     * Verdicts → error events with the existing types: a RUN of consecutive missed/wrong words = ONE «نسيان»
     * (on its first word); every hesitation = one «تردد». Returns [['i' => expected index, 'type' => 'forget'|'hesitate'], …].
     */
    public static function events(array $words, array $hes): array
    {
        $out = [];
        $inRun = false;
        foreach ($words as $i => $w) {
            $bad = in_array($w['v'], ['missed', 'wrong'], true);
            if ($bad && ! $inRun) {
                $out[] = ['i' => $i, 'type' => 'forget'];
            }
            $inRun = $bad;
            if (! $bad && isset($hes[$i])) {
                $out[] = ['i' => $i, 'type' => 'hesitate'];
            }
        }

        return $out;
    }
}
