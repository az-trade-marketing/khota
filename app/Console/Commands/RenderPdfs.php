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
        file_put_contents("$d/khota-cert.pdf", $p->certificate($c, 'الجزء ٣٠'));
        $this->info("rendered for {$c->name} / $period into $d");

        return self::SUCCESS;
    }
}
