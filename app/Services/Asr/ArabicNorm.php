<?php

namespace App\Services\Asr;

/**
 * UPDATE-04 W7: normalise Uthmani (Tanzil) and ASR (imlāʾī) Arabic to one comparable skeleton:
 * no tashkeel / Quranic marks / tatweel, ٱأإآ → ا, ى/ئ → ي, ؤ → و, ة → ه, standalone ء dropped, dagger alef → ا
 * (وٰ / يٰ → ا: «ٱلصَّلَوٰةَ» ≈ «الصلاة»), then a similarity in 0..1 for fuzzy word matching.
 */
class ArabicNorm
{
    public static function word(string $w): string
    {
        $w = preg_replace('/[\x{0640}]/u', '', $w);                       // tatweel
        $w = preg_replace('/[وي]\x{0670}/u', 'ا', $w);                     // Uthmani ...وٰ / ...يٰ = long a
        $w = preg_replace('/\x{0670}/u', 'ا', $w);                         // dagger alef
        $w = preg_replace('/[\x{064B}-\x{065F}\x{06D6}-\x{06ED}\x{08D3}-\x{08FF}\x{0615}-\x{061A}]/u', '', $w); // harakat + Quranic marks
        $w = strtr($w, ['ٱ' => 'ا', 'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ئ' => 'ي', 'ؤ' => 'و', 'ة' => 'ه', 'ء' => '', '۟' => '', '۠' => '']);
        $w = preg_replace('/[^\x{0621}-\x{064A}]/u', '', $w);              // letters only
        $w = preg_replace('/ا{2,}/u', 'ا', $w);

        return (string) $w;
    }

    /** Similarity 0..1 (1 − Levenshtein / max length) on normalised words. */
    public static function sim(string $a, string $b): float
    {
        if ($a === $b) {
            return 1.0;
        }
        $x = self::chars($a);
        $y = self::chars($b);
        $n = count($x);
        $m = count($y);
        if (! $n || ! $m) {
            return 0.0;
        }
        $prev = range(0, $m);
        for ($i = 1; $i <= $n; $i++) {
            $cur = [$i];
            for ($j = 1; $j <= $m; $j++) {
                $cur[$j] = min($prev[$j] + 1, $cur[$j - 1] + 1, $prev[$j - 1] + ($x[$i - 1] === $y[$j - 1] ? 0 : 1));
            }
            $prev = $cur;
        }

        return 1 - $prev[$m] / max($n, $m);
    }

    private static function chars(string $s): array
    {
        return preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
