<?php

use App\Support\Ar;

if (! function_exists('ar')) {
    /** Arabic-Indic digits for any value (string/number). */
    function ar(string|int|float|null $v): string
    {
        return is_int($v) || is_float($v) ? Ar::num($v) : Ar::digits($v);
    }
}
