<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** UPDATE-06 W1: the Quran pack manifest + the compact text of all 604 pages (read from the imported table, never typed). */
class QuranPackController extends Controller
{
    public function manifest()
    {
        $files = Cache::rememberForever('quran-pack:manifest:'.config('quran-pack.version'), function () {
            return array_map(function ($u) {
                $path = public_path(ltrim($u, '/'));

                return ['url' => $u, 'bytes' => is_file($path) ? filesize($path) : strlen(gzencode($this->textJson(), 6))];
            }, config('quran-pack.files'));
        });

        return response()->json(['version' => config('quran-pack.version'), 'files' => $files, 'bytes' => array_sum(array_column($files, 'bytes'))], 200, ['Cache-Control' => 'public, max-age=3600']);
    }

    public function text(string $v)
    {
        abort_unless($v === config('quran-pack.version'), 404);

        return response($this->textJson(), 200, ['Content-Type' => 'application/json', 'Cache-Control' => 'public, max-age=31536000, immutable']);
    }

    /** {"p":{"1":[[s,a,juz,hizbQuarter,"text"],…],…}} — the text exactly as displayed (Tanzil, basmala offset applied). */
    private function textJson(): string
    {
        return Cache::rememberForever('quran-pack:text:'.config('quran-pack.version'), function () {
            $pages = [];
            foreach (DB::table('ayat')->orderBy('id')->get(['surah_no', 'ayah_no', 'page', 'juz', 'hizb_quarter', 'text_uthmani', 'text_offset']) as $a) {
                $pages[(int) $a->page][] = [(int) $a->surah_no, (int) $a->ayah_no, (int) $a->juz, (int) $a->hizb_quarter, $a->text_offset ? mb_substr($a->text_uthmani, $a->text_offset) : $a->text_uthmani];
            }

            return json_encode(['v' => config('quran-pack.version'), 'p' => $pages], JSON_UNESCAPED_UNICODE);
        });
    }
}
