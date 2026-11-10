<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Key/value settings (CLAUDE.md §4) with defaults; cached as one array.
 */
class Settings
{
    public const DEFAULTS = [
        'dar_name' => 'دار التحفيظ',
        'dar_logo' => null,
        'dar_phone' => null,
        'default_segment_size' => 10,
        'short_surah_extra' => 4,          // n <= size + extra → one segment
        'long_ayah_words' => 40,
        'ayah_part_words' => 30,
        'min_part_words' => 3,
        'far_review_daily' => 3,
        'near_review_days' => 7,
        'daily_new_ayat_cap' => 20,
        'daily_review_segments_cap' => 12,
        'week_start' => 6,                 // Carbon: 6 = Saturday
        'timezone' => 'Africa/Cairo',
        'max_manual_adjust' => 2.0,        // 0 = disabled, null = unlimited
        'report_day' => 4,                 // Thursday
        'report_time' => '18:00',
        'audio_retention_days' => 90,
        'audio_offline_cap_mb' => 150,
        'fees_enabled' => false,
        'admin_totp' => false,
        'plan_direction_default' => 'backward', // من الناس للبقرة
        'whatsapp' => [],
        'policy_version' => '1',
        'setup_done' => false,
        'default_reciter' => 'husary',
    ];

    private ?array $cache = null;

    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }
        $rows = Cache::remember('settings:all', 3600, function () {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Setting::query()->pluck('value', 'key')->all();
        });

        return $this->cache = array_replace(self::DEFAULTS, $rows);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function set(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        $this->flush();
    }

    public function setMany(array $values): void
    {
        foreach ($values as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v]);
        }
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget('settings:all');
        $this->cache = null;
    }
}
