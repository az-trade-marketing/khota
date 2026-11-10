<?php

namespace App\Services\Quran;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Cached read-only Quran metadata (never text generation — text only comes from the `ayat` table). */
class QuranRepo
{
    private array $surahs = [];

    private array $wc = [];

    public function surahs(): array
    {
        if ($this->surahs) {
            return $this->surahs;
        }

        return $this->surahs = Cache::rememberForever('quran:surahs:v1:'.app(\App\Services\Settings::class)->get('quran_text_sha256'), function () {
            return DB::table('surahs')->orderBy('id')->get()->keyBy('id')->map(fn ($s) => (array) $s)->all();
        });
    }

    public function surah(int $n): ?array
    {
        return $this->surahs()[$n] ?? null;
    }

    public function name(int $n): string
    {
        return $this->surah($n)['name_ar'] ?? '';
    }

    public function ayatCount(int $n): int
    {
        return (int) ($this->surah($n)['ayat_count'] ?? 0);
    }

    /** ayah_no => word count for one surah. */
    public function wordCounts(int $surah): array
    {
        if (isset($this->wc[$surah])) {
            return $this->wc[$surah];
        }

        return $this->wc[$surah] = Cache::rememberForever("quran:wc:$surah:".app(\App\Services\Settings::class)->get('quran_text_sha256'), fn () => DB::table('ayat')->where('surah_no', $surah)->orderBy('ayah_no')->pluck('word_count', 'ayah_no')->map(fn ($v) => (int) $v)->all());
    }

    public function wordCount(int $surah, int $ayah): int
    {
        return (int) ($this->wordCounts($surah)[$ayah] ?? 1);
    }

    /** Surah numbers in a juz (surahs whose ayat touch the juz). */
    public function surahsInJuz(int $juz): array
    {
        return Cache::rememberForever("quran:juz:$juz", fn () => DB::table('ayat')->where('juz', $juz)->distinct()->orderBy('surah_no')->pluck('surah_no')->map(fn ($v) => (int) $v)->all());
    }
}
