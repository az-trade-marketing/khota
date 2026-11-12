<?php

namespace Tests\Support;

/** Minimal TrueType/OpenType cmap reader (formats 4 and 12) — used to assert glyph coverage without any font tooling. */
class Cmap
{
    public static function codepoints(string $file): array
    {
        $d = file_get_contents($file);
        $u16 = fn ($o) => unpack('n', $d, $o)[1];
        $u32 = fn ($o) => unpack('N', $d, $o)[1];
        $n = $u16(4);
        $cmap = null;
        for ($i = 0; $i < $n; $i++) {
            $r = 12 + 16 * $i;
            if (substr($d, $r, 4) === 'cmap') {
                $cmap = $u32($r + 8);
            }
        }
        if ($cmap === null) {
            return [];
        }
        $out = [];
        for ($i = 0, $m = $u16($cmap + 2); $i < $m; $i++) {
            $off = $cmap + $u32($cmap + 4 + 8 * $i + 4);
            $fmt = $u16($off);
            if ($fmt === 4) {
                $seg = $u16($off + 6) / 2;
                $ends = $off + 14;
                $starts = $ends + 2 * $seg + 2;
                for ($s = 0; $s < $seg; $s++) {
                    $e = $u16($ends + 2 * $s);
                    for ($c = $u16($starts + 2 * $s); $c <= $e && $c !== 0xFFFF; $c++) {
                        $out[$c] = true;
                    }
                }
            } elseif ($fmt === 12) {
                for ($g = 0, $ng = $u32($off + 12); $g < $ng; $g++) {
                    for ($c = $u32($off + 16 + 12 * $g), $e = $u32($off + 20 + 12 * $g); $c <= $e; $c++) {
                        $out[$c] = true;
                    }
                }
            }
        }

        return $out;
    }
}
