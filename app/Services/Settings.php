<?php

namespace App\Services;

use App\Models\Group;
use App\Models\Setting;
use App\Support\GroupContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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
        'voice_retention_days' => 30,      // UPDATE-04 W7 automatic tasmee: recordings deleted after N days (verdicts kept)
        'asr_daily_minutes' => 60,         // per group per day
        'auto_review_days' => 7,           // the reviewer may correct an automatic score within N days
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
        'voice_enabled' => true,           // UPDATE-07 W0 per-group switch for «سمّع بصوتك»
        'guardian_teacher_default' => false, // UPDATE-07 W0 a newly linked guardian starts as «ولي الأمر هو المحفظ»
        'self_signup' => true,             // UPDATE-07 W0 platform: «ابدأ لوحدك» open
        'medal_overrides' => [],           // UPDATE-07 W5 {key: {name, desc, enabled}} (platform, then group)
        'kid_marks_need_confirm' => true,  // UPDATE-08 W4 a child's own «حفظت ✓» counts only after an adult confirms
    ];

    /** UPDATE-02 W2: keys a group may override (everything else is platform-level, owner only). */
    public const GROUP_KEYS = ['dar_name', 'dar_logo', 'dar_phone', 'default_segment_size', 'short_surah_extra', 'long_ayah_words', 'ayah_part_words',
        'min_part_words', 'far_review_daily', 'near_review_days', 'daily_new_ayat_cap', 'daily_review_segments_cap', 'week_start', 'max_manual_adjust',
        'report_day', 'report_time', 'plan_direction_default', 'setup_done', 'certificate_title', 'default_reciter',
        'reminder_time_default', 'reminder_quiet_from', 'reminder_quiet_to', 'reminder_max_default', // UPDATE-03 W5 group-manager defaults
        'voice_retention_days', 'asr_daily_minutes', 'auto_review_days', // UPDATE-04 W7
        'voice_enabled', 'guardian_teacher_default', // UPDATE-07 W0
        'medal_overrides', // UPDATE-07 W5
        'kid_marks_need_confirm']; // UPDATE-08 W4

    private ?array $cache = null;

    private ?int $groupId;

    public function __construct()
    {
        $this->groupId = GroupContext::id();
    }

    public function groupId(): ?int
    {
        return $this->groupId;
    }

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

        $all = array_replace(self::DEFAULTS, $rows);
        if ($this->groupId && Schema::hasTable('group_settings')) {
            $g = DB::table('groups')->where('id', $this->groupId)->first(['name']);
            $all['dar_name'] = $g?->name ?? $all['dar_name'] ?? null;
            $all['dar_logo'] = null; // a group shows its own logo or none — never another group's
            foreach (DB::table('group_settings')->where('group_id', $this->groupId)->whereIn('key', self::GROUP_KEYS)->pluck('value', 'key') as $k => $v) {
                $all[$k] = json_decode($v, true);
            }
        }

        return $this->cache = $all;
    }

    private function writesGroup(string $key): bool
    {
        return $this->groupId !== null && in_array($key, self::GROUP_KEYS, true) && $key !== 'dar_name';
    }

    private function put(string $key, mixed $value): void
    {
        if ($key === 'dar_name' && $this->groupId) {
            Group::whereKey($this->groupId)->first()?->update(['name' => (string) $value]);
        } elseif ($this->writesGroup($key)) {
            DB::table('group_settings')->updateOrInsert(['group_id' => $this->groupId, 'key' => $key],
                ['value' => json_encode($value, JSON_UNESCAPED_UNICODE), 'updated_at' => now(), 'created_at' => now()]);
        } else {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->put($key, $value);
        $this->flush();
    }

    public function setMany(array $values): void
    {
        foreach ($values as $k => $v) {
            $this->put($k, $v);
        }
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget('settings:all');
        $this->cache = null;
    }
}
