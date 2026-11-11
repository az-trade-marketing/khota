<?php

namespace Database\Seeders;

use App\Models\ErrorType;
use App\Models\GradeScale;
use Illuminate\Database\Seeder;

/** Production defaults (CLAUDE.md §4/§11). Idempotent: only fills empty tables — never overwrites admin edits. */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        if (ErrorType::count() === 0) {
            foreach ([['نسيان', 1.0, '#B4310A'], ['تردد', 0.5, '#8A5A0B'], ['لحن جلي', 1.0, '#6B2E8F'], ['لحن خفي', 0.25, '#2C5E8A'], ['تنبيه', 0, '#55645D']] as $i => [$n, $c, $col]) {
                ErrorType::create(['name_ar' => $n, 'cost' => $c, 'color' => $col, 'sort' => $i + 1]);
            }
        }
        if (GradeScale::count() === 0) {
            foreach ([['ممتاز', 9, '#1E6B47'], ['جيد جدًا', 7.5, '#8A5A0B'], ['جيد', 6, '#8A5A0B'], ['يعاد', 0, '#B4310A']] as $i => [$n, $m, $col]) {
                GradeScale::create(['name_ar' => $n, 'min_score' => $m, 'color' => $col, 'sort' => $i + 1]);
            }
        }
        if (class_exists(EvaluationConfigSeeder::class)) {
            $this->call(EvaluationConfigSeeder::class);
        }
        if (class_exists(BadgeSeeder::class)) {
            $this->call(BadgeSeeder::class);
        }
        if (class_exists(DeedSeeder::class) && \Illuminate\Support\Facades\Schema::hasTable('deed_items')) {
            $this->call(DeedSeeder::class);
        }
    }
}
