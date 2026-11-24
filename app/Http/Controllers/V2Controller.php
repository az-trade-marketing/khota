<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\ErrorType;
use App\Policies\ChildPolicy;
use App\Services\ChildSwitcher;
use App\Services\Individual\IndividualAccount;
use App\Services\Memory\RecitationService;
use App\Services\Plan\PlanMarks;
use App\Services\Plan\PlanService;
use App\Services\Plan\ScheduleService;
use App\Services\Plan\TodayCard;
use App\Services\Quran\MushafData;
use App\Services\Quran\QuranRepo;
use App\Support\Ar;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * UPDATE-09 «خُطى v2»: the three tabs (النهارده · الجدول · المصحف), the guided session (اسمع · احفظ · سمّع → النتيجة) and
 * «حسابي والمزيد». Plain Blade + Alpine (no Livewire round-trips on the main path → works from the offline page cache).
 */
class V2Controller extends Controller
{
    public const DAYS = [6 => 'السبت', 0 => 'الأحد', 1 => 'الاثنين', 2 => 'الثلاثاء', 3 => 'الأربعاء', 4 => 'الخميس', 5 => 'الجمعة'];

    public const MONTHS = [1 => 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    /** «وضع المحفظ»: stored per user; default ON for teachers / group managers, OFF for guardians, individuals, children. */
    public static function teacherMode($u): bool
    {
        $p = $u?->pref('teacher_mode');

        return $p === null ? (bool) $u?->hasAnyRole(['teacher', 'admin', 'owner', 'supervisor']) : (bool) $p;
    }

    /** the learners of this user (switcher order, unique) */
    private function learners($u)
    {
        return collect(ChildSwitcher::groups($u))->flatMap(fn ($g) => $g['children'])->unique('id')->values();
    }

    // ------------------------------------------------------------------ النهارده

    /** /today — one learner → his «النهارده»; a teacher with many → the list of small hero rows. */
    public function home(Request $r)
    {
        $u = $r->user();
        $groups = ChildSwitcher::groups($u);
        $kids = collect($groups)->flatMap(fn ($g) => $g['children'])->unique('id')->values();
        $teaching = collect($groups)->contains(fn ($g) => empty($g['self']) && $g['label'] !== 'أولادي');
        if (! $teaching || $kids->count() <= 1) {
            $c = ($last = $u->pref('last_child_id')) ? $kids->firstWhere('id', $last) : null;
            $c ??= $kids->first();
            if ($c) {
                return redirect()->route('app.today', $c);
            }

            return redirect()->route('parent.children.new');
        }
        $card = app(TodayCard::class);
        $rows = [];
        foreach ($groups as $g) {
            foreach ($g['children'] as $c) {
                $rows[$c->id] ??= ['card' => $card->for($c, false), 'groups' => []];
                $rows[$c->id]['groups'][] = $g['label'];
            }
        }

        return view('v2.teacher', ['rows' => $rows, 'labels' => collect($groups)->pluck('label')->unique()->values(), 'tab' => 'today', 'title' => 'النهارده', 'v2' => true]);
    }

    public function today(Request $r, Child $child)
    {
        $u = $r->user();
        if ((int) $u->pref('last_child_id') !== $child->id) {
            $u->setPref('last_child_id', $child->id);
        }
        $teaching = collect(ChildSwitcher::groups($u))->contains(fn ($g) => empty($g['self']) && $g['label'] !== 'أولادي');

        return view('v2.today', ['child' => $child, 'card' => app(TodayCard::class)->for($child), 'tab' => 'today', 'title' => 'النهارده', 'v2' => true,
            'listUrl' => $teaching && $this->learners($u)->count() > 1 ? route('today') : null,
            'intro' => ! $u->pref('v2_intro_seen') && $u->created_at && $u->created_at->lt(Carbon::parse('2026-11-25'))]);
    }

    // ------------------------------------------------------------------ الجلسة

    /** the item of a session: ?kind=new|review (+ optional s,from,to for a specific part) */
    private function item(Request $r, Child $c): ?array
    {
        $plan = app(PlanService::class)->today($c);
        if ($r->query('s') && $r->query('from')) {
            $s = (int) $r->query('s');
            $q = app(QuranRepo::class);
            $from = max(1, (int) $r->query('from'));
            $to = max($from, min($q->ayatCount($s), (int) ($r->query('to') ?: $from)));

            return ['surah' => $s, 'from' => $from, 'to' => $to, 'wf' => 1, 'wt' => $q->wordCount($s, $to), 'kind' => $r->query('kind') === 'review' ? 'near_review' : 'new'];
        }
        if ($r->query('kind') === 'review') {
            $rv = app(TodayCard::class)->for($c, false)['review'];

            return $rv ? $rv + ['wf' => $rv['wf'] ?? 1, 'wt' => $rv['wt'] ?? null] : null;
        }

        return ($plan['new'] ?? null) ? $plan['new'] + ['kind' => 'new'] : null;
    }

    public function session(Request $r, Child $child, MushafData $m, QuranRepo $quran)
    {
        return $this->sessionView($r, $child, $r->user(), $m, $quran);
    }

    /** the same session for a CHILD ACCOUNT (kid session, no adult): listen · memorise · «سمّع بصوتك» / «خلصت» (an adult confirms) */
    public function kidSession(Request $r, MushafData $m, QuranRepo $quran)
    {
        return $this->sessionView($r, $r->attributes->get('kid'), null, $m, $quran);
    }

    private function sessionView(Request $r, Child $child, $u, MushafData $m, QuranRepo $quran)
    {
        $kid = $u === null;
        $it = $this->item($r, $child);
        if (! $it) {
            return redirect()->route($kid ? 'kid.home' : 'app.today', $kid ? [] : $child);
        }
        $s = (int) $it['surah'];
        $it['wt'] ??= $quran->wordCount($s, $it['to']);
        $p1 = $m->pageOf($s, $it['from']);
        $p2 = $m->pageOf($s, $it['to']);
        $words = DB::table('ayah_words')->where('surah_no', $s)->whereBetween('ayah_no', [$it['from'], $it['to']])->orderBy('ayah_no')->orderBy('word_no')
            ->get(['ayah_no', 'word_no', 'text'])->groupBy('ayah_no')->map(fn ($g) => $g->pluck('text', 'word_no')->all())->all();
        $pages = [];
        foreach (range($p1, min($p2, $p1 + 3)) as $p) {
            $pages[] = $m->page($p);
        }
        $canTeach = ! $kid && $u->can('teach', $child);
        $self = ! $kid && (int) $child->self_user_id === (int) $u->id;
        $review = $it['kind'] !== 'new';
        $tomorrow = app(ScheduleService::class)->day($child, today()->addDay());
        $types = ErrorType::where('active', true)->orderBy('sort')->get(['id', 'name_ar', 'cost', 'color']);
        $forget = $types->first(fn ($t) => str_contains($t->name_ar, 'نسيان')) ?? $types->first();
        $first = $self ? 'إنت' : explode(' ', trim($child->name))[0];
        $label = app(ScheduleService::class)->label(['s' => $s, 'from' => $it['from'], 'to' => $it['to']]);

        return view('v2.session', [
            'child' => $child, 'title' => ($review ? 'مراجعة ' : 'حفظ ').$first, 'tab' => null, 'v2' => true, 'quranFont' => true, 'kidMode' => $kid,
            'it' => $it, 'pages' => $pages, 'words' => $words, 'quran' => $quran, 'basmala' => $m->basmala(), 'label' => $label,
            'name' => $quran->name($s), 'first' => $first, 'self' => $self, 'review' => $review,
            'cfg' => [
                'child' => $child->id, 'kind' => $it['kind'], 'surah' => $s, 'from' => $it['from'], 'to' => $it['to'], 'wf' => (int) ($it['wf'] ?? 1), 'wt' => (int) $it['wt'],
                'ayat' => $it['to'] - $it['from'] + 1, 'review' => $review, 'teach' => $canTeach, 'self' => $self,
                'teacherMode' => $canTeach && self::teacherMode($u), 'forget' => $forget?->id, 'kid' => $kid,
                'types' => $types->map(fn ($t) => ['id' => $t->id, 'n' => $t->name_ar, 'c' => (float) $t->cost, 'col' => $t->color])->values(),
                'goodPer3' => (int) config('v2.rating.good_per_3', 2), 'bands' => config('v2.bands'),
                'saveUrl' => $kid ? null : route('app.tasmee.store', $child), 'todayUrl' => $kid ? route('kid.home') : route('app.today', $child),
                'mushafUrl' => $kid ? route('kid.mushaf', ['surah' => $s, 'ayah' => $it['from'], 'to' => $it['to']]) : route('app.mushaf', [$child, 'surah' => $s, 'ayah' => $it['from'], 'to' => $it['to']]),
                'tomorrowNext' => $tomorrow['label_new'] ? 'حفظ '.$tomorrow['label_new'] : ($tomorrow['label_review'] ? 'مراجعة '.$tomorrow['label_review'] : 'إجازة'),
                'tomorrowAgain' => 'حفظ '.$label.' تاني',
                'day' => today()->toDateString(),
                'limit' => $kid ? null : app(RecitationService::class)->limitFor($u),
                'start' => $r->query('step'),
            ],
        ]);
    }

    // ------------------------------------------------------------------ الجدول

    public function schedule(Request $r, Child $child, ScheduleService $svc)
    {
        $u = $r->user();
        $start = ScheduleService::weekStart($r->query('w') ? Carbon::parse((string) $r->query('w')) : today());
        $rows = $svc->week($child, $start);
        $proj = $svc->project($child);
        $month = null;
        if ($r->boolean('m')) {
            $mStart = $start->copy()->addDays(3)->startOfMonth();
            $past = $svc->past($child, $mStart, min(today()->subDay(), $mStart->copy()->endOfMonth()));
            $month = ['start' => $mStart, 'days' => []];
            for ($d = $mStart->copy(); $d->lte($mStart->copy()->endOfMonth()); $d->addDay()) {
                $k = $d->toDateString();
                $month['days'][$k] = $d->lt(today()) ? ($past[$k]['state'] ?? 'none') : ($d->isToday() ? 'today' : (($proj['days'][$k]['kind'] ?? 'normal') === 'off' ? 'off' : 'future'));
            }
        }
        $canEdit = $u->can('setGoal', $child) || $u->can('teach', $child) || (int) $child->self_user_id === (int) $u->id;
        $teacherKids = [];
        if ($u->can('teach', $child) && $child->halaqa_id && ChildPolicy::isHalaqaTeacher($u, $child)) {
            $teacherKids = Child::where('halaqa_id', $child->halaqa_id)->where('status', 'active')->pluck('id')->all();
        }

        return view('v2.schedule', [
            'child' => $child, 'tab' => 'schedule', 'title' => 'الجدول', 'v2' => true, 'rows' => $rows, 'start' => $start, 'proj' => $proj,
            'month' => $month, 'canEdit' => $canEdit, 'first' => (int) $child->self_user_id === (int) $u->id ? 'حفظي' : explode(' ', trim($child->name))[0],
            'groupKids' => count($teacherKids) > 1 ? $teacherKids : [],
            'surahs' => collect(app(QuranRepo::class)->surahs())->map(fn ($s) => ['n' => (int) $s['id'], 'name' => $s['name_ar']])->values(),
            'quran' => app(QuranRepo::class),
        ]);
    }

    /** JSON edit of one day (online path; the outbox sends the same through /sync type «sched»). */
    public function scheduleEdit(Request $r, Child $child, ScheduleService $svc)
    {
        $d = $r->validate(['day' => 'required|date', 'action' => 'required|in:custom,off,review,postpone,surah,clear,restore', 'to_ayah' => 'nullable|integer|min:1',
            'surah' => 'nullable|integer|min:1|max:114', 'before' => 'nullable|array', 'group' => 'nullable|boolean']);
        $res = self::applyEdit($r->user(), $child, $d, $svc);
        $day = Carbon::parse($d['day']);

        return response()->json(['ok' => true, 'before' => $res['before'], 'row' => $svc->day($child, $day), 'finish' => self::finishText($svc->project($child)),
            'applied' => $res['n']]);
    }

    /** shared by the JSON route and the /sync outbox */
    public static function applyEdit($u, Child $child, array $d, ScheduleService $svc): array
    {
        $may = $u && ($u->can('setGoal', $child) || $u->can('teach', $child) || (int) $child->self_user_id === (int) $u->id);
        abort_unless($may, 403);
        $role = (int) $child->self_user_id === (int) $u->id ? 'self' : ($u->can('teach', $child) && ChildPolicy::isHalaqaTeacher($u, $child) ? 'teacher' : 'parent');
        $day = Carbon::parse($d['day']);
        $kids = [$child];
        if (! empty($d['group']) && in_array($d['action'], ['off', 'review', 'clear'], true) && $child->halaqa_id && ChildPolicy::isHalaqaTeacher($u, $child)) {
            $kids = Child::where('halaqa_id', $child->halaqa_id)->where('status', 'active')->get()->all(); // «طبّق على المجموعة الفرعية»
        }
        $before = null;
        foreach ($kids as $k) {
            if ($d['action'] === 'restore') {
                $svc->restore($k, $day, $d['before'] ?? null, $u, $role);
            } else {
                $res = $svc->edit($k, $day, $d['action'], ['to_ayah' => $d['to_ayah'] ?? null, 'surah' => $d['surah'] ?? null], $u, $role);
                if ($k->id === $child->id) {
                    $before = $res['before'] ? ['kind' => $res['before']->kind, 'to_ayah' => $res['before']->to_ayah, 'surah' => $res['before']->surah] : null;
                }
            }
        }

        return ['before' => $before, 'n' => count($kids)];
    }

    public static function finishText(array $proj): ?array
    {
        if (! $proj['goal'] || ! $proj['finish']) {
            return null;
        }
        $f = Carbon::parse($proj['finish']);

        return ['title' => $proj['goal']->title ?: 'الهدف', 'date' => Ar::num($f->day).' '.self::MONTHS[$f->month].($f->year !== now()->year ? ' '.Ar::num($f->year, 0) : ''),
            'pct' => $proj['pct'], 'late' => $proj['goal']->due_date && $f->gt($proj['goal']->due_date)];
    }

    /** «اطبع الجدول»: the week as a one-page A4 PDF (mPDF, Arabic shaping). */
    public function schedulePdf(Request $r, Child $child, ScheduleService $svc)
    {
        $start = ScheduleService::weekStart($r->query('w') ? Carbon::parse((string) $r->query('w')) : today());
        $html = view('pdf.schedule-week', ['child' => $child, 'rows' => $svc->week($child, $start), 'start' => $start, 'finish' => self::finishText($svc->project($child)),
            'settings' => app(\App\Services\Settings::class), 'logo' => null])->render();
        $pdf = \App\Support\Pdf::make();
        $pdf->WriteHTML($html);

        return response($pdf->Output('', 'S'), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="khota-week-'.$start->toDateString().'.pdf"']);
    }

    // ------------------------------------------------------------------ حسابي والمزيد

    public function more(Request $r)
    {
        $u = $r->user();
        $child = ($last = $u->pref('last_child_id')) ? $this->learners($u)->firstWhere('id', $last) : null;
        $child ??= $this->learners($u)->first();

        return view('v2.more', ['child' => $child, 'tab' => 'more', 'title' => 'حسابي والمزيد', 'v2' => true, 'self' => IndividualAccount::selfChild($u),
            'teacherMode' => self::teacherMode($u)]);
    }

    public function prefs(Request $r)
    {
        $u = $r->user();
        if ($r->has('teacher_mode')) {
            $u->setPref('teacher_mode', $r->boolean('teacher_mode'));
        }
        if ($r->has('intro')) {
            $u->setPref('v2_intro_seen', true);
        }

        return $r->expectsJson() ? response()->noContent() : back();
    }

    /** PlanMarks for a part that has no scored tasmee (a guardian whose child recites to the halaqa teacher). */
    public static function markOnly(Child $c, $u, string $kind): void
    {
        $plan = app(PlanService::class)->today($c);
        PlanMarks::mark($c, $kind, PlanMarks::items($plan)[$kind] ?? [], $u, 'button', null, ChildPolicy::guardianLink($u, $c) ? 'parent' : 'teacher');
    }
}
