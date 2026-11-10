<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SegmentReview extends Model
{
    protected $guarded = [];

    protected $casts = ['reviewed_at' => 'datetime', 'first_memorised' => 'boolean', 'score_used' => 'float'];
}
