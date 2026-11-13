<?php

namespace App\Services\Reports;

use App\Models\Attendance;
use App\Models\Child;
use App\Models\Evaluation;
use App\Models\Goal;
use App\Models\Halaqa;
use App\Models\Recitation;
use App\Services\Brand;
use App\Services\Eval\EvaluationService;
use App\Services\Memory\ChildMemory;
use App\Services\Quran\QuranRepo;
use App\Services\Settings;
use App\Support\Ar;
use App\Support\GroupConfig;
use App\Support\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/** All PDFs through ONE renderer (App\Support\Pdf — mPDF with OTL Arabic shaping). */
class PdfReports
{
    public function __construct(private Settings $settings, private QuranRepo $quran) {}

    private function logo(): ?string
    {
        $p = $this->settings->get('dar_logo');

        return $p && Storage::disk('local')->exists($p) ? Storage::disk('local')->path($p) : null;
    }

    public static function periodLabel(string $p): string
    {
        return Ar::MONTHS[(int) substr($p, 5, 2) - 1].' '.Ar::digits(substr($p, 0, 4));
    }

    private function render(string $view, array $data, array $opts = []): string
    {
        $html = view($view, $data + ['logo' => $this->logo(), 'settings' => $this->settings])->render();
        $pdf = Pdf::make($opts);
        $pdf->SetTitle($data['docTitle'] ?? Brand::name());
        $pdf->WriteHTML($html);

        return $pdf->Output('', 'S');
    }

    public function childReport(Child $child, string $period): string
    {
        $e = Evaluation::where('child_id', $child->id)->where('period', $period)->with('band')->firstOrFail();
        [$from, $to] = EvaluationService::period($period);

        return $this->render('pdf.child-report', [
            'child' => $child, 'e' => $e, 'periodLabel' => self::periodLabel($period), 'quran' => $this->quran,
            'comps' => GroupConfig::table('eval_components')->pluck('name_ar', 'key'), 'mem' => app(ChildMemory::class)->summary($child),
            'pct' => $e->percentile_age, 'goal' => Goal::where('child_id', $child->id)->where('status', 'active')->first(),
            'recent' => Recitation::where('child_id', $child->id)->whereBetween('recorded_at', [$from, $to])->latest('recorded_at')->limit(12)->get(),
            'docTitle' => 'تقرير '.$child->name,
        ]);
    }

    public function halaqaReport(string $period, ?string $halaqa): string
    {
        $q = Evaluation::where('period', $period)->with('child')->orderByDesc('final_score');
        $title = 'الدار';
        $sub = 'كل الأطفال';
        if ($halaqa === 'none') {
            $q->whereHas('child', fn ($c) => $c->whereNull('halaqa_id'));
            $title = 'أطفال الأسرة';
        } elseif ($halaqa) {
            $h = Halaqa::with('teacher')->findOrFail((int) $halaqa);
            $q->whereHas('child', fn ($c) => $c->where('halaqa_id', $h->id));
            $title = $h->name;
            $sub = 'المحفظ: '.($h->teacher?->name ?? '—');
        }

        return $this->render('pdf.halaqa-report', ['rows' => $q->get(), 'title' => $title, 'sub' => $sub, 'periodLabel' => self::periodLabel($period),
            'comps' => GroupConfig::table('eval_components')->where('active', true)->pluck('name_ar', 'key'), 'docTitle' => 'تقرير '.$title]);
    }

    public function attendanceSheet(Halaqa $h, string $period): string
    {
        [$from] = EvaluationService::period($period);
        $to = $from->copy()->endOfMonth();
        $days = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            if (in_array($d->dayOfWeek, $h->scheduleDays(), true)) {
                $days[] = $d->copy();
            }
        }
        $marks = [];
        foreach (Attendance::where('halaqa_id', $h->id)->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get() as $a) {
            $marks[$a->child_id][Carbon::parse($a->date)->toDateString()] = $a->status;
        }

        return $this->render('pdf.attendance', ['halaqa' => $h->load('teacher'), 'days' => $days, 'marks' => $marks, 'periodLabel' => self::periodLabel($period),
            'children' => $h->children()->where('children.status', 'active')->orderBy('children.name')->get(), 'docTitle' => 'كشف حضور'], ['format' => 'A4-L']);
    }

    /** UPDATE-07 W5 issued certificate (A4 landscape): «formal» (Certificate board) or «kids» (CertKids board). */
    public function award(Child $child, object $c): string
    {
        $detail = json_decode((string) $c->detail, true) ?: [];
        $medal = $c->medal_key ? (\App\Services\Kid\MedalService::catalogue()[$c->medal_key] ?? null) : null;
        $qr = 'data:image/svg+xml;base64,'.base64_encode((string) \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(220)->margin(0)
            ->generate(route('certificate.verify', $c->code)));
        $seal = match (true) {
            (bool) $medal => [$medal['name'], config('medals.tiers')[$medal['tier']]['name'] ?? ''],
            isset($detail['juz']) => [$detail['juz'] === 30 ? 'جزء عمّ' : ($detail['juz'] === 29 ? 'جزء تبارك' : 'الجزء '.\App\Support\Ar::digits($detail['juz'])), \App\Support\Ar::digits(count($detail['surahs'] ?? [])).' سورة'],
            $c->kind === 'khatm' => ['القرآن', 'كاملًا'],
            default => ['بطل', 'الحفظ'],
        };

        return $this->render($c->style === 'kids' ? 'pdf.certificate-kids' : 'pdf.certificate-formal', [
            'child' => $child, 'c' => $c, 'qr' => $qr, 'seal' => $seal, 'medal' => $medal, 'first' => explode(' ', $child->name)[0],
            'docTitle' => 'شهادة '.$child->name,
        ], ['format' => 'A4-L', 'margin_top' => 0, 'margin_bottom' => 0, 'margin_left' => 0, 'margin_right' => 0, 'margin_footer' => 0]);
    }

}
