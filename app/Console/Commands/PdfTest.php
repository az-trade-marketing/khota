<?php

namespace App\Console\Commands;

use App\Services\Brand;
use App\Support\Pdf;
use Illuminate\Console\Command;

/** Phase-0 acceptance: an Arabic PDF via mPDF (rasterise it and LOOK at it). */
class PdfTest extends Command
{
    protected $signature = 'khota:pdf-test {--out=}';

    protected $description = 'Render an Arabic mPDF test document';

    public function handle(): int
    {
        $out = $this->option('out') ?: storage_path('app/pdf-test.pdf');
        $pdf = Pdf::make();
        $html = '<div dir="rtl" style="font-family:plex">'
            .'<h1 style="color:#123B2E;font-size:22pt">'.Brand::tagline().'</h1>'
            .'<p style="font-size:14pt">تقرير تجريبي لدار النور لتحفيظ القرآن. الحروف لازم تكون متصلة: محمد، يوسف، الشيخ محمود، المراجعة البعيدة.</p>'
            .'<p style="font-size:14pt;font-weight:bold">الدرجة: ٨٫٥ من ١٠ — جيد جدًا</p>'
            .'<table style="width:100%;border-collapse:collapse;font-size:12pt" border="1" cellpadding="6">'
            .'<tr style="background:#E3F0E8"><th>المكوّن</th><th>الدرجة</th><th>الوزن</th></tr>'
            .'<tr><td>جودة التلاوة</td><td>٨٨</td><td>٤٠٪</td></tr>'
            .'<tr><td>الالتزام والحضور</td><td>٩٢</td><td>١٠٪</td></tr></table>'
            .'</div>';
        $pdf->WriteHTML($html);
        $pdf->Output($out, 'F');
        $this->info($out);

        return self::SUCCESS;
    }
}
