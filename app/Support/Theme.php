<?php

namespace App\Support;

/** UPDATE-01 W11: «تلقائي» (default, follows the device) · «نهاري» · «ليلي». Saved on the user, mirrored in a cookie + localStorage. */
class Theme
{
    public const OPTIONS = ['auto' => 'تلقائي', 'light' => 'نهاري', 'dark' => 'ليلي'];

    public static function current(): string
    {
        $t = auth()->user()?->pref('theme') ?? request()->cookie('khota_theme') ?? 'auto';

        return isset(self::OPTIONS[$t]) ? $t : 'auto';
    }

    /** Attribute for <html>: only when forced (auto = no attribute → CSS media query decides). */
    public static function attr(): string
    {
        $t = self::current();

        return $t === 'auto' ? '' : ' data-theme="'.$t.'"';
    }
}
