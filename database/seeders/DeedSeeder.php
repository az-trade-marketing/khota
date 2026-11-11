<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Default «طاعاتي» items — LABELS ONLY (no adhkar/hadith text). Prayers count from age 7 (Nasser 2026-11-11). Fills missing keys only. */
class DeedSeeder extends Seeder
{
    public const ITEMS = [
        ['fajr', 'صلاة الفجر', 'prayer', 'prayer', 'sun', 10, 7], ['dhuhr', 'صلاة الظهر', 'prayer', 'prayer', 'sun', 10, 7],
        ['asr', 'صلاة العصر', 'prayer', 'prayer', 'sun', 10, 7], ['maghrib', 'صلاة المغرب', 'prayer', 'prayer', 'moon', 10, 7],
        ['isha', 'صلاة العشاء', 'prayer', 'prayer', 'moon', 10, 7], ['sunnah', 'السنن الرواتب', 'sunnah', 'check', 'star', 5, 7],
        ['adhkar_morning', 'أذكار الصباح', 'adhkar', 'check', 'sun', 5, null], ['adhkar_evening', 'أذكار المساء', 'adhkar', 'check', 'moon', 5, null],
        ['adhkar_sleep', 'أذكار النوم', 'adhkar', 'check', 'bed', 5, null], ['quran_wird', 'ورد القرآن', 'quran', 'check', 'book', 10, null],
        ['birr', 'بر الوالدين', 'good', 'check', 'heart', 5, null], ['sadaqa', 'صدقة', 'good', 'check', 'hand', 5, null],
        ['help_home', 'مساعدة في البيت', 'good', 'check', 'hand', 5, null],
    ];

    public function run(): void
    {
        foreach (self::ITEMS as $i => [$k, $n, $cat, $kind, $icon, $pts, $age]) {
            if (! DB::table('deed_items')->where('key', $k)->exists()) {
                DB::table('deed_items')->insert(['key' => $k, 'name_ar' => $n, 'category' => $cat, 'kind' => $kind, 'icon' => $icon, 'points' => $pts,
                    'min_age' => $age, 'linked_plan' => $k === 'quran_wird', 'sort' => $i + 1, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        foreach ([['deeds_week', 'أسبوع الطاعات', 'deeds_week', 80, 'star'], ['prayer7', 'صلاة في وقتها ٧ أيام', 'prayer_streak', 7, 'flame']] as $j => [$k, $n, $r, $v, $icon]) {
            if (! DB::table('badges')->where('key', $k)->exists()) {
                DB::table('badges')->insert(['key' => $k, 'name_ar' => $n, 'rule' => $r, 'value' => $v, 'icon' => $icon, 'sort' => 20 + $j, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }
}
