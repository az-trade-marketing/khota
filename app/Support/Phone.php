<?php

namespace App\Support;

/** Egyptian mobile normaliser: any of 01x…, +201x…, 00201x…, 201x…, Arabic digits → "01XXXXXXXXX". */
class Phone
{
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $d = preg_replace('/\D+/', '', (string) Ar::toWestern($raw));
        if ($d === '') {
            return null;
        }
        if (str_starts_with($d, '0020')) {
            $d = substr($d, 4);
        } elseif (str_starts_with($d, '20') && strlen($d) === 12) {
            $d = substr($d, 2);
        }
        if (strlen($d) === 10 && $d[0] === '1') {
            $d = '0'.$d;
        }

        return preg_match('/^01[0125]\d{8}$/', $d) && ! self::isFake($d) ? $d : null;
    }

    /** Reject obvious fakes: 8+ repeated digits or straight runs. */
    public static function isFake(string $d): bool
    {
        $tail = substr($d, 3);

        return (bool) preg_match('/^(\d)\1{7}$/', $tail) || in_array($tail, ['12345678', '87654321', '01234567'], true);
    }

    /** International form for wa.me links: 201XXXXXXXXX */
    public static function wa(?string $local): ?string
    {
        $n = self::normalize($local);

        return $n ? '20'.substr($n, 1) : null;
    }
}
