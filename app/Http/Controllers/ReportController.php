<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Halaqa;
use App\Services\Reports\PdfReports;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function pdf(string $bytes, string $name)
    {
        return response($bytes, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$name.'"', 'X-Robots-Tag' => 'noindex']);
    }

    public function child(Request $r, Child $child, PdfReports $p)
    {
        abort_unless($r->user()->can('view', $child), 403);
        $period = (string) $r->query('period', now()->subMonthNoOverflow()->format('Y-m'));
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $period), 404);

        return $this->pdf($p->childReport($child, $period), $child->code.'-'.$period.'.pdf');
    }

    public function halaqa(Request $r, PdfReports $p)
    {
        abort_unless($r->user()->can('reports.view'), 403);
        $period = (string) $r->query('period', now()->subMonthNoOverflow()->format('Y-m'));
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $period), 404);

        return $this->pdf($p->halaqaReport($period, $r->query('halaqa') ?: null), 'halaqa-'.$period.'.pdf');
    }

    public function attendance(Request $r, Halaqa $halaqa, PdfReports $p)
    {
        abort_unless((int) $halaqa->teacher_id === (int) $r->user()->id || $r->user()->can('attendance.view_all'), 403);

        $period = (string) $r->query('period', now()->format('Y-m'));
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $period), 404);

        return $this->pdf($p->attendanceSheet($halaqa, $period), 'attendance.pdf');
    }
}
