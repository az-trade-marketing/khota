<?php

namespace App\Services\Audio;

use App\Models\Reciter;
use App\Services\Quran\QuranImporter;
use App\Services\Settings;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * `quran:audio-import` (AUDIO.md §3): per-ayah files → mono mp3 32 kbps (22.05 kHz) + 64 kbps (44.1 kHz), loudness -16 LUFS (pack level),
 * metadata stripped; durations + sha256; optional word timings (quran-align or [word,start,end]) validated per ayah.
 * Resumable: existing outputs are kept.
 */
class AudioImporter
{
    public array $report = ['missing' => [], 'timings_dropped' => [], 'errors' => []];

    /** @return array<string,string> "s:a" => source path */
    public static function scan(string $dir): array
    {
        $out = [];
        foreach (glob(rtrim($dir, '/').'/*.mp3') ?: [] as $f) {
            $b = basename($f, '.mp3');
            if (preg_match('/^(\d{3})(\d{3})$/', $b, $m) || preg_match('/^(\d{1,3})_(\d{1,3})$/', $b, $m)) {
                $s = (int) $m[1];
                $a = (int) $m[2];
                if ($s >= 1 && $s <= 114 && $a >= 1 && $a <= QuranImporter::SURAH_COUNTS[$s - 1] && filesize($f) > 0) {
                    $out["$s:$a"] = $f;
                }
            }
        }

        return $out;
    }

