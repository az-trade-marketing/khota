<?php

namespace App\Services\Quran;

use App\Models\Child;
use App\Services\Memory\MapData;
use App\Services\Settings;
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
