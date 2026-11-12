<?php

namespace App\Services\Quran;

use App\Services\Asr\ArabicNorm;
use Illuminate\Support\Facades\DB;

/** UPDATE-05-ADD1: the derived normalised search index (ayah_search) — built from ayah_words, never from typed text. */
class SearchIndex
{
    public static function ensure(): void
    {
        if (DB::table('ayah_search')->exists() || ! DB::table('ayah_words')->exists()) {
            return;
        }
        $pages = DB::table('ayat')->get(['surah_no', 'ayah_no', 'page'])->keyBy(fn ($a) => $a->surah_no.':'.$a->ayah_no);
        $rows = [];
        foreach (DB::table('ayah_words')->orderBy('surah_no')->orderBy('ayah_no')->orderBy('word_no')->cursor() as $w) {
            $k = $w->surah_no.':'.$w->ayah_no;
            $rows[$k] ??= ['surah_no' => $w->surah_no, 'ayah_no' => $w->ayah_no, 'page' => (int) ($pages[$k]->page ?? 0), 'w' => []];
            if (($n = ArabicNorm::word($w->text)) !== '') {
                $rows[$k]['w'][] = $n;
            }
        }
        foreach (array_chunk(array_values($rows), 500) as $chunk) {
            DB::table('ayah_search')->insertOrIgnore(array_map(fn ($r) => ['surah_no' => $r['surah_no'], 'ayah_no' => $r['ayah_no'], 'page' => $r['page'], 'norm' => ' '.implode(' ', $r['w']).' '], $chunk));
        }
    }
}
