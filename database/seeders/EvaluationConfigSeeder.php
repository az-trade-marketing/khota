<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** CLAUDE.md §4 defaults; fills empty tables only (admin edits are never overwritten). */
class EvaluationConfigSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        if (DB::table('age_bands')->count() === 0) {
            foreach ([['٥–٧ سنين', 5, 7, 2], ['٨–١٠ سنين', 8, 10, 6], ['١١–١٣ سنة', 11, 13, 10], ['١٤ سنة وأكبر', 14, null, 15]] as $i => [$n, $a, $b, $p]) {
                DB::table('age_bands')->insert(['name' => $n, 'min_age' => $a, 'max_age' => $b, 'expected_pages_month' => $p, 'sort' => $i + 1, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        // fill missing keys only (a later migration may already have added an optional component)
        foreach ([['quality', 'جودة التلاوة', 40], ['achievement', 'الإنجاز مقابل سنه', 30], ['retention', 'التثبيت', 20], ['commitment', 'الالتزام والحضور', 10], ['worship', 'العبادات والطاعات', 0]] as [$k, $n, $w]) {
            if (! DB::table('eval_components')->where('key', $k)->exists()) {
                DB::table('eval_components')->insert(['key' => $k, 'name_ar' => $n, 'weight' => $w, 'active' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        if (DB::table('eval_levels')->count() === 0) {
            foreach ([['ممتاز', 90, '#1E6B47'], ['جيد جدًا', 80, '#3E7A2E'], ['جيد', 65, '#8A5A0B'], ['يحتاج متابعة', 0, '#B4310A']] as [$n, $m, $c]) {
                DB::table('eval_levels')->insert(['name_ar' => $n, 'min_score' => $m, 'color' => $c, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }
}
