<?php

namespace App\Services\Audio;

use App\Support\Ar;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * UPDATE-09 W5: how big is a download? Exact bytes of the files WE serve (per-ayah mp3, mono 32 kbps «low» / 64 kbps «std»),
 * measured on disk by `khota:audio-sizes` and stored in `audio_sizes` (quran / juz / surah per reciter × quality).
 */
class AudioSizes
{
    /** Re-measure everything (stat every file; the stored per-ayah bytes are corrected if a file changed). */
    public function measure(?callable $progress = null): array
    {
        $juz = DB::table('ayat')->pluck('juz', DB::raw("CONCAT(surah_no, ':', ayah_no)"))->all();
        $out = ['files' => 0, 'fixed' => 0, 'missing' => 0];
        foreach (DB::table('reciters')->orderBy('id')->get() as $rec) {
            $acc = [];
            DB::table('ayah_audio')->where('reciter_id', $rec->id)->orderBy('id')->chunk(1000, function ($rows) use (&$acc, &$out, $juz, $rec) {
                foreach ($rows as $r) {
                    foreach (['low' => ['path_low', 'bytes_low'], 'std' => ['path_std', 'bytes_std']] as $q => [$pc, $bc]) {
                        $f = AudioStore::path((string) $r->{$pc});
                        $b = is_file($f) ? (int) filesize($f) : null;
                        if ($b === null) {
                            $out['missing']++;
                            $b = (int) $r->{$bc};
                        } elseif ($b !== (int) $r->{$bc}) {
                            DB::table('ayah_audio')->where('id', $r->id)->update([$bc => $b]);
                            $out['fixed']++;
                        }
                        $out['files']++;
                        $j = (int) ($juz[$r->surah_no.':'.$r->ayah_no] ?? 0);
                        foreach ([['quran', 0], ['juz', $j], ['surah', (int) $r->surah_no]] as [$sc, $no]) {
                            $k = "$q|$sc|$no";
                            $acc[$k] = [($acc[$k][0] ?? 0) + 1, ($acc[$k][1] ?? 0) + $b];
                        }
                    }
                }
            });
            foreach ($acc as $k => [$n, $b]) {
                [$q, $sc, $no] = explode('|', $k);
                DB::table('audio_sizes')->updateOrInsert(['reciter_id' => $rec->id, 'quality' => $q, 'scope' => $sc, 'scope_no' => (int) $no],
                    ['files' => $n, 'bytes' => $b, 'measured_at' => now()]);
            }
            $progress && $progress($rec->slug);
        }
        Cache::forget('audio-sizes:v1');

        return $out;
    }

    /** [scope|no => [slug => [low, std] bytes]] — cached; small (7 reciters × 145 scopes × 2). */
    public function all(): array
    {
        return Cache::remember('audio-sizes:v1', 3600, function () {
            $slugs = DB::table('reciters')->pluck('slug', 'id');
            $out = [];
            foreach (DB::table('audio_sizes')->get() as $r) {
                $out[$r->scope.'|'.$r->scope_no][$slugs[$r->reciter_id] ?? $r->reciter_id][$r->quality === 'low' ? 0 : 1] = (int) $r->bytes;
            }

            return $out;
        });
    }

    /** for a set of (surah, from, to) ranges: [slug => [low, std]] (whole surahs exact; partial surahs pro-rated by ayah bytes) */
    public function forRanges(array $ranges): array
    {
        $out = [];
        foreach ($ranges as $r) {
            $q = DB::table('ayah_audio')->join('reciters', 'reciters.id', '=', 'ayah_audio.reciter_id')
                ->where('surah_no', (int) $r['surah'])->whereBetween('ayah_no', [(int) $r['from'], (int) $r['to']])
                ->groupBy('reciters.slug')->selectRaw('reciters.slug s, SUM(bytes_low) l, SUM(bytes_std) d')->get();
            foreach ($q as $x) {
                $out[$x->s] = [($out[$x->s][0] ?? 0) + (int) $x->l, ($out[$x->s][1] ?? 0) + (int) $x->d];
            }
        }

        return $out;
    }

    public static function mb(int $bytes): string
    {
        $m = $bytes / 1048576;

        return Ar::num($m >= 10 ? round($m) : round($m, 1), $m >= 10 ? 0 : 1).' م.ب';
    }
}
