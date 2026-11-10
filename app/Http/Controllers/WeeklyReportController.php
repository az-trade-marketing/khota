<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\WeeklyReport;
use App\Services\Reports\WeeklyReports;
use App\Services\WhatsApp\Sender;
use App\Support\Phone;
use Illuminate\Http\Request;

class WeeklyReportController extends Controller
{
    public function index(Child $child)
    {
        $rows = WeeklyReport::where('child_id', $child->id)->orderByDesc('week_start')->limit(20)->get();

        return view('reports.index', ['child' => $child, 'rows' => $rows, 'tab' => null, 'title' => 'التقارير الأسبوعية']);
    }

    public function build(Request $r, Child $child, WeeklyReports $w)
    {
        abort_unless($r->user()->can('teach', $child) || $r->user()->isStaffWide(), 403);
        $rep = $w->build($child);

        return redirect()->route('app.reports.show', [$child, $rep]);
    }

    public function show(Request $r, Child $child, WeeklyReport $report, WeeklyReports $w, Sender $s)
    {
        abort_unless($report->child_id === $child->id, 404);
        $text = $w->text($report);
        $wa = collect($child->guardians)->filter(fn ($g) => $g->mobile)->map(fn ($g) => ['name' => $g->name, 'url' => 'https://wa.me/'.Phone::wa($g->mobile).'?text='.rawurlencode($text)])->values();

        return view('reports.show', ['child' => $child, 'r' => $report, 'wa' => $wa, 'share' => 'https://wa.me/?text='.rawurlencode($text),
            'canNote' => $r->user()->can('teach', $child) || $r->user()->isStaffWide(), 'tab' => null, 'title' => 'التقرير الأسبوعي']);
    }

    public function note(Request $r, Child $child, WeeklyReport $report)
    {
        abort_unless($report->child_id === $child->id && ($r->user()->can('teach', $child) || $r->user()->isStaffWide()), 403);
        $r->validate(['teacher_note' => 'nullable|string|max:1000']);
        $report->forceFill(['teacher_note' => $r->input('teacher_note') ?: null])->save();

        return back()->with('status', 'اتحفظت الكلمة ✓');
    }

    /** Logged when a user taps a wa.me share link (cannot confirm delivery — status "prepared"). */
    public function logShare(Request $r, Child $child, WeeklyReport $report, Sender $s)
    {
        abort_unless($report->child_id === $child->id, 404);
        $s->log('wa_link', 'reports', null, $child->id, (string) $r->input('to'), 'prepared');

        return response()->noContent();
    }

    /** Public signed read-only page (14 days, noindex, this child only). */
    public function public(WeeklyReport $report)
    {
        return response()->view('reports.public', ['r' => $report->load('child')])->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
