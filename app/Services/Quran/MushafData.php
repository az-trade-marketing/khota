<?php

namespace App\Services\Quran;

use App\Models\Child;
use App\Services\Memory\MapData;
use App\Services\Settings;
use App\Support\Ar;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Read-only Mushaf blocks for rendering. Text comes ONLY from the imported `ayat` table. */
class MushafData
{
    public function __construct(private QuranRepo $quran, private Settings $settings) {}

    public function basmala(): string
    {
        return (string) $this->settings->get('quran_basmala', '');
    }

    /** Pages spanned by a surah. */
    public function surahPages(int $surah): array
    {
        $s = $this->quran->surah($surah);

        return $s ? range((int) $s['page_start'], (int) $s['page_end']) : [];
    }

    /** Ayat (ordered) for a surah limited to a page window, or for a Madani page. */
    public function ayat(?int $surah, ?int $pageFrom, ?int $pageTo = null): array
    {
        $q = DB::table('ayat')->select(['surah_no', 'ayah_no', 'text_uthmani', 'text_offset', 'page', 'juz', 'hizb_quarter'])->orderBy('id');
        if ($surah) {
            $q->where('surah_no', $surah);
        }
        if ($pageFrom) {
            $q->whereBetween('page', [$pageFrom, $pageTo ?? $pageFrom]);
        }

        return $q->get()->map(function ($a) {
            return [
                's' => (int) $a->surah_no, 'a' => (int) $a->ayah_no, 'page' => (int) $a->page, 'juz' => (int) $a->juz, 'q' => (int) $a->hizb_quarter,
                // ayah proper (basmala prefix, if any, is shown as the header line — stored text is untouched)
                't' => $a->text_offset ? mb_substr($a->text_uthmani, (int) $a->text_offset) : $a->text_uthmani,
            ];
        })->all();
    }

    /**
     * One Madani page (UPDATE-01 W4): its ayat (same ayat as the printed Madani Mushaf via ayat.page), the surahs and juz on it,
     * and the hizb-quarter starts. Cached forever per page (text never changes; key includes the text hash).
     */
    public function page(int $p): array
    {
        $p = max(1, min(604, $p));

        return Cache::rememberForever("mushaf:page:v2:$p:".$this->settings->get('quran_text_sha256'), function () use ($p) {
            $ayat = $this->ayat(null, $p);
            $prevQ = (int) DB::table('ayat')->where('id', '<', DB::table('ayat')->where('page', $p)->min('id'))->orderByDesc('id')->value('hizb_quarter');
            $quarters = [];
            foreach ($ayat as $a) {
                if ($a['q'] !== $prevQ) {
                    $quarters[$a['s'].':'.$a['a']] = $a['q'];
                    $prevQ = $a['q'];
                }
            }

            return [
                'page' => $p, 'ayat' => $ayat, 'quarters' => $quarters,
                'surahs' => array_values(array_unique(array_column($ayat, 's'))),
                'juz' => $ayat ? $ayat[0]['juz'] : null,
                'hizb' => $ayat ? (int) ceil(((int) $ayat[0]['q']) / 4) : null, // UPDATE-03 W6 header «الحزب n»
            ];
        });
    }

    public function pageOf(int $surah, int $ayah): int
    {
        return (int) Cache::rememberForever("mushaf:pageof:$surah:$ayah", fn () => DB::table('ayat')->where(['surah_no' => $surah, 'ayah_no' => $ayah])->value('page') ?: 1);
    }

    /** «الربع / نصف / ثلاثة أرباع الحزب n» label for a quarter index (1..240). */
    public static function quarterLabel(int $q): string
    {
        $h = intdiv($q - 1, 4) + 1;
        $part = ($q - 1) % 4;

        return [0 => 'الحزب ', 1 => 'ربع الحزب ', 2 => 'نصف الحزب ', 3 => 'ثلاثة أرباع الحزب '][$part].Ar::digits($h);
    }

    /** UPDATE-05-ADD1: [juz => [[surah, from, to], …]] for «▶ الجزء» (a chain of surah ranges). */
    public function juzRanges(): array
    {
        return Cache::rememberForever('quran:juzranges', fn () => DB::table('ayat')->selectRaw('juz, surah_no, MIN(ayah_no) f, MAX(ayah_no) t')
            ->groupBy('juz', 'surah_no')->orderBy('juz')->orderBy('surah_no')->get()
            ->groupBy('juz')->map(fn ($g) => $g->map(fn ($r) => [(int) $r->surah_no, (int) $r->f, (int) $r->t])->values()->all())->all());
    }

    public function juzStartPage(int $juz): int
    {
        return (int) Cache::rememberForever("quran:juzpage:$juz", fn () => DB::table('ayat')->where('juz', $juz)->min('page'));
    }

    public function hizbStartPage(int $hizb): int
    {
        return (int) Cache::rememberForever("quran:hizbpage:$hizb", fn () => DB::table('ayat')->where('hizb_quarter', $hizb * 4 - 3)->min('page'));
    }

    /** ayah "s:a" => weakest category over the child's segments covering it. */
    public function overlay(Child $child, array $surahs): array
    {
        $all = app(MapData::class)->all($child);
        $rank = ['weak' => 0, 'review' => 1, 'strong' => 2, 'none' => 3];
        $out = [];
        foreach ($surahs as $s) {
            foreach ($all[$s] ?? [] as $g) {
                for ($a = $g['from']; $a <= $g['to']; $a++) {
                    $k = "$s:$a";
                    if (! isset($out[$k]) || $rank[$g['c']] < $rank[$out[$k]]) {
                        $out[$k] = $g['c'];
                    }
                }
            }
        }

        return $out;
    }
}
