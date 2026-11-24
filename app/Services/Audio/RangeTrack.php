<?php

namespace App\Services\Audio;

use App\Models\Reciter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * UPDATE-03 W1 — background-safe playback: the whole play queue (ayat, «كرّر واحفظ» repeats, pauses, split-ayah parts)
 * as ONE continuous mp3 + a timing map. One src for the whole session ⇒ no src change, no network, no timer between
 * ayat ⇒ nothing for a backgrounded tab / locked screen to throttle (Android Chrome, installed PWA, iOS home screen).
 * ffmpeg concat demuxer (inpoint/outpoint for parts, generated silence for pauses), re-encoded to the quality's own
 * format so the result is uniform; offsets from ffprobe'd input durations (frame accurate enough for highlighting).
 * Cached per reciter + quality + queue (storage/app/audio-cache, pruned after 7 days of no use).
 */
class RangeTrack
{
    public const MAX_ITEMS = 600;

    public const MAX_MS = 90 * 60 * 1000;

    /** quality => [sample rate, bitrate] (= the library's own formats) */
    public const FORMATS = ['std' => [44100, '64k'], 'low' => [22050, '32k']];

    public static function dir(): string
    {
        $d = storage_path('app/audio-cache');
        if (! is_dir($d)) {
            @mkdir($d, 0770, true); // group/ACL access: the web PHP user writes here too
        }

        return $d;
    }

    /**
     * @param  array<int,array{a:int,from:?int,to:?int,pause:int}>  $items
     * @return array{hash:string, map:array, duration:int}
     */
    public function build(Reciter $rec, string $q, int $surah, array $items): array
    {
        if (! isset(self::FORMATS[$q]) || ! $items || count($items) > self::MAX_ITEMS) {
            throw new InvalidArgumentException('bad range request');
        }
        $rows = DB::table('ayah_audio')->where('reciter_id', $rec->id)->where('surah_no', $surah)
            ->whereIn('ayah_no', array_unique(array_map(fn ($i) => (int) $i['a'], $items)))->get()->keyBy('ayah_no');
        $clean = [];
        $total = 0;
        foreach ($items as $i) {
            $a = (int) $i['a'];
            $row = $rows[$a] ?? throw new InvalidArgumentException('ayah not in library');
            $from = isset($i['from']) && $i['from'] !== null ? max(0, (int) $i['from']) : null;
            $to = isset($i['to']) && $i['to'] !== null ? min((int) $row->duration_ms, (int) $i['to']) : null;
            $pause = max(0, min(120000, (int) ($i['pause'] ?? 0))); // UPDATE-04 W3: up to 120 s
            $clean[] = ['a' => $a, 'from' => $from, 'to' => $to, 'pause' => (int) (round($pause / 250) * 250)];
            $total += (($to ?? $row->duration_ms) - ($from ?? 0)) + $pause;
        }
        if ($total > self::MAX_MS) {
            throw new InvalidArgumentException('range too long');
        }
        $hash = sha1(json_encode([$rec->slug, $rec->verified_at, $q, $surah, $clean]));
        $mp3 = self::dir()."/$hash.mp3";
        $json = self::dir()."/$hash.json";
        if (is_file($mp3) && is_file($json)) {
            @touch($mp3); // mtime = last access → LRU eviction (UPDATE-09 W5)
            @touch($json);
            self::count('hit');

            return ['hash' => $hash] + json_decode(file_get_contents($json), true);
        }

        self::count('miss');
        if (random_int(1, 25) === 1) {
            self::enforceCap();
        }

        return Cache::lock("range-track:$hash", 120)->block(90, function () use ($q, $clean, $rows, $hash, $mp3, $json) {
            if (is_file($mp3) && is_file($json)) {
                return ['hash' => $hash] + json_decode(file_get_contents($json), true);
            }
            [$rate, $br] = self::FORMATS[$q];
            $list = [];
            $map = [];
            $pos = 0.0;
            $durCache = [];
            foreach ($clean as $k => $it) {
                $row = $rows[$it['a']];
                $path = AudioStore::path($q === 'low' ? $row->path_low : $row->path_std);
                if (! is_file($path)) {
                    throw new RuntimeException('audio file missing');
                }
                $full = (float) $row->duration_ms; // stored at import; drift corrected by the rescale below
                $start = $it['from'] ?? 0;
                $end = $it['to'] ?? $full;
                $line = "file '".str_replace("'", "'\\''", $path)."'";
                if ($it['from'] !== null) {
                    $line .= "\ninpoint ".sprintf('%.3f', $start / 1000);
                }
                if ($it['to'] !== null) {
                    $line .= "\noutpoint ".sprintf('%.3f', $end / 1000);
                }
                $list[] = $line;
                $len = max(0, $end - $start);
                $map[] = [$k, $it['a'], (int) round($pos), (int) round($pos + $len), $it['from'] ?? 0];
                $pos += $len;
                if ($it['pause'] > 0) {
                    $sil = $this->silence($q, $it['pause']);
                    $list[] = "file '".$sil."'";
                    $pos += $it['pause'];
                }
            }
            $listFile = self::dir()."/$hash.txt";
            file_put_contents($listFile, "ffconcat version 1.0\n".implode("\n", $list)."\n");
            $tmp = self::dir()."/$hash.part.mp3";
            $cmd = sprintf('ffmpeg -nostdin -v error -y -f concat -safe 0 -i %s -vn -ac 1 -ar %d -c:a libmp3lame -b:a %s -write_xing 1 %s 2>&1',
                escapeshellarg($listFile), $rate, $br, escapeshellarg($tmp));
            exec($cmd, $out, $rc);
            @unlink($listFile);
            if ($rc !== 0 || ! is_file($tmp) || filesize($tmp) < 1000) {
                @unlink($tmp);
                throw new RuntimeException('ffmpeg failed: '.mb_substr(implode(' ', $out), 0, 200));
            }
            rename($tmp, $mp3);
            // per-segment mp3 padding makes the summed inputs drift from the real output (~35 ms / segment):
            // rescale the map to the encoded file's real duration so highlighting stays in sync on long ranges
            $real = $this->probeMs($mp3);
            $k = $real && $pos > 0 ? $real / $pos : 1.0;
            $map = array_map(fn ($m) => [$m[0], $m[1], (int) round($m[2] * $k), (int) round($m[3] * $k), $m[4]], $map);
            $meta = ['map' => $map, 'duration' => (int) round($real ?: $pos)];
            file_put_contents($json, json_encode($meta));

            return ['hash' => $hash] + $meta;
        });
    }

