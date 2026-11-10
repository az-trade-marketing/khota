<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecitationError extends Model
{
    protected $guarded = [];

    protected $casts = ['cost' => 'float'];

    public function type(): BelongsTo
    {
        return $this->belongsTo(ErrorType::class, 'error_type_id');
    }
}
