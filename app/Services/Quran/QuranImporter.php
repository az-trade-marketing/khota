<?php

namespace App\Services\Quran;

use App\Services\Settings;
use App\Support\Ar;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Imports the Tanzil Uthmani text + metadata byte-for-byte (docs/QURAN-DATA.md — STRICT).
 * The text is NEVER typed, generated or altered: every string stored comes from the source file.
 */
class QuranImporter
{
    public const AYAT_TOTAL = 6236;

    public const SURAH_COUNTS = [7, 286, 200, 176, 120, 165, 206, 75, 129, 109, 123, 111, 43, 52, 99, 128, 111, 110, 98, 135, 112, 78, 118, 64, 77, 227, 93, 88, 69, 60,
        34, 30, 73, 54, 45, 83, 182, 88, 75, 85, 54, 53, 89, 59, 37, 35, 38, 29, 18, 45, 60, 49, 62, 55, 78, 96, 29, 22, 24, 13, 14, 11, 11, 18,
        12, 12, 30, 52, 52, 44, 28, 28, 20, 56, 40, 31, 50, 40, 46, 42, 29, 19, 36, 25, 22, 17, 19, 26, 30, 20, 15, 21, 11, 8, 8, 19, 5, 8, 8, 11,
        11, 8, 3, 9, 5, 4, 7, 3, 6, 3, 5, 4, 5, 6];

    /** Pause (waqf) marks incl. sakta: U+06D6..U+06DC. */
    public const WAQF_RE = '/[\x{06D6}-\x{06DC}]/u';

    public array $report = [];

    public function __construct(private Settings $settings) {}

    public static function defaultTextPath(): string
    {
        return base_path('database/quran/quran-uthmani.txt');
    }

    public static function defaultMetaPath(): string
    {
        return base_path('database/quran/quran-data.xml');
    }

    /** True when the token holds at least one Arabic letter (small high signs U+06D6..U+06ED excluded). */
    public static function hasLetter(string $token): bool
    {
        $stripped = preg_replace('/[\x{06D6}-\x{06ED}]/u', '', $token);

        return (bool) preg_match('/\p{L}/u', $stripped);
    }

