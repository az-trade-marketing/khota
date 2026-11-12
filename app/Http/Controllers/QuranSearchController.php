<?php

namespace App\Http\Controllers;

use App\Services\Asr\ArabicNorm;
use App\Services\Quran\QuranRepo;
use App\Support\Ar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * UPDATE-05-ADD1 «ابحث في المصحف» (every account + guests, rate-limited): words / phrases without tashkeel, normalised like
 * the ASR alignment and compared WITHOUT alefs (Uthmani «الاه» ≈ typed «اله»); also «سورة X» / «جزء n» / «صفحة n» /
 * «البقرة 255» / «2:255». Text is only ever read from the imported tables.
 */
class QuranSearchController extends Controller
{
    public function __invoke(Request $r, QuranRepo $quran)
    {
        \App\Services\Quran\SearchIndex::ensure();
        $raw = trim((string) Ar::toWestern(mb_substr((string) $r->query('q', ''), 0, 80)));
        $page = max(1, (int) $r->query('p', 1));
        if ($raw === '') {
            return response()->json(['nav' => null, 'items' => [], 'more' => false]);
        }
        $surahs = collect($quran->surahs())->map(fn ($s) => ['n' => (int) $s['id'], 'name' => $s['name_ar'], 'norm' => ArabicNorm::word($s['name_ar'])]);
        $findSurah = function (string $t) use ($surahs) {
            $n = ArabicNorm::word(preg_replace('/^سور[ةه]?\s*/u', '', $t));
            if ($n === '') {
                return null;
            }

            return $surahs->first(fn ($s) => $s['norm'] === $n) ?? $surahs->first(fn ($s) => str_contains($s['norm'], $n) && mb_strlen($n) >= 3);
        };
        $nav = null;
        if (preg_match('/^(?:صفحه|صفحة|ص)\s*(\d{1,3})$/u', $raw, $m) && $m[1] >= 1 && $m[1] <= 604) {
            $nav = ['type' => 'page', 'page' => (int) $m[1], 'label' => 'صفحة '.Ar::digits($m[1])];
        } elseif (preg_match('/^(?:جزء|الجزء)\s*(\d{1,2})$/u', $raw, $m) && $m[1] >= 1 && $m[1] <= 30) {
            $nav = ['type' => 'juz', 'juz' => (int) $m[1], 'label' => 'الجزء '.Ar::digits($m[1])];
        } elseif (preg_match('/^(\d{1,3})\s*[:٫.]\s*(\d{1,3})$/u', $raw, $m) && $m[1] >= 1 && $m[1] <= 114 && $m[2] <= $quran->ayatCount((int) $m[1])) {
            $nav = ['type' => 'ayah', 's' => (int) $m[1], 'a' => (int) $m[2], 'label' => $quran->name((int) $m[1]).' '.Ar::digits($m[2])];
        } elseif (preg_match('/^(.+?)\s+(\d{1,3})$/u', $raw, $m) && ($s = $findSurah($m[1])) && $m[2] >= 1 && $m[2] <= $quran->ayatCount($s['n'])) {
            $nav = ['type' => 'ayah', 's' => $s['n'], 'a' => (int) $m[2], 'label' => $s['name'].' '.Ar::digits($m[2])];
        } elseif ((preg_match('/^سور[ةه]?\s/u', $raw) || mb_strlen($raw) <= 12) && ($s = $findSurah($raw)) && (preg_match('/^سور[ةه]?\s/u', $raw) || ArabicNorm::word($raw) === $s['norm'])) {
            $nav = ['type' => 'surah', 's' => $s['n'], 'label' => 'سورة '.$s['name']];
        }
        if ($nav && in_array($nav['type'], ['ayah', 'surah'], true)) {
            $nav['page'] = (int) DB::table('ayat')->where('surah_no', $nav['s'])->where('ayah_no', $nav['a'] ?? 1)->value('page');
        }
        // phrase search on the normalised index, alefs ignored on both sides
        $words = array_values(array_filter(array_map([ArabicNorm::class, 'word'], preg_split('/\s+/u', $raw))));
        $needle = str_replace('ا', '', implode(' ', $words));
        $items = [];
        $more = false;
        if (mb_strlen($needle) >= 2 && ! ($nav && $nav['type'] !== 'surah') && ! preg_match('/^سور[ةه]?\s/u', $raw)) {
            $q = DB::table('ayah_search')->whereRaw("REPLACE(norm, 'ا', '') LIKE ?", ['%'.addcslashes($needle, '%_').'%'])->orderBy('surah_no')->orderBy('ayah_no');
            $rows = $q->offset(($page - 1) * 20)->limit(21)->get();
            $more = $rows->count() > 20;
            $texts = DB::table('ayat')->where(function ($w) use ($rows) {
                foreach ($rows->take(20) as $x) {
                    $w->orWhere(fn ($z) => $z->where('surah_no', $x->surah_no)->where('ayah_no', $x->ayah_no));
                }
            })->get(['surah_no', 'ayah_no', 'text_uthmani', 'text_offset'])->keyBy(fn ($a) => $a->surah_no.':'.$a->ayah_no);
            foreach ($rows->take(20) as $x) {
                $a = $texts[$x->surah_no.':'.$x->ayah_no] ?? null;
                if (! $a) {
                    continue;
                }
                $text = $a->text_offset ? mb_substr($a->text_uthmani, $a->text_offset) : $a->text_uthmani;
                $tw = preg_split('/\s+/u', $text);
                $hl = [];
                foreach ($tw as $i => $w) { // highlight the words that belong to the matched phrase
                    $nw = str_replace('ا', '', ArabicNorm::word($w));
                    if ($nw !== '' && collect($words)->contains(fn ($q) => ($qq = str_replace('ا', '', $q)) !== '' && str_contains($nw, $qq))) {
                        $hl[] = $i;
                    }
                }
                $items[] = ['s' => (int) $x->surah_no, 'a' => (int) $x->ayah_no, 'page' => (int) $x->page, 'name' => $quran->name((int) $x->surah_no), 'w' => $tw, 'hl' => $hl];
            }
        }

        return response()->json(['nav' => $nav, 'items' => $items, 'more' => $more, 'p' => $page], 200, ['X-Robots-Tag' => 'noindex']);
    }
}
