<?php

namespace App\Support;

use App\Models\User;
use RuntimeException;

/**
 * UPDATE-02 W1: protected groups (the real «عائلة عادل» data on staging). While enforcing (seeders, demo/rotation/cleanup
 * commands, tests that opt in) every write to a protected row throws, and the isolation scope hides onboard rows.
 */
class Protection
{
    private static int $depth = 0;

    public static function enforcing(): bool
    {
        return self::$depth > 0;
    }

    /** Run $fn blind to onboard/protected rows and with writes to protected rows forbidden. */
    public static function guard(callable $fn): mixed
    {
        $prevOverride = Viewer::$override;
        self::$depth++;
        Viewer::$override = ['user' => new User(['name' => 'guard'])]; // non-owner, no onboard group ⇒ demo rows only
        try {
            return $fn();
        } finally {
            self::$depth--;
            Viewer::$override = $prevOverride;
        }
    }

    public static function assertWritable(object $model, string $op): void
    {
        if (! self::enforcing()) {
            return;
        }
        $isProtected = (bool) ($model->protected ?? false) || (bool) ($model->getOriginal('protected') ?? false);
        if ($isProtected) {
            throw new RuntimeException('Protected group: refusing to '.$op.' '.class_basename($model).' #'.($model->getKey() ?? 'new'));
        }
    }
}