    private function probeMs(string $path): ?float
    {
        $o = @shell_exec('ffprobe -v error -show_entries format=duration -of csv=p=0 '.escapeshellarg($path).' 2>/dev/null');

        return is_numeric(trim((string) $o)) ? (float) trim($o) * 1000 : null;
    }

    /** Silent mp3 of $ms in the quality's format (generated once). */
    public function silence(string $q, int $ms): string
    {
        [$rate, $br] = self::FORMATS[$q];
        $f = self::dir()."/silence-$q-$ms.mp3";
        if (! is_file($f)) {
            exec(sprintf('ffmpeg -nostdin -v error -y -f lavfi -i anullsrc=r=%d:cl=mono -t %.3f -c:a libmp3lame -b:a %s %s 2>&1', $rate, $ms / 1000, $br, escapeshellarg($f)), $o, $rc);
            if ($rc !== 0) {
                throw new RuntimeException('silence generation failed');
            }
        }

        return $f;
    }

    // ------------------------------------------------------------------ UPDATE-09 W5: cap + LRU + counters

    private static function count(string $k): void
    {
        try {
            Cache::increment('audio-cache:'.$k.':'.now()->format('Y-m-d'));
        } catch (\Throwable $e) {
            // counters never block playback
        }
    }

    /** cap in bytes (owner setting audio_cache_cap_mb, default 2048) */
    public static function cap(): int
    {
        return max(64, (int) app(\App\Services\Settings::class)->get('audio_cache_cap_mb', 2048)) * 1048576;
    }

    /** ['files' => n tracks, 'bytes' => total, 'oldest' => ts|null] */
    public static function stats(): array
    {
        $n = 0;
        $b = 0;
        $old = null;
        foreach (glob(self::dir().'/*.{mp3,json}', GLOB_BRACE) ?: [] as $f) {
            $b += (int) @filesize($f);
            if (str_ends_with($f, '.mp3')) {
                $n++;
                $m = (int) @filemtime($f);
                $old = $old === null ? $m : min($old, $m);
            }
        }

        return ['files' => $n, 'bytes' => $b, 'oldest' => $old];
    }

    /** Evict least-recently-used tracks (mp3 + json together) until the cache is under the cap. Returns the number evicted. */
    public static function enforceCap(?int $cap = null, ?string $dir = null): int
    {
        $cap ??= self::cap();
        $tracks = [];
        $total = 0;
        foreach (glob(($dir ?? self::dir()).'/*.mp3') ?: [] as $f) {
            if (str_starts_with(basename($f), 'silence-')) {
                continue;
            }
            $j = substr($f, 0, -4).'.json';
            $sz = (int) @filesize($f) + (int) @filesize($j);
            $tracks[] = [(int) @filemtime($f), $f, $j, $sz];
            $total += $sz;
        }
        if ($total <= $cap) {
            return 0;
        }
        usort($tracks, fn ($a, $b) => $a[0] <=> $b[0]);
        $n = 0;
        foreach ($tracks as [$m, $f, $j, $sz]) {
            if ($total <= $cap * 0.9) { // leave 10 % head-room so it does not evict on every build
                break;
            }
            @unlink($f);
            @unlink($j);
            $total -= $sz;
            $n++;
        }

        return $n;
    }

    /** nightly: age prune + cap; the result is kept for the owner usage page */
    public static function nightly(): array
    {
        $aged = self::prune();
        $evicted = self::enforceCap();
        $res = ['at' => now()->toIso8601String(), 'aged' => $aged, 'evicted' => $evicted] + self::stats();
        app(\App\Services\Settings::class)->set('audio_cache_last', $res);

        return $res;
    }

    /** hits / misses of the last N days */
    public static function counters(int $days = 7): array
    {
        $h = 0;
        $m = 0;
        for ($i = 0; $i < $days; $i++) {
            $d = now()->subDays($i)->format('Y-m-d');
            $h += (int) Cache::get("audio-cache:hit:$d", 0);
            $m += (int) Cache::get("audio-cache:miss:$d", 0);
        }

        return ['hit' => $h, 'miss' => $m];
    }

    /** Remove cached tracks not used for 7 days (scheduled daily). */
    public static function prune(int $days = 7): int
    {
        $n = 0;
        foreach (glob(self::dir().'/*.{mp3,json}', GLOB_BRACE) ?: [] as $f) {
            if (! str_starts_with(basename($f), 'silence-') && filemtime($f) < time() - $days * 86400) {
                @unlink($f);
                $n++;
            }
        }

        return $n;
    }
}
