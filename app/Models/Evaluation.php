<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evaluation extends Model
{
    protected $guarded = [];

    protected $casts = ['components' => 'array', 'weights' => 'array', 'details' => 'array', 'group_sizes' => 'array', 'locked_at' => 'datetime', 'calculated_at' => 'datetime'];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function band(): BelongsTo
    {
        return $this->belongsTo(\App\Models\AgeBand::class, 'age_band_id');
    }
}
