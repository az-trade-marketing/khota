<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AyahWord extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['has_waqf' => 'boolean'];
}
