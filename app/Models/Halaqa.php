<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Halaqa extends Model
{
    use LogsActivity, SoftDeletes;

    protected $table = 'halaqat';

    protected $fillable = ['name', 'teacher_id', 'schedule', 'gender', 'active'];

    protected $casts = ['schedule' => 'array', 'active' => 'boolean'];

    public const GENDERS = ['boys' => 'بنين', 'girls' => 'بنات', 'mixed' => 'مختلطة'];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Child::class);
    }

    /** Carbon dayOfWeek ints (0=Sun..6=Sat). */
    public function scheduleDays(): array
    {
        return array_map('intval', $this->schedule['days'] ?? []);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->useLogName('halaqat');
    }
}
