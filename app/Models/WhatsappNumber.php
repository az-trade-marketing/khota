<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappNumber extends Model
{
    protected $guarded = [];

    protected $hidden = ['token'];

    protected $casts = ['token' => 'encrypted', 'services' => 'array', 'templates' => 'array', 'active' => 'boolean'];

    public static function for(string $service): ?self
    {
        return static::where('active', true)->get()->first(fn ($n) => in_array($service, $n->services ?? [], true) && ! empty(($n->templates ?? [])[$service]));
    }
}
