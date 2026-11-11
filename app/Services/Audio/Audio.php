<?php

namespace App\Services\Audio;

use App\Models\Reciter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Audio
{
    /** Any active reciter? (no pack → no listen buttons anywhere). */
    public static function available(): bool
    {
        return Cache::remember('audio:available', 300, fn () => Schema::hasTable('reciters') && Reciter::where('active', true)->where('verified_pct', '>=', 100)->exists());
    }
}