    public function import(string $slug, string $dir, array $opt, ?callable $progress = null): Reciter
    {
        $files = self::scan($dir);
        foreach (QuranImporter::SURAH_COUNTS as $i => $n) {
            for ($a = 1; $a <= $n; $a++) {
                if (! isset($files[($i + 1).":$a"])) {
                    $this->report['missing'][] = ($i + 1).":$a";
                }
            }
        }
        if ($this->report['missing'] && empty($opt['allow_partial'])) {
            throw new RuntimeException(count($this->report['missing']).' ayat missing (use --allow-partial)');
        }
        $size = array_sum(array_map('filesize', $files));
        $root = AudioStore::root();
        @mkdir("$root/$slug/low", 0775, true);
        @mkdir("$root/$slug/std", 0775, true);
        if (disk_free_space($root) < 3 * $size) {
            throw new RuntimeException('not enough disk space (need 3× the pack size free)');
        }
        $decided = Reciter::DECIDED[$slug] ?? null;
        $reciter = Reciter::updateOrCreate(['slug' => $slug], [
            'name_ar' => $opt['name'] ?? $decided[0] ?? $slug, 'style' => $opt['style'] ?? $decided[1] ?? 'murattal',
            'source_name' => $opt['source_name'] ?? 'EveryAyah.com', 'source_url' => $opt['source'] ?? null,
            'license_note' => $opt['license'] ?? null, 'sort' => $decided[3] ?? 50,
        ]);

        // ---- transcode (parallel pool). Loudness: pack-level EBU R128 measured on a sample → one fixed gain to -16 LUFS
        // + a -1.5 dBTP limiter (per-file single-pass loudnorm resamples to 192 kHz and was ~40× slower; DECISIONS D024).
        $ff = config('khota.ffmpeg');
        $gain = $opt['gain'] ?? $this->measureGain(array_values($files));
        $af = sprintf('volume=%.2fdB,alimiter=limit=0.84:level=false', $gain);
        $this->report['gain_db'] = round($gain, 2);
        $jobs = [];
        foreach ($files as $k => $src) {
            [$s, $a] = explode(':', $k);
            $name = sprintf('%03d%03d.mp3', $s, $a);
            $std = "$root/$slug/std/$name";
            $low = "$root/$slug/low/$name";
            if (is_file($std) && filesize($std) > 0 && is_file($low) && filesize($low) > 0) {
                continue;
            }
            $jobs[] = [[$ff, '-hide_banner', '-loglevel', 'error', '-y', '-i', $src, '-map_metadata', '-1', '-vn',
                '-af', $af, '-ac', '1', '-ar', '44100', '-b:a', '64k', '-id3v2_version', '0', $std.'.part.mp3',
                '-af', $af, '-ac', '1', '-ar', '22050', '-b:a', '32k', '-id3v2_version', '0', $low.'.part.mp3'], [$std, $low]];
        }
        $this->pool($jobs, (int) ($opt['parallel'] ?? 3), $progress);

        // ---- rows + durations
        $wcs = DB::table('ayat')->get(['surah_no', 'ayah_no', 'word_count'])->mapWithKeys(fn ($r) => [$r->surah_no.':'.$r->ayah_no => (int) $r->word_count])->all();
        $timings = ! empty($opt['timings']) && is_file($opt['timings']) ? self::loadTimings($opt['timings']) : [];
        $rows = [];
        $wordRows = [];
        $bytes = 0;
        foreach ($files as $k => $src) {
            [$s, $a] = array_map('intval', explode(':', $k));
            $name = sprintf('%03d%03d.mp3', $s, $a);
            $low = "$root/$slug/low/$name";
            $std = "$root/$slug/std/$name";
            if (! is_file($low) || ! is_file($std)) {
                $this->report['errors'][] = "$k transcode failed";

                continue;
            }
            $dur = self::cbrDurationMs($std, 64000);
            $bytes += filesize($low) + filesize($std);
            $rows[] = ['reciter_id' => $reciter->id, 'surah_no' => $s, 'ayah_no' => $a, 'path_low' => "$slug/low/$name", 'path_std' => "$slug/std/$name",
                'duration_ms' => $dur, 'bytes_low' => filesize($low), 'bytes_std' => filesize($std), 'sha256' => hash_file('sha256', $std),
                'created_at' => now(), 'updated_at' => now()];
            if (isset($timings[$k])) {
                $t = self::validateTimings($timings[$k], $wcs[$k] ?? 0, $dur);
                if ($t === null) {
                    $this->report['timings_dropped'][] = $k;
                } else {
                    $wordRows[] = ['reciter_id' => $reciter->id, 'surah_no' => $s, 'ayah_no' => $a, 'timings' => json_encode($t)];
                }
            }
        }
        DB::transaction(function () use ($reciter, $rows, $wordRows) {
            DB::table('ayah_audio')->where('reciter_id', $reciter->id)->delete();
            DB::table('ayah_audio_words')->where('reciter_id', $reciter->id)->delete();
            foreach (array_chunk($rows, 500) as $c) {
                DB::table('ayah_audio')->insert($c);
            }
            foreach (array_chunk($wordRows, 500) as $c) {
                DB::table('ayah_audio_words')->insert($c);
            }
        });
        $first = ! Reciter::where('active', true)->where('id', '!=', $reciter->id)->exists();
        $reciter->forceFill([
            'ayat_available' => count($rows), 'bytes' => $bytes, 'has_word_timings' => count($wordRows) > 0.9 * max(1, count($rows)),
            'includes_basmala' => (bool) ($opt['includes_basmala'] ?? false), 'imported_at' => now(), 'active' => true,
            'is_default' => $reciter->is_default || ($slug === (string) app(Settings::class)->get('default_reciter', 'husary')) || $first,
            'import_report' => ['missing' => count($this->report['missing']), 'missing_sample' => array_slice($this->report['missing'], 0, 20),
                'timings' => count($wordRows), 'timings_dropped' => count($this->report['timings_dropped']), 'timings_dropped_sample' => array_slice($this->report['timings_dropped'], 0, 30),
                'errors' => array_slice($this->report['errors'], 0, 30), 'gain_db' => $this->report['gain_db'] ?? null, 'at' => now()->toIso8601String()],
        ])->save();
        if ($reciter->is_default) {
            Reciter::where('id', '!=', $reciter->id)->update(['is_default' => false]);
        }

        return $reciter;
    }

