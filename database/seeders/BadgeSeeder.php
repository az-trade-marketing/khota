<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Default badges (BUILD-PLAN N2). Fills missing keys only. */
class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['first_surah', 'أول سورة', 'first_surah', null, 'star'], ['juz30', 'ختم جزء عمّ', 'juz', 30, 'medal'],
            ['tabarak', 'ختم تبارك', 'juz', 29, 'medal'], ['streak10', '١٠ أيام متواصلة', 'streak', 10, 'flame'], ['streak30', '٣٠ يوم متواصل', 'streak', 30, 'flame'],
        ] as $i => [$k, $n, $r, $v, $icon]) {
            if (! DB::table('badges')->where('key', $k)->exists()) {
                DB::table('badges')->insert(['key' => $k, 'name_ar' => $n, 'rule' => $r, 'value' => $v, 'icon' => $icon, 'sort' => $i + 1, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }
}
