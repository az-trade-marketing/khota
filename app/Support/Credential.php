<?php

namespace App\Support;

/**
 * HOTFIX-01: one rule for typed passwords. Android Arabic keyboards send Arabic-Indic digits (٠-٩ / ۰-۹)
 * and copy-paste often adds surrounding spaces / invisible bidi marks; the mobile + PIN fields were already
 * normalised but the password field was not (TrimStrings skips passwords), so correct passwords failed.
 * normalize() is applied when a password is SET and as a fallback candidate at LOGIN.
 */
class Credential
{
    public static function normalize(?string $s): string
    {
        $s = (string) Ar::toWestern((string) $s);
        // strip zero-width / bidi control marks that sneak in when copying from RTL text
        $s = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $s) ?? $s;

        return trim($s);
    }

    /** Candidates to check at login: the raw input first (backward compatible), then the normalised form. */
    public static function candidates(string $raw): array
    {
        return array_values(array_unique([$raw, self::normalize($raw)]));
    }
}
