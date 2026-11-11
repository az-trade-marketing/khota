<?php

namespace App\Services;

use Symfony\Component\Process\Process;

/** From the uploaded logo: favicon 16/32, apple-touch 180, PWA 192 + 512 + maskable 512 (padded, background = primary colour). */
class BrandIcons
{
    public static function rasterSource(string $path): string
    {
        if (str_ends_with(strtolower($path), '.svg')) {
            $png = dirname($path).'/logo-raster.png';
            $p = new Process(['convert', '-background', 'none', '-density', '384', $path, '-resize', '1024x1024', $png]);
            $p->setTimeout(60);
            $p->run();
            if (! $p->isSuccessful() || ! is_file($png)) {
                throw new \RuntimeException('SVG could not be rendered');
            }

            return $png;
        }

        return $path;
    }

    public static function generate(string $logoPath, string $primary): void
    {
        $src = imagecreatefromstring(file_get_contents(self::rasterSource($logoPath)));
        if (! $src) {
            throw new \RuntimeException('invalid image');
        }
        $dir = storage_path('app/public/brand');
        @mkdir($dir, 0775, true);
        [$r, $g, $b] = sscanf(ltrim($primary, '#'), '%02x%02x%02x');
        foreach (['favicon-16' => [16, 0, false], 'favicon-32' => [32, 0, false], 'apple-touch-icon' => [180, 0.12, true], 'icon-192' => [192, 0.08, true],
            'icon-512' => [512, 0.08, true], 'icon-maskable-512' => [512, 0.22, true]] as $name => [$size, $pad, $bg]) {
            $im = imagecreatetruecolor($size, $size);
            imagesavealpha($im, true);
            imagefill($im, 0, 0, $bg ? imagecolorallocate($im, $r, $g, $b) : imagecolorallocatealpha($im, 0, 0, 0, 127));
            $inner = (int) round($size * (1 - 2 * $pad));
            $sw = imagesx($src);
            $sh = imagesy($src);
            $scale = min($inner / $sw, $inner / $sh);
            $w = (int) round($sw * $scale);
            $h = (int) round($sh * $scale);
            imagecopyresampled($im, $src, (int) (($size - $w) / 2), (int) (($size - $h) / 2), 0, 0, $w, $h, $sw, $sh);
            imagepng($im, "$dir/$name.png", 9);
            imagedestroy($im);
        }
        imagedestroy($src);
    }
}