    private function pool(array $jobs, int $n, ?callable $progress): void
    {
        $running = [];
        $done = 0;
        $total = count($jobs);
        while ($jobs || $running) {
            while ($jobs && count($running) < $n) {
                [$cmd, $outs] = array_shift($jobs);
                $p = new Process($cmd);
                $p->setTimeout(300);
                $p->start();
                $running[] = [$p, $outs];
            }
            foreach ($running as $i => [$p, $outs]) {
                if ($p->isRunning()) {
                    continue;
                }
                foreach ($outs as $out) {
                    if ($p->isSuccessful() && is_file($out.'.part.mp3') && filesize($out.'.part.mp3') > 0) {
                        rename($out.'.part.mp3', $out);
                    } else {
                        $this->report['errors'][] = basename($out).': '.trim(mb_substr($p->getErrorOutput(), 0, 200));
                        @unlink($out.'.part.mp3');
                    }
                }
                unset($running[$i]);
                $done++;
                if ($progress && $done % 500 === 0) {
                    $progress($done, $total);
                }
            }
            usleep(20000);
        }
    }

    /** Average integrated loudness (EBU R128) of up to 30 evenly spaced files → gain to -16 LUFS (clamped ±20 dB). */
    public function measureGain(array $files): float
    {
        if (! $files) {
            return 0.0;
        }
        $step = max(1, intdiv(count($files), 30));
        $vals = [];
        for ($i = 0; $i < count($files); $i += $step) {
            $p = new Process([config('khota.ffmpeg'), '-hide_banner', '-nostats', '-i', $files[$i], '-af', 'ebur128', '-f', 'null', '-']);
            $p->setTimeout(120);
            $p->run();
            if (preg_match_all('/I:\s+(-?[\d.]+) LUFS/', $p->getErrorOutput(), $m) && $m[1]) {
                $v = (float) end($m[1]);
                if ($v > -70) {
                    $vals[] = $v;
                }
            }
        }

        return $vals ? max(-20.0, min(20.0, -16.0 - array_sum($vals) / count($vals))) : 0.0;
    }

    /** Our std files are CBR 64 kbps mono (Xing header frame ≈ 26 ms): duration = (bytes − first frame) × 8 / bitrate. ±1 frame. */
    public static function cbrDurationMs(string $file, int $bps): int
    {
        $bytes = max(0, filesize($file) - 209);

        return (int) round($bytes * 8 / $bps * 1000);
    }

    public static function durationMs(string $file): int
    {
        $p = new Process([config('khota.ffprobe'), '-v', 'error', '-show_entries', 'format=duration', '-of', 'default=nw=1:nk=1', $file]);
        $p->run();

        return (int) round(((float) trim($p->getOutput())) * 1000);
    }

    /** "s:a" => list of [word_no, start, end] (1-based words). Accepts quran-align or simple triples. */
    public static function loadTimings(string $file): array
    {
        $d = json_decode(file_get_contents($file), true);
        $out = [];
        foreach ($d as $k => $row) {
            if (isset($row['surah'], $row['ayah'], $row['segments'])) {
                $t = [];
                foreach ($row['segments'] as $seg) {
                    if (count($seg) === 4) { // quran-align: [tok_start, tok_end_excl, start, end] over plain tokens (DECISIONS D023)
                        for ($w = $seg[0]; $w < $seg[1]; $w++) {
                            $t[] = [$w + 1, (int) $seg[2], (int) $seg[3]];
                        }
                    } elseif (count($seg) === 3) {
                        $t[] = [(int) $seg[0], (int) $seg[1], (int) $seg[2]];
                    }
                }
                $out[$row['surah'].':'.$row['ayah']] = $t;
            } elseif (is_string($k) && is_array($row)) {
                $out[$k] = array_map(fn ($x) => [(int) $x[0], (int) $x[1], (int) $x[2]], $row);
            }
        }

        return $out;
    }

    /** Indices inside the ayah, times non-decreasing and inside the duration, ≥ 80 % of words covered; else null. Never interpolates. */
    public static function validateTimings(array $t, int $words, int $durationMs): ?array
    {
        if ($words < 1 || ! $t) {
            return null;
        }
        $prev = 0;
        $seen = [];
        foreach ($t as [$w, $s, $e]) {
            if ($w < 1 || $w > $words || $s < 0 || $e < $s || $s < $prev || $e > $durationMs + 150) {
                return null;
            }
            $prev = $s;
            $seen[$w] = true;
        }

        return count($seen) / $words >= 0.8 ? array_values($t) : null;
    }
}
