<?php

namespace App\Support;

/**
 * THE shared form normaliser (CLAUDE.md §10), applied before every DTO/Action built from Livewire/request arrays:
 * ''→null, Arabic-Indic digits → western, numeric strings → int/float, "on"/"true"/"false" → bool (for keys in $bools).
 */
class Form
{
    public static function normalize(array $data, array $bools = [], array $keepString = []): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $out[$k] = self::normalize($v, $bools, $keepString);

                continue;
            }
            if (in_array($k, $bools, true)) {
                $out[$k] = in_array($v, [true, 1, '1', 'on', 'true', 'yes'], true);

                continue;
            }
            if (is_string($v)) {
                $v = trim($v);
                if ($v === '') {
                    $out[$k] = null;

                    continue;
                }
                if (! in_array($k, $keepString, true)) {
                    $w = Ar::toWestern($v);
                    if (preg_match('/^-?\d+$/', $w) && strlen(ltrim($w, '-')) < 10 && ! str_starts_with(ltrim($w, '-'), '0')) {
                        $out[$k] = (int) $w;

                        continue;
                    }
                    if ($w === '0') {
                        $out[$k] = 0;

                        continue;
                    }
                    if (preg_match('/^-?\d+\.\d+$/', $w)) {
                        $out[$k] = (float) $w;

                        continue;
                    }
                }
            }
            $out[$k] = $v;
        }

        return $out;
    }
}
