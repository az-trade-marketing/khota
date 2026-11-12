<?php

namespace App\Support;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * The ONE PDF renderer (mPDF — never dompdf: Arabic shaping). RTL, self-hosted OFL fonts, AZ footer.
 */
class Pdf
{
    public static function make(array $opts = []): Mpdf
    {
        $fontDirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $fontData = (new FontVariables)->getDefaults()['fontdata'];
        $tmp = storage_path('framework/mpdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }

        $mpdf = new Mpdf(array_merge([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => $tmp,
            'fontDir' => array_merge($fontDirs, [resource_path('fonts')]),
            'fontdata' => $fontData + [
                // UPDATE-03 W6: Cairo everywhere (static 400/700 instanced from google/fonts Cairo[slnt,wght], OFL)
                'cairo' => [
                    'R' => 'cairo-pdf-400.ttf',
                    'B' => 'cairo-pdf-700.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
                'plex' => [
                    'R' => 'ibm-plex-sans-arabic-400.ttf',
                    'B' => 'ibm-plex-sans-arabic-600.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
                'amiriquran' => [
                    'R' => 'amiri-quran.ttf',
                    'useOTL' => 0xFF,
                ],
            ],
            'default_font' => 'cairo',
            'directionality' => 'rtl',
            'autoScriptToLang' => true,
            'autoLangToFont' => false,
            'margin_top' => 14,
            'margin_bottom' => 20,
            'margin_footer' => 6,
            'margin_left' => 12,
            'margin_right' => 12,
        ], $opts));
        $mpdf->SetDirectionality('rtl');
        $mpdf->SetHTMLFooter(self::footerHtml());

        return $mpdf;
    }

    public static function footerHtml(): string
    {
        $v = e(config('app.version'));

        return '<div style="font-family:cairo;font-size:8pt;color:#55645D;text-align:center;direction:rtl">'
            .'نظام من تصميم وتنفيذ AZ · az-eg.net · v'.$v.'</div>'
            .'<div style="font-family:cairo;font-size:8pt;color:#55645D;text-align:center;direction:rtl">'.e(config('khota.dedication')).'</div>';
    }
}
