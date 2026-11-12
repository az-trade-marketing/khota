<?php

use App\Services\Asr\ArabicNorm;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * UPDATE-05-ADD1 «ابحث في المصحف»: a derived, normalised search index (the imported Quran tables stay untouched).
 * norm = the ayah's words (from ayah_words) normalised like the ASR alignment, separated by single spaces, padded with spaces.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ayah_search')) {
            Schema::create('ayah_search', function (Blueprint $t) {
                $t->unsignedSmallInteger('surah_no');
                $t->unsignedSmallInteger('ayah_no');
                $t->unsignedSmallInteger('page');
                $t->text('norm');
                $t->primary(['surah_no', 'ayah_no']);
                $t->index('page');
            });
        }
        if (DB::table('ayah_search')->count() === 0 && DB::table('ayat')->count() > 0) {
            $pages = DB::table('ayat')->get(['surah_no', 'ayah_no', 'page'])->keyBy(fn ($a) => $a->surah_no.':'.$a->ayah_no);
            $rows = [];
            foreach (DB::table('ayah_words')->orderBy('surah_no')->orderBy('ayah_no')->orderBy('word_no')->cursor() as $w) {
                $k = $w->surah_no.':'.$w->ayah_no;
                $rows[$k] ??= ['surah_no' => $w->surah_no, 'ayah_no' => $w->ayah_no, 'page' => (int) ($pages[$k]->page ?? 0), 'w' => []];
                $n = ArabicNorm::word($w->text);
                if ($n !== '') {
                    $rows[$k]['w'][] = $n;
                }
            }
            foreach (array_chunk(array_values($rows), 500) as $chunk) {
                DB::table('ayah_search')->insert(array_map(fn ($r) => ['surah_no' => $r['surah_no'], 'ayah_no' => $r['ayah_no'], 'page' => $r['page'], 'norm' => ' '.implode(' ', $r['w']).' '], $chunk));
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ayah_search');
    }
};
