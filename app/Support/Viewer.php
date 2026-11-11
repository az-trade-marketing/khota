<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * UPDATE-02 W1: who is looking (for data isolation scopes). Resolved lazily from the web guard with a
 * re-entrancy guard (loading the user itself runs the User scope). Console / queue / kid sessions → null (no filter).
 */
class Viewer
{
    private static bool $resolving = false;

    /** Test/command override: ['user' => ?User] or null to use the guard. */
    public static ?array $override = null;

    public static function user(): ?User
    {
        if (self::$override !== null) {
            return self::$override['user'];
        }
        if (self::$resolving || ! app()->bound('auth')) {
            return null;
        }
        self::$resolving = true;
        try {
            $u = Auth::guard('web')->user();
        } finally {
            self::$resolving = false;
        }

        return $u;
    }

    public static function isResolving(): bool
    {
        return self::$resolving;
    }
}
