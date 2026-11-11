<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UPDATE-02 W2: per-group rows may coexist for the same child (one per group). New composite unique first (keeps FKs served), then drop the old one. */
return new class extends Migration
{
    private const UNIQUES = [
        'evaluations' => [['child_id', 'period'], 'evaluations_child_period_group_unique'],
        'daily_plans' => [['child_id', 'day'], 'daily_plans_child_day_group_unique'],
        'weekly_reports' => [['child_id', 'week_start'], 'weekly_reports_child_week_group_unique'],
        'eval_components' => [['key'], 'eval_components_group_key_unique'],
    ];

    public function up(): void
    {
        foreach (self::UNIQUES as $t => [$cols, $name]) {
            $exists = collect(Schema::getIndexes($t))->contains(fn ($i) => $i['unique'] && $i['columns'] === $cols);
            Schema::table($t, function (Blueprint $b) use ($cols, $name, $t) {
                $b->unique($t === 'eval_components' ? ['group_id', 'key'] : [...$cols, 'group_id'], $name);
            });
            if ($exists) {
                Schema::table($t, fn (Blueprint $b) => $b->dropUnique($cols));
            }
        }
    }

    public function down(): void {}
};
