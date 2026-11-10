<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class GradeScale extends Model
{
    use LogsActivity;

    protected $table = 'grade_scale';

    protected $fillable = ['name_ar', 'min_score', 'color', 'sort'];

    protected $casts = ['min_score' => 'float'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('grade_scale'));
        static::deleted(fn () => Cache::forget('grade_scale'));
    }

    /** Grade name for a 0..10 score (highest min_score <= score). */
    public static function gradeFor(float $score): string
    {
        $rows = Cache::remember('grade_scale', 3600, fn () => static::orderByDesc('min_score')->get(['name_ar', 'min_score', 'color'])->toArray());
        foreach ($rows as $r) {
            if ($score + 1e-9 >= $r['min_score']) {
                return $r['name_ar'];
            }
        }

        return $rows ? end($rows)['name_ar'] : '';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->useLogName('settings');
    }
}