    /** Letter skeleton (diacritics + Quranic marks removed) for basmala detection. */
    public static function skeleton(string $s): string
    {
        return preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}\x{0640}]/u', '', $s);
    }

    /** Parse "sura|aya|text" lines; returns [[s, a, text], ...] and the license block. */
    public static function parseText(string $path): array
    {
        $raw = file_get_contents($path);
        if ($raw === false || ! str_contains($raw, '|')) {
            throw new RuntimeException('Quran text file missing or not in txt-2 format: '.$path);
        }
        $rows = [];
        $license = [];
        foreach (preg_split("/\n/", $raw) as $line) {
            $line = rtrim($line, "\r");      // strip only the line terminator
            if ($line === '') {
                continue;
            }
            if ($line[0] === '#') {
                $license[] = $line;

                continue;
            }
            $parts = explode('|', $line, 3);
            if (count($parts) !== 3) {
                throw new RuntimeException('Bad line in Quran text: '.mb_substr($line, 0, 20));
            }
            $rows[] = [(int) $parts[0], (int) $parts[1], $parts[2]];
        }

        return [$rows, implode("\n", $license)];
    }

    public static function parseMeta(string $path): array
    {
        $xml = simplexml_load_file($path);
        if (! $xml) {
            throw new RuntimeException('quran-data.xml cannot be parsed');
        }
        $suras = [];
        foreach ($xml->suras->sura as $s) {
            $suras[(int) $s['index']] = [
                'ayas' => (int) $s['ayas'], 'start' => (int) $s['start'], 'name' => (string) $s['name'],
                'tname' => (string) $s['tname'], 'type' => (string) $s['type'], 'order' => (int) $s['order'],
            ];
        }
        $marks = function ($nodes) {
            $out = [];
            foreach ($nodes as $n) {
                $out[] = [(int) $n['index'], (int) $n['sura'], (int) $n['aya']];
            }
            usort($out, fn ($a, $b) => $a[0] <=> $b[0]);

            return $out;
        };

        return [
            'suras' => $suras,
            'juzs' => $marks($xml->juzs->juz),
            'quarters' => $marks($xml->hizbs->quarter),
            'pages' => $marks($xml->pages->page),
        ];
    }

    /**
     * Split one stored ayah text into words per QURAN-DATA.md.
     * $offsetTokens = number of leading basmala tokens to skip.
     * Returns [words[], textOffsetCodepoints].
     */
    public static function words(string $full, int $offsetTokens): array
    {
        $tokens = explode(' ', $full);
        $pos = [];
        $p = 0;
        foreach ($tokens as $i => $t) {
            $len = mb_strlen($t);
            $pos[$i] = [$p, $p + $len];
            $p += $len + 1;
        }
        $textOffset = $offsetTokens > 0 ? $pos[$offsetTokens][0] : 0;

        $groups = [];
        $pending = [];
        for ($i = $offsetTokens; $i < count($tokens); $i++) {
            $isWord = self::hasLetter($tokens[$i]);
            if (! $isWord) {
                if ($groups) {
                    $groups[count($groups) - 1]['tok'][] = $i;     // attach to previous word
                } else {
                    $pending[] = $i;                              // leading mark (e.g. ۞) → next word
                }

                continue;
            }
            $groups[] = ['tok' => array_merge($pending, [$i])];
            $pending = [];
        }
        if ($pending) {
            throw new RuntimeException('Ayah without any word');
        }

        $words = [];
        foreach ($groups as $n => $g) {
            $from = $g['tok'][0];
            $to = end($g['tok']);
            $text = implode(' ', array_map(fn ($k) => $tokens[$k], $g['tok']));
            $waqf = false;
            foreach ($g['tok'] as $k) {
                if (! self::hasLetter($tokens[$k]) && preg_match(self::WAQF_RE, $tokens[$k])) {
                    $waqf = true;
                }
            }
            $words[] = [
                'word_no' => $n + 1, 'text' => $text,
                'char_start' => $pos[$from][0], 'char_end' => $pos[$to][1],
                'token_from' => $from, 'token_to' => $to, 'has_waqf' => $waqf,
            ];
        }

        return [$words, $textOffset];
    }

    public function import(?string $textPath = null, ?string $metaPath = null, bool $force = false, bool $withWords = true): array
    {
        $textPath ??= self::defaultTextPath();
        $metaPath ??= self::defaultMetaPath();
        $fileSha = hash_file('sha256', $textPath).':'.hash_file('sha256', $metaPath);

        if (! $force && $this->settings->get('quran_source_sha256') === $fileSha && DB::table('ayat')->count() === self::AYAT_TOTAL) {
            $this->report[] = 'unchanged (sha256 match) — nothing replaced';

            return $this->verify();
        }

        [$rows, $license] = self::parseText($textPath);
        $meta = self::parseMeta($metaPath);
        if (count($rows) !== self::AYAT_TOTAL) {
            throw new RuntimeException('Expected 6236 ayat, got '.count($rows));
        }

        // global 0-based index per (s,a)
        $gidx = fn (int $s, int $a) => $meta['suras'][$s]['start'] + $a - 1;
        $boundaries = function (array $marks) use ($gidx) {
            return array_map(fn ($m) => [$m[0], $gidx($m[1], $m[2])], $marks);
        };
        $pageB = $boundaries($meta['pages']);
        $juzB = $boundaries($meta['juzs']);
        $qB = $boundaries($meta['quarters']);
        $at = function (array $b, int $g) {
            $cur = $b[0][0];
            foreach ($b as [$idx, $start]) {
                if ($start <= $g) {
                    $cur = $idx;
                } else {
                    break;
                }
            }

            return $cur;
        };

        $basmala = null;
        foreach ($rows as [$s, $a, $t]) {
            if ($s === 1 && $a === 1) {
                $basmala = $t;
            }
        }
        $basSkel = self::skeleton($basmala);
        $basTokens = count(explode(' ', $basmala));

        $ayat = [];
        $words = [];
        $surahWords = [];
        foreach ($rows as [$s, $a, $t]) {
            $g = $gidx($s, $a);
            $off = 0;
            if ($a === 1 && $s !== 1 && $s !== 9) {
                $first = implode(' ', array_slice(explode(' ', $t), 0, $basTokens));
                if (self::skeleton($first) === $basSkel && count(explode(' ', $t)) > $basTokens) {
                    $off = $basTokens;
                }
            }
            [$w, $textOffset] = self::words($t, $off);
            $page = $at($pageB, $g);
            $ayat[] = [
                'id' => $g + 1, 'surah_no' => $s, 'ayah_no' => $a, 'text_uthmani' => $t, 'text_offset' => $textOffset,
                'page' => $page, 'juz' => $at($juzB, $g), 'hizb_quarter' => $at($qB, $g), 'word_count' => count($w),
            ];
            $surahWords[$s] = ($surahWords[$s] ?? 0) + count($w);
            foreach ($w as $word) {
                $words[] = ['surah_no' => $s, 'ayah_no' => $a, 'page' => $page] + $word;
            }
        }

        $surahs = [];
        foreach ($meta['suras'] as $i => $m) {
            $first = $m['start'];
            $last = $m['start'] + $m['ayas'] - 1;
            $surahs[] = [
                'id' => $i, 'name_ar' => $m['name'], 'name_normalized' => Ar::normalize($m['name']), 'name_en' => $m['tname'],
                'ayat_count' => $m['ayas'], 'revelation' => $m['type'], 'rev_order' => $m['order'], 'start_index' => $m['start'],
                'page_start' => $at($pageB, $first), 'page_end' => $at($pageB, $last), 'juz_start' => $at($juzB, $first),
                'word_count' => $surahWords[$i] ?? 0,
            ];
        }

        DB::transaction(function () use ($surahs, $ayat, $words, $withWords) {
            DB::table('ayah_words')->delete();
            DB::table('ayat')->delete();
            DB::table('surahs')->delete();
            foreach (array_chunk($surahs, 200) as $c) {
                DB::table('surahs')->insert($c);
            }
            foreach (array_chunk($ayat, 300) as $c) {
                DB::table('ayat')->insert($c);
            }
            if ($withWords) {
                foreach (array_chunk($words, 1000) as $c) {
                    DB::table('ayah_words')->insert($c);
                }
            }
        });

        $textSha = self::textHash();
        $this->settings->setMany([
            'quran_license' => $license,
            'quran_source_sha256' => $fileSha,
            'quran_text_sha256' => $textSha,
            'quran_imported_at' => now()->toIso8601String(),
            'quran_basmala' => $basmala,
        ]);
        $this->report[] = 'imported '.count($ayat).' ayat, '.count($words).' words';

        return $this->verify($withWords);
    }

    /** sha256 of the text column concatenation (ordered by global index, "\n"-joined). */
    public static function textHash(): string
    {
        $ctx = hash_init('sha256');
        $first = true;
        foreach (DB::table('ayat')->orderBy('id')->select(['id', 'text_uthmani'])->cursor() as $r) {
            hash_update($ctx, ($first ? '' : "\n").$r->text_uthmani);
            $first = false;
        }

        return hash_final($ctx);
    }

    /** Integrity checks (QURAN-DATA.md "Verification"). Returns list of failures (empty = OK). */
    public function verify(bool $withWords = true): array
    {
        $f = [];
        $n = DB::table('ayat')->count();
        if ($n !== self::AYAT_TOTAL) {
            $f[] = "ayat count $n != 6236";
        }
        if (DB::table('surahs')->count() !== 114) {
            $f[] = 'surahs != 114';
        }
        if (DB::table('ayat')->distinct()->count('page') !== 604) {
            $f[] = 'pages != 604';
        }
        if (DB::table('ayat')->distinct()->count('juz') !== 30) {
            $f[] = 'juz != 30';
        }
        if (DB::table('ayat')->distinct()->count('hizb_quarter') !== 240) {
            $f[] = 'hizb quarters != 240';
        }
        $counts = DB::table('ayat')->selectRaw('surah_no, count(*) c')->groupBy('surah_no')->orderBy('surah_no')->pluck('c', 'surah_no')->all();
        foreach (self::SURAH_COUNTS as $i => $c) {
            if ((int) ($counts[$i + 1] ?? 0) !== $c) {
                $f[] = 'surah '.($i + 1).' has '.($counts[$i + 1] ?? 0).' ayat, expected '.$c;
            }
        }
        $stored = $this->settings->get('quran_text_sha256');
        if (! $stored || self::textHash() !== $stored) {
            $f[] = 'text sha256 mismatch (stored text changed?)';
        }
        if (DB::table('ayat')->where('page', 1)->where('surah_no', '!=', 1)->exists() || DB::table('ayat')->where('surah_no', 1)->where('page', '!=', 1)->exists()) {
            $f[] = 'page 1 != Al-Fatiha';
        }
        $lastAyah = DB::table('ayat')->orderByDesc('id')->first();
        if (! $lastAyah || $lastAyah->surah_no !== 114 || $lastAyah->ayah_no !== 6 || $lastAyah->page !== 604) {
            $f[] = 'page 604 does not end with An-Nas';
        }
        $j30 = DB::table('ayat')->where('juz', 30)->orderBy('id')->first();
        if (! $j30 || $j30->surah_no !== 78 || $j30->ayah_no !== 1) {
            $f[] = 'juz 30 does not start at 78:1';
        }

        if ($withWords) {
            // every ayah has >= 1 word; words joined with single spaces == basmala-stripped text
            $bad = 0;
            $words = DB::table('ayah_words')->orderBy('surah_no')->orderBy('ayah_no')->orderBy('word_no')->select(['surah_no', 'ayah_no', 'text'])->cursor();
            $grouped = [];
            foreach ($words as $w) {
                $grouped[$w->surah_no.':'.$w->ayah_no][] = $w->text;
            }
            foreach (DB::table('ayat')->select(['surah_no', 'ayah_no', 'text_uthmani', 'text_offset'])->cursor() as $a) {
                $k = $a->surah_no.':'.$a->ayah_no;
                $expected = mb_substr($a->text_uthmani, $a->text_offset);
                if (empty($grouped[$k]) || implode(' ', $grouped[$k]) !== $expected) {
                    $bad++;
                }
            }
            if ($bad) {
                $f[] = "$bad ayat fail word reconstruction";
            }
        }

        return $f;
    }
}
