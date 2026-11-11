<?php

namespace App\Models;

use App\Models\Concerns\StampsGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recitation extends Model
{
    use StampsGroup;

    protected $guarded = [];

    protected $casts = [
        'segment_ids' => 'array', 'segment_scores' => 'array', 'auto_score' => 'float', 'final_score' => 'float',
        'recorded_at' => 'datetime', 'adjusted_at' => 'datetime',
    ];

    public const KINDS = ['new' => 'حفظ جديد', 'near_review' => 'ربط اللي اتحفظ قريب', 'far_review' => 'مراجعة قديمة', 'test' => 'اختبار'];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function errors(): HasMany
    {
        return $this->hasMany(RecitationError::class);
    }

    public function isAdjusted(): bool
    {
        return abs($this->final_score - $this->auto_score) > 1e-6;
    }
}
