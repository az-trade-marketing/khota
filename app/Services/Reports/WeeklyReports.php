<?php

namespace App\Services\Reports;

use App\Models\Child;
use App\Models\Recitation;
use App\Models\WeeklyReport;
use App\Notifications\SimpleNotice;
use App\Services\Brand;
use App\Services\Eval\EvaluationService;
use App\Services\Memory\MapData;
use App\Services\Plan\PlanService;
use App\Services\Quran\QuranRepo;
use App\Services\Settings;
use App\Services\WhatsApp\Sender;
use App\Support\Ar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Weekly parent report (CLAUDE.md §8). */
class WeeklyReports
{
    public function __construct(private Settings $settings, private QuranRepo $quran, private Sender $wa) {}

    public function build(Child $c, ?Carbon $end = null): WeeklyReport
    {
        $end = ($end ?? now())->copy()->endOfDay();
        $start = $end->copy()->subDays(6)->startOfDay();
        $recs = Recitation::where('child_id', $c->id)->whereBetween('recorded_at', [$start, $end])->get();
        $newSegs = DB::table('segment_reviews')->join('segments', 'segments.id', '=', 'segment_reviews.segment_id')->where('segments.child_id', $c->id)
            ->where('segment_reviews.first_memorised', true)->whereBetween('segment_reviews.reviewed_at', [$start, $end])
            ->get(['segments.surah_no', 'segments.ayah_from', 'segments.ayah_to']);
        $plan = app(PlanService::class)->build($c, $end->copy()->addDay(), false);
        $data = [
            'pages' => app(EvaluationService::class)->pagesMemorised($c, $start, $end),
            'new' => $newSegs->map(fn ($s) => $this->quran->name($s->surah_no).' '.Ar::digits($s->ayah_from).'–'.Ar::digits($s->ayah_to))->values()->all(),
            'recitations' => $recs->count(), 'avg' => $recs->count() ? round($recs->avg('final_score'), 2) : null,
            'counts' => app(MapData::class)->counts($c),
            'attendance' => DB::table('attendance')->where('child_id', $c->id)->whereBetween('date', [$start->toDateString(), $end->toDateString()])
                ->selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status')->all(),
            'next' => $plan['new'] ? $plan['new']['name'].' '.Ar::digits($plan['new']['from']).'–'.Ar::digits($plan['new']['to']) : null,
            'review' => array_map(fn ($x) => $x['name'].' '.Ar::digits($x['from']).'–'.Ar::digits($x['to']), $plan['far']),
            'notes' => $recs->whereNotNull('notes')->pluck('notes')->take(3)->values()->all(),
        ];
        $r = WeeklyReport::updateOrCreate(['child_id' => $c->id, 'week_start' => $start->toDateString()], ['week_end' => $end->toDateString(), 'data' => $data]);

        return $r;
    }

    public function text(WeeklyReport $r): string
    {
        $c = $r->child;
        $d = $r->data;
        $lines = ['تقرير «'.Brand::name().'» الأسبوعي — '.$c->name, $this->settings->get('dar_name'), ''];
        $lines[] = 'حفظ جديد: '.Ar::num($d['pages'], 1).' صفحة'.($d['new'] ? ' ('.implode('، ', array_slice($d['new'], 0, 4)).')' : '');
        $lines[] = 'التسميع: '.Ar::digits($d['recitations']).' مرة'.($d['avg'] !== null ? ' · المتوسط '.Ar::num($d['avg']).' من ١٠' : '');
        $lines[] = 'الخريطة: متين '.Ar::digits($d['counts']['strong']).' · يراجَع '.Ar::digits($d['counts']['review']).' · بيتنسي '.Ar::digits($d['counts']['weak']);
        if ($d['next']) {
            $lines[] = 'الأسبوع الجاي: '.$d['next'];
        }
        if ($r->teacher_note) {
            $lines[] = 'كلمة المحفظ: '.$r->teacher_note;
        }
        $lines[] = '';
        $lines[] = 'التقرير كامل: '.$r->publicUrl();

        return implode("\n", $lines);
    }

    /** In-app notification for every guardian (+ WhatsApp Cloud API when configured; otherwise the page offers wa.me). */
    public function notify(WeeklyReport $r): void
    {
        $c = $r->child;
        foreach ($c->guardians as $g) {
            $g->notify(new SimpleNotice('التقرير الأسبوعي لـ'.$c->name.' جاهز', route('app.reports.show', [$c, $r])));
            if ($g->mobile && $this->wa->configured('reports')) {
                $this->wa->sendTemplate('reports', $g->mobile, [$g->name, $c->name, Ar::num($r->data['pages'], 1), (string) ($r->data['avg'] !== null ? Ar::num($r->data['avg']) : '—')],
                    $g->id, $c->id, ltrim(parse_url($r->publicUrl(), PHP_URL_PATH).'?'.parse_url($r->publicUrl(), PHP_URL_QUERY), '/'));
            }
        }
        $r->forceFill(['notified_at' => now()])->save();
    }
}
