<?php

namespace App\Services\Audio;

use App\Models\Reciter;
use App\Services\Quran\QuranImporter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

/**
 * UPDATE-01 W3-A: every ayah of every reciter must be playable.
 * Checks per ayah × quality: file exists, size > 0, ffprobe decodes (duration), duration ±5 % of the SOURCE, sha256 (std) = stored.
 * --repair: re-download (same EveryAyah folder, then the other candidate folders of the SAME reciter) + re-transcode only broken ones.
 */
class AudioVerifier
{
    /** AUDIO.md §9 candidate folders (first = imported one). */
    public const FOLDERS = [
        'husary' => ['Husary_64kbps', 'Husary_128kbps'],
        'abdulbasit-murattal' => ['Abdul_Basit_Murattal_64kbps', 'Abdul_Basit_Murattal_192kbps'],
        'abdulbasit-mujawwad' => ['Abdul_Basit_Mujawwad_128kbps'],
        'shatri' => ['Abu_Bakr_Ash-Shaatree_128kbps', 'Abu_Bakr_Ash-Shaatree_64kbps'],
        'afasy' => ['Alafasy_128kbps', 'Alafasy_64kbps'],
        'minshawy-murattal' => ['Minshawy_Murattal_128kbps'], // UPDATE-08 W1
        'ajmi' => ['ahmed_ibn_ali_al_ajamy_128kbps', 'Ahmed_ibn_Ali_al-Ajamy_128kbps_ketaballah.net', 'Ahmed_ibn_Ali_al-Ajamy_64kbps_QuranExplorer.Com'],
    ];

    public array $log = [];

    /** No ayah recitation is shorter than this (shortest ayat like «طه» are ≈ 1 s). */
    public const MIN_MS = 500;

    public static function srcDir(string $slug): string
    {
        return rtrim((string) config('khota.audio_src'), '/')."/$slug/files";
    }

    /** CBR source duration from size and the folder's bitrate (EveryAyah packs are CBR). */
    public static function srcDurationMs(string $file, string $folder): ?int
    {
        if (! is_file($file) || ! preg_match('/(\d+)kbps/', $folder, $m)) {
            return null;
        }

        return (int) round(filesize($file) * 8 / ((int) $m[1] * 1000) * 1000);
    }

    /** Real duration by decoding the whole file (slow; only used to confirm a mismatch). */
    public static function decodeMs(string $file): ?int
    {
        $p = new Process([config('khota.ffmpeg'), '-v', 'error', '-i', $file, '-f', 'null', '-', '-stats']);
        $p->setTimeout(120);
        $p->run();
        preg_match_all('/time=(\d+):(\d+):([\d.]+)/', $p->getErrorOutput(), $m, PREG_SET_ORDER);
        if (! $p->isSuccessful() || ! $m) {
            return null;
        }
        $t = end($m);

        return (int) round(((int) $t[1] * 3600 + (int) $t[2] * 60 + (float) $t[3]) * 1000);
    }

    /** ffprobe many files in parallel → path => duration ms (null = does not decode). */
    public static function probe(array $files, int $n = 4): array
    {
        $out = [];
        $queue = array_values($files);
        $run = [];
        while ($queue || $run) {
            while ($queue && count($run) < $n) {
                $f = array_shift($queue);
                $p = new Process([config('khota.ffprobe'), '-v', 'error', '-show_entries', 'format=duration', '-of', 'default=nw=1:nk=1', $f]);
                $p->setTimeout(60);
                $p->start();
                $run[] = [$p, $f];
            }
            foreach ($run as $i => [$p, $f]) {
                if (! $p->isRunning()) {
                    $d = trim($p->getOutput());
                    $out[$f] = $p->isSuccessful() && is_numeric($d) && (float) $d > 0 && trim($p->getErrorOutput()) === '' ? (int) round((float) $d * 1000) : null;
                    unset($run[$i]);
                }
            }
            usleep(5000);
        }

        return $out;
    }

