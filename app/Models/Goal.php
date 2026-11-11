<?php

namespace App\Models;

use App\Models\Concerns\BelongsToGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Goal extends Model
{
    use BelongsToGroup, LogsActivity;

    protected $guarded = [];

    protected $casts = ['target' => 'array', 'forecast' => 'array', 'start_date' => 'date', 'due_date' => 'date', 'forecast_date' => 'date'];

    public const TYPES = ['surah_range' => 'سور', 'juz' => 'جزء', 'juz_range' => 'أجزاء', 'segments' => 'أجزاء من سور', 'whole_quran' => 'القرآن كله'];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['title', 'target_type', 'target', 'due_date', 'status'])->logOnlyDirty()->useLogName('goals');
    }
}
