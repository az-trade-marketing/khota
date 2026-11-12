<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** UPDATE-02 W3 «استهلاك السيرفر»: disk, audio library, recordings per group, active users per group, requests per day. */
class Usage
{
    public const ALERT_PCT = 80;

    /** Recordings stored for a group = recordings recorded in it (+ legacy rows of its children without a group). */
    public static function groupStorageBytes(int $gid): int
    {
        return (int) DB::table('home_recordings')->where('file_path', '!=', '')
            ->where(fn ($q) => $q->where('group_id', $gid)->orWhere(fn ($w) => $w->whereNull('group_id')
                ->whereIn('child_id', DB::table('child_group')->where('group_id', $gid)->select('child_id'))))
            ->sum('size_bytes');
    }

    public static function disk(): array
    {
        $path = storage_path();
        $total = (float) @disk_total_space($path);
        $free = (float) @disk_free_space($path);
        $used = max(0, $total - $free);

        return ['total' => $total, 'free' => $free, 'used' => $used, 'pct' => $total > 0 ? round($used / $total * 100, 1) : 0];
    }

    /** Size of a directory tree (du), cached 1 h — the audio library is tens of GB. */
    public static function dirBytes(string $dir): int
    {
        return (int) Cache::remember('usage:du:'.md5($dir), 3600, function () use ($dir) {
            if (! is_dir($dir)) {
                return 0;
            }
            $out = @shell_exec('du -sb '.escapeshellarg($dir).' 2>/dev/null');

            return (int) (preg_match('/^(\d+)/', (string) $out, $m) ? $m[1] : 0);
        });
    }

    public static function groups(): array
    {
        $rows = [];
        foreach (DB::table('groups')->orderBy('id')->get() as $g) {
            $members = DB::table('model_has_roles')->where('team_id', $g->id)->distinct()->pluck('model_id');
            $rows[] = [
                'id' => $g->id, 'name' => $g->name, 'type' => $g->type, 'status' => $g->status, 'quota' => $g->storage_quota_mb * 1048576,
                'storage' => self::groupStorageBytes($g->id),
                'recordings' => DB::table('home_recordings')->where('group_id', $g->id)->count(),
                'members' => $members->count(),
                'active7' => DB::table('users')->whereIn('id', $members)->where('last_login_at', '>=', now()->subDays(7))->count(),
                'active30' => DB::table('users')->whereIn('id', $members)->where('last_login_at', '>=', now()->subDays(30))->count(),
                'children' => DB::table('child_group')->where('group_id', $g->id)->count(),
            ];
        }

        return $rows;
    }

    /** UPDATE-03 W3: public Mushaf — visits, audio files and GB per day (last 7 days). */
    public static function publicMushaf(): array
    {
        $rows = DB::table('public_usage')->where('day', '>=', now()->subDays(6)->toDateString())->get()->keyBy(fn ($r) => (string) $r->day);
        $out = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $r = $rows[$d] ?? null;
            $out[$d] = ['visits' => (int) ($r->visits ?? 0), 'audio' => (int) ($r->audio_requests ?? 0), 'gb' => round(((int) ($r->audio_bytes ?? 0)) / 1073741824, 3)];
        }

        return $out;
    }

    /** UPDATE-03 W5: reminders sent / tapped per day (7 days) + devices subscribed to push. */
    public static function reminders(): array
    {
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $q = DB::table('reminder_log')->whereDate('sent_at', $d);
            $days[$d] = ['sent' => (clone $q)->count(), 'clicked' => (clone $q)->whereNotNull('clicked_at')->count()];
        }

        return ['days' => $days, 'devices' => DB::table('push_subscriptions')->count()];
    }

    /** HTTP requests per day for the last 7 days, from the web server access log (cached 10 min). */
    public static function requestsPerDay(): array
    {
        return Cache::remember('usage:req7', 600, function () {
            $log = dirname(base_path()).'/logs/'.parse_url((string) config('app.url'), PHP_URL_HOST).'.access_log';
            $days = [];
            for ($i = 6; $i >= 0; $i--) {
                $days[now()->subDays($i)->format('d/M/Y')] = 0;
            }
            if (is_readable($log)) {
                $fh = fopen($log, 'r');
                while (($line = fgets($fh)) !== false) {
                    if (preg_match('#\[(\d{2}/\w{3}/\d{4}):#', $line, $m) && isset($days[$m[1]])) {
                        $days[$m[1]]++;
                    }
                }
                fclose($fh);
            }

            return $days;
        });
    }
}
