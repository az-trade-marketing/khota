<?php

namespace App\Console\Commands;

use App\Models\Child;
use App\Services\Reports\PdfReports;
use Illuminate\Console\Command;

/** Evidence helper: renders every PDF type for a demo child into a folder (then rasterise + LOOK). */
class RenderPdfs extends Command
{
    protected $signature = 'khota:render-pdfs {dir=/tmp} {--child=} {--period=}';

    protected $description = 'Render sample PDFs (child report, halaqa report, attendance sheet, certificate)';

    public function handle(PdfReports $p): int
    {
        $c = $this->option('child') ? Child::findOrFail($this->option('child')) : Child::whereNotNull('halaqa_id')->orderBy('id')->firstOrFail();
        $period = $this->option('period') ?: now()->subMonthNoOverflow()->format('Y-m');
        $d = rtrim($this->argument('dir'), '/');
        file_put_contents("$d/khota-child.pdf", $p->childReport($c, $period));
        file_put_contents("$d/khota-halaqa.pdf", $p->halaqaReport($period, (string) $c->halaqa_id));
        file_put_contents("$d/khota-att.pdf", $p->attendanceSheet($c->halaqa, $period));
        // UPDATE-07 W5: both certificate designs from an in-memory sample (nothing written)
        $base = ['code' => 'KH-2026-00001', 'issued_at' => now(), 'revoked_at' => null, 'teacher_name' => 'المحفظ', 'manager_name' => null, 'grade' => 'ممتاز', 'avg_score' => 9.4, 'medal_key' => null];
        file_put_contents("$d/khota-cert.pdf", $p->award($c, (object) ($base + ['kind' => 'juz', 'achievement' => 'جزء عمّ كاملًا', 'detail' => json_encode(['juz' => 30, 'surahs' => range(78, 114)]), 'style' => 'formal'])));
        file_put_contents("$d/khota-cert-kids.pdf", $p->award($c, (object) ($base + ['kind' => 'surah', 'achievement' => 'سورة الملك', 'detail' => json_encode(['surah' => 67, 'surahs' => [67]]), 'style' => 'kids'])));
        $this->info("rendered for {$c->name} / $period into $d");

        return self::SUCCESS;
    }
}
