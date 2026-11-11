<?php

namespace App\Models;

use App\Models\Concerns\BelongsToGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Halaqa extends Model
{
    use BelongsToGroup, LogsActivity, SoftDeletes;

    protected $table = 'halaqat';

    protected $fillable = ['group_id', 'name', 'teacher_id', 'schedule', 'gender', 'active'];

    protected $casts = ['schedule' => 'array', 'active' => 'boolean'];

    public const GENDERS = ['boys' => 'بنين', 'girls' => 'بنات', 'mixed' => 'مختلطة'];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /** UPDATE-02 W2: sub-group members come from child_group (a child may be in several groups). */
    public function children(): BelongsToMany
    {
        return $this->belongsToMany(Child::class, 'child_group', 'halaqa_id', 'child_id');
    }

    public function responsibles(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'halaqa_responsibles')->withPivot('kind')->withTimestamps();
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
