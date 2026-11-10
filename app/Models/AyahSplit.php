<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AyahSplit extends Model
{
    protected $guarded = [];

    protected $casts = ['split_after_words' => 'array'];
}
