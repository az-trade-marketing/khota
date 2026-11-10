<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SegmentPlan extends Model
{
    protected $guarded = [];

    protected $casts = ['manual_starts' => 'array'];
}
