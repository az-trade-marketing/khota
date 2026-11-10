<?php

namespace App\Services\Audio;

/** The ONE audio store shared by staging + production (AUDIO.md §9). */
class AudioStore
{
    public static function root(): string
    {
        return rtrim((string) config('khota.audio_store'), '/');
    }

    public static function path(string $rel): string
    {
        return self::root().'/'.ltrim($rel, '/');
    }
}