    /** @return array{ok:int, total:int, broken:array} */
    public function verify(Reciter $r, ?callable $progress = null): array
    {
        $root = AudioStore::root();
        $folder = self::FOLDERS[$r->slug][0] ?? basename(rtrim((string) $r->source_url, '/'));
        $rows = DB::table('ayah_audio')->where('reciter_id', $r->id)->get()->keyBy(fn ($x) => $x->surah_no.':'.$x->ayah_no);
        $broken = [];
        $files = [];
        foreach (QuranImporter::SURAH_COUNTS as $i => $n) {
            for ($a = 1; $a <= $n; $a++) {
                $k = ($i + 1).":$a";
                $row = $rows->get($k);
                if (! $row) {
                    $broken[$k] = 'missing row';

                    continue;
                }
                foreach (['std' => $row->path_std, 'low' => $row->path_low] as $q => $rel) {
                    $f = "$root/$rel";
                    if (! is_file($f) || filesize($f) === 0) {
                        $broken[$k] = "$q missing/empty";
                    } else {
                        $files[] = $f;
                    }
                }
            }
        }
        $dur = self::probe($files);
        $done = 0;
        foreach ($rows as $k => $row) {
            if (isset($broken[$k])) {
                continue;
            }
            $std = "$root/{$row->path_std}";
            $low = "$root/{$row->path_low}";
            $src = self::srcDir($r->slug).'/'.sprintf('%03d%03d.mp3', $row->surah_no, $row->ayah_no);
            // source duration: size-based estimate per candidate folder; on mismatch confirm with ffprobe on the source itself
            $cands = array_filter(array_map(fn ($fo) => self::srcDurationMs($src, $fo), self::FOLDERS[$r->slug] ?? [$folder])) ?: [(int) $row->duration_ms];
            foreach (['std' => $std, 'low' => $low] as $q => $f) {
                $d = $dur[$f] ?? null;
                if ($d === null) {
                    $broken[$k] = "$q does not decode";
                } elseif ($d < self::MIN_MS) {
                    $broken[$k] = "$q implausibly short ($d ms)";
                } elseif (! collect($cands)->contains(fn ($c) => abs($d - $c) <= 0.05 * $c + 60)) {
                    $real = is_file($src) ? (self::probe([$src])[$src] ?? null) : null;
                    if ($real !== null && abs($d - $real) > 0.05 * $real + 60) {
                        // header-based estimates are wrong for VBR / mislabelled-bitrate sources: decode fully for the truth
                        $real = self::decodeMs($src) ?? $real;
                    }
                    if ($real === null || abs($d - $real) > 0.05 * $real + 60) {
                        $broken[$k] = "$q duration $d ms vs source ".($real ?? 'n/a').' ms';
                    }
                }
            }
            if (! isset($broken[$k]) && hash_file('sha256', $std) !== $row->sha256) {
                $broken[$k] = 'sha256 mismatch';
            }
            if ($progress && (++$done % 1000 === 0)) {
                $progress($done);
            }
        }
        $ok = 6236 - count($broken);
        $r->forceFill(['verified_pct' => round($ok / 62.36, 2), 'broken' => $broken ?: null, 'verified_at' => now()])->save();
        Cache::forget('audio:available');

        return ['ok' => $ok, 'total' => 6236, 'broken' => $broken];
    }

    /** Re-download + re-transcode only the broken ayat, then re-verify. */
    public function repair(Reciter $r, array $broken): array
    {
        $root = AudioStore::root();
        $dir = self::srcDir($r->slug);
        @mkdir($dir, 0775, true);
        $gain = (float) (($r->import_report ?? [])['gain_db'] ?? 0);
        $af = sprintf('volume=%.2fdB,alimiter=limit=0.84:level=false', $gain);
        foreach (array_keys($broken) as $k) {
            [$s, $a] = array_map('intval', explode(':', $k));
            $name = sprintf('%03d%03d.mp3', $s, $a);
            $fixed = false;
            foreach (self::FOLDERS[$r->slug] ?? [] as $i => $folder) {
                $tmp = "$dir/.repair-$name";
                $c = new Process(['curl', '-sf', '--retry', '3', '--retry-delay', '2', '-o', $tmp, "https://everyayah.com/data/$folder/$name"]);
                $c->setTimeout(120);
                $c->run();
                usleep(250000);
                $pd = is_file($tmp) && filesize($tmp) > 0 ? (self::probe([$tmp])[$tmp] ?? null) : null;
                if (! $c->isSuccessful() || $pd === null || $pd < self::MIN_MS) {
                    @unlink($tmp);
                    $this->log[] = "$k: $folder unusable";

                    continue;
                }
                rename($tmp, "$dir/$name");
                $std = "$root/{$r->slug}/std/$name";
                $low = "$root/{$r->slug}/low/$name";
                @mkdir(dirname($std), 0775, true);
                @mkdir(dirname($low), 0775, true);
                $p = new Process([config('khota.ffmpeg'), '-hide_banner', '-loglevel', 'error', '-y', '-i', "$dir/$name", '-map_metadata', '-1', '-vn',
                    '-af', $af, '-ac', '1', '-ar', '44100', '-b:a', '64k', '-id3v2_version', '0', $std,
                    '-af', $af, '-ac', '1', '-ar', '22050', '-b:a', '32k', '-id3v2_version', '0', $low]);
                $p->setTimeout(300);
                $p->run();
                if (! $p->isSuccessful()) {
                    $this->log[] = "$k: transcode failed";

                    continue;
                }
                DB::table('ayah_audio')->updateOrInsert(['reciter_id' => $r->id, 'surah_no' => $s, 'ayah_no' => $a], [
                    'path_low' => "{$r->slug}/low/$name", 'path_std' => "{$r->slug}/std/$name", 'duration_ms' => AudioImporter::cbrDurationMs($std, 64000),
                    'bytes_low' => filesize($low), 'bytes_std' => filesize($std), 'sha256' => hash_file('sha256', $std), 'updated_at' => now(), 'created_at' => now(),
                ]);
                $this->log[] = "$k: repaired from $folder".($i > 0 ? ' (alternate folder of the same reciter)' : '');
                $fixed = true;
                break;
            }
            if (! $fixed) {
                $this->log[] = "$k: NOT repaired";
            }
        }
        $r->forceFill(['ayat_available' => DB::table('ayah_audio')->where('reciter_id', $r->id)->count()])->save();

        return $this->verify($r);
    }
}
