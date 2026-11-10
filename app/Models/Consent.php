<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Consent extends Model
{
    protected $fillable = ['user_id', 'child_id', 'policy_version', 'accepted_at', 'ip'];

    protected $casts = ['accepted_at' => 'datetime'];
}
