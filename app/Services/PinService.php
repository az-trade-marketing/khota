<?php

namespace App\Services;

/** Random 4-digit child PINs, excluding trivial ones (1234, runs, repeats). */
class PinService
{
    public static function isWeak(string $pin): bool
    {
        if (! preg_match('/^\d{4}$/', $pin)) {
            return true;
        }
        if (count(array_unique(str_split($pin))) <= 2) {
            return true;
        }
        $d = array_map('intval', str_split($pin));
        $asc = $desc = true;
        for ($i = 1; $i < 4; $i++) {
            $asc = $asc && $d[$i] === $d[$i - 1] + 1;
            $desc = $desc && $d[$i] === $d[$i - 1] - 1;
        }

        return $asc || $desc || in_array($pin, ['1212', '2580', '0852', '1122', '6969', '1010'], true);
    }

    public static function generate(): string
    {
        do {
            $p = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (self::isWeak($p));

        return $p;
    }
}
