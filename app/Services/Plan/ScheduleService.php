<?php

namespace App\Services\Plan;

use App\Models\Child;
use App\Models\Goal;
use App\Models\User;
use App\Services\Memory\SegmentationService;
use App\Services\Quran\QuranRepo;
use App\Support\Ar;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * UPDATE-09 W3 «الجدول»: the memorisation schedule, day by day, that anyone can see and edit.
 *
 * Nothing new is stored for a normal day: the schedule is a PROJECTION of the same engine as the daily plan (§5.3) — the next
 * not-yet-memorised ayat along the learner's direction, the daily amount, the learner's «أيام الحفظ». A day can be overridden
 * (`schedule_days`, one row per learner per day):
 *   custom   «لحد آية …»       — that day's new part ends at this ayah (same surah)
 *   off      «خليه إجازة»      — nothing that day
 *   review   «مراجعة بس»       — review only, no new part
 *   postpone «أجّله ليوم»      — the day's new part moves to the next memorisation day (the day keeps its review)
 *   surah    «بدّل السورة»     — from that day the new parts come from another surah, then the normal order resumes
 * Every following day re-flows by itself (the projection simply runs again). Memorised parts never change: the projection only
 * walks over what is not memorised yet. Today's part is the stored daily plan (so the hero and the schedule always agree).
 */
class ScheduleService
{
    public const KINDS = ['custom', 'off', 'review', 'postpone', 'surah'];

    /** @var array<int, array> per-request cache of projections */
    private array $memo = [];

    public function __construct(private SegmentationService $seg, private QuranRepo $quran, private PlanService $plans) {}

    // ------------------------------------------------------------------ overrides

    /** @return array<string, object> 'Y-m-d' => row */
    public function overrides(Child $c): array
    {
        return DB::table('schedule_days')->where('child_id', $c->id)->where('day', '>=', today()->subDays(60)->toDateString())
            ->get()->keyBy(fn ($r) => Carbon::parse($r->day)->toDateString())->all();
    }

    public function override(Child $c, CarbonInterface $d): ?object
    {
        return DB::table('schedule_days')->where('child_id', $c->id)->where('day', Carbon::parse($d)->toDateString())->first();
    }

    /**
     * Apply an edit (today or later). $action: custom (to_ayah) · off · review · postpone · surah (surah) · clear.
     * Returns ['before' => row|null, 'after' => row|null] — the undo toast sends `before` back.
     */
    public function edit(Child $c, CarbonInterface $day, string $action, array $p, ?User $by, ?string $role = null): array
    {
        $day = Carbon::parse($day)->startOfDay();
        abort_if($day->lt(today()), 422, 'الأيام اللي فاتت ماينفعش تتعدّل.');
        abort_unless(in_array($action, array_merge(self::KINDS, ['clear']), true), 422);
        $before = $this->override($c, $day);
        $row = null;
        if ($action === 'clear') {
            DB::table('schedule_days')->where('child_id', $c->id)->where('day', $day->toDateString())->delete();
        } else {
            $to = $action === 'custom' ? max(1, (int) ($p['to_ayah'] ?? 0)) : null;
            $surah = $action === 'surah' ? max(1, min(114, (int) ($p['surah'] ?? 0))) : null;
            if ($action === 'surah') {
                abort_unless($surah >= 1, 422);
            }
            if ($action === 'custom') {
                $s = (int) ($p['surah'] ?? 0) ?: null;
                $to = $s ? min($to, $this->quran->ayatCount($s)) : $to;
            }
            DB::table('schedule_days')->updateOrInsert(['child_id' => $c->id, 'day' => $day->toDateString()], [
                'kind' => $action, 'to_ayah' => $to, 'surah' => $surah, 'set_by' => $by?->id, 'set_role' => $role,
                'updated_at' => now(), 'created_at' => $before->created_at ?? now(),
            ]);
            $row = $this->override($c, $day);
        }
        activity('schedule')->causedBy($by)->performedOn($c)->withProperties([
            'day' => $day->toDateString(), 'role' => $role,
            'before' => $before ? ['kind' => $before->kind, 'to_ayah' => $before->to_ayah, 'surah' => $before->surah] : null,
            'after' => $row ? ['kind' => $row->kind, 'to_ayah' => $row->to_ayah, 'surah' => $row->surah] : null,
        ])->log('schedule day edited');
        unset($this->memo[$c->id]);
        if ($day->isToday()) { // the hero / plan of today follow the edit right away
            $this->plans->build($c, now());
        }

        return ['before' => $before, 'after' => $row];
    }

    /** Restore exactly the state before an edit (the 10-second undo). */
    public function restore(Child $c, CarbonInterface $day, ?array $before, ?User $by, ?string $role = null): void
    {
        if (! $before || empty($before['kind'])) {
            $this->edit($c, $day, 'clear', [], $by, $role);

            return;
        }
        $this->edit($c, $day, $before['kind'], ['to_ayah' => $before['to_ayah'] ?? null, 'surah' => $before['surah'] ?? null], $by, $role);
    }

    // ------------------------------------------------------------------ projection

    /**
     * The not-yet-memorised units after the furthest memorised point, in the learner's order. A unit is one ayah, or one part of a
     * split ayah (always alone), or — for a surah the learner split himself and with no fixed daily amount — one whole segment.
     */
    public function units(Child $c): array
    {
        $all = $this->seg->forSurahs($c, range(1, 114));
        $flat = [];
        foreach (QuranOrder::surahs($c) as $s) {
            foreach ($all[$s] ?? [] as $g) {
                $flat[] = $g;
            }
        }
        $last = -1;
        foreach ($flat as $i => $g) {
            if ($g->status === 'memorised') {
                $last = $i;
            }
        }
        $fixed = Goal::where('child_id', $c->id)->where('status', 'active')->whereNotNull('daily_ayat')->exists();
        $own = $fixed ? [] : array_flip(\App\Models\SegmentPlan::where('child_id', $c->id)->pluck('surah_no')->all());
        $units = [];
        for ($i = $last + 1; $i < count($flat); $i++) {
            $g = $flat[$i];
            $wc = $this->quran->wordCount($g->surah_no, $g->ayah_to);
            $part = $g->ayah_from === $g->ayah_to && ($g->word_from > 1 || $g->word_to < $wc);
            if ($part) {
                $units[] = ['s' => $g->surah_no, 'af' => $g->ayah_from, 'at' => $g->ayah_to, 'wf' => $g->word_from, 'wt' => $g->word_to, 'n' => 1, 'part' => true, 'seg' => true];
            } elseif (isset($own[$g->surah_no])) {
                $units[] = ['s' => $g->surah_no, 'af' => $g->ayah_from, 'at' => $g->ayah_to, 'wf' => 1, 'wt' => $wc, 'n' => $g->ayah_to - $g->ayah_from + 1, 'part' => false, 'seg' => true];
            } else {
                for ($a = $g->ayah_from; $a <= $g->ayah_to; $a++) {
                    $units[] = ['s' => $g->surah_no, 'af' => $a, 'at' => $a, 'wf' => 1, 'wt' => $this->quran->wordCount($g->surah_no, $a), 'n' => 1, 'part' => false, 'seg' => false];
                }
            }
        }

        return $units;
    }

    /** Is this a day with a new part by default (mirrors PlanService: not a chosen «يوم حفظ» → review only)? */
    public static function newDay(Child $c, CarbonInterface $d): bool
    {
        return Calendar::chosen($c) === null || Calendar::isWorking($c, $d);
    }

    /**
     * Day-by-day projection from TODAY: 'Y-m-d' => [kind, new|null, review|null, override|null]. Runs until the active goal's
     * target is all scheduled (→ 'finish') or the horizon / the Quran ends.
     *
     * @return array{days: array<string, array>, finish: ?string, goal: ?Goal, pct: ?int, amount: int}
     */
    public function project(Child $c): array
    {
        if (isset($this->memo[$c->id])) {
            return $this->memo[$c->id];
        }
        $units = $this->units($c);
        $used = array_fill(0, count($units), false);
        $ov = $this->overrides($c);
        $today = today();
        $plan = $this->plans->today($c);
        $amount = max(1, (int) ($plan['new_amount'] ?? $this->plans->dailyNewAyat($c, $today)));
        $goal = Goal::where('child_id', $c->id)->where('status', 'active')->orderBy('due_date')->first();
        $target = $goal ? app(GoalService::class)->targetAyat($goal) : [];
        $inTarget = fn ($u) => isset($target[$u['s']]) && $u['at'] >= $target[$u['s']][0] && $u['af'] <= $target[$u['s']][1];
        $left = $goal ? count(array_filter($units, $inTarget)) : 0;
        $finish = $goal && $left === 0 ? $today->toDateString() : null;

        $days = [];
        $focus = null; // «بدّل السورة»
        $recent = [];  // the last new parts (for the review line of the following days)
        $horizon = (int) config('v2.horizon_days', 1100);
        $todayDone = ($plan['new'] ?? null) && (PlanMarks::state($c, $plan)['new']['done'] ?? false);
        for ($i = 0; $i <= $horizon; $i++) {
            $d = $today->copy()->addDays($i);
            $key = $d->toDateString();
            $o = $ov[$key] ?? null;
            $kind = $o->kind ?? (self::newDay($c, $d) ? 'normal' : 'review');
            if ($o && $o->kind === 'surah') {
                $focus = (int) $o->surah;
                $kind = 'normal';
            }
            $new = null;
            if ($i === 0) {
                // today = the stored daily plan (already follows today's override)
                if ($plan['new'] ?? null) {
                    $p = $plan['new'];
                    $new = ['s' => $p['surah'], 'from' => $p['from'], 'to' => $p['to'], 'wf' => $p['wf'] ?? 1, 'wt' => $p['wt'] ?? null];
                    if (! $todayDone) { // planned for today → the following days start after it (done + «يعيده» → stays for tomorrow)
                        foreach ($units as $k => $u) {
                            if (! $used[$k] && $u['s'] === $p['surah'] && $u['af'] >= $p['from'] && $u['at'] <= $p['to']) {
                                $used[$k] = true;
                                $left -= $goal && $inTarget($u) ? 1 : 0;
                            }
                        }
                    }
                }
                $kind = $o->kind ?? ($plan['review_only'] ?? false ? 'review' : 'normal');
                if ($o && $o->kind === 'surah') {
                    $kind = 'normal';
                }
            } elseif (in_array($kind, ['normal', 'custom'], true)) {
                $new = $this->take($units, $used, $focus, $kind === 'custom' ? (int) $o->to_ayah : null, $amount, $left, $goal ? $inTarget : null);
                if ($new && $focus && $new['s'] !== $focus) {
                    $focus = null;
                }
            }
            if ($new && $new['wt'] === null) {
                $new['wt'] = $this->quran->wordCount($new['s'], $new['to']);
            }
            $review = null;
            if ($kind !== 'off') {
                if ($kind === 'normal' || $kind === 'custom') {
                    $review = $recent ? end($recent) : null;
                } else { // review-only day: everything of the last week in the latest surah
                    $last = $recent ? end($recent) : null;
                    if ($last) {
                        $same = array_filter($recent, fn ($r) => $r['s'] === $last['s']);
                        $review = ['s' => $last['s'], 'from' => min(array_column($same, 'from')), 'to' => max(array_column($same, 'to'))];
                    }
                }
            }
            $days[$key] = ['date' => $key, 'kind' => $kind, 'new' => $new, 'review' => $review, 'override' => $o ? $o->kind : null, 'to_ayah' => $o->to_ayah ?? null];
            if ($new) {
                $recent[] = $new;
                $recent = array_slice($recent, -7);
            }
            if ($goal && ! $finish && $left <= 0) {
                $finish = $key;
            }
            if (($finish || ! $goal) && $i >= 62) {
                break;
            }
            if (! in_array(false, $used, true) && $i >= 62) {
                break;
            }
        }
        $pct = null;
        if ($goal) {
            $r = app(GoalService::class)->remaining($goal, $c);
            $pct = $r['total'] ? (int) round(100 * (1 - $r['ayat'] / $r['total'])) : null;
        }

        return $this->memo[$c->id] = ['days' => $days, 'finish' => $finish, 'goal' => $goal, 'pct' => $pct, 'amount' => $amount];
    }

    /** One day's new part from the units (respecting «لحد آية», a split part alone, one surah at a time). */
    private function take(array $units, array &$used, ?int $focus, ?int $toAyah, int $amount, int &$left, ?callable $inTarget): ?array
    {
        $start = null;
        foreach ($units as $k => $u) {
            if (! $used[$k] && ($focus === null || $u['s'] === $focus)) {
                $start = $k;
                break;
            }
        }
        if ($start === null && $focus !== null) {
            return $this->take($units, $used, null, $toAyah, $amount, $left, $inTarget);
        }
        if ($start === null) {
            return null;
        }
        $first = $units[$start];
        $pick = [$start];
        if (! $first['part'] && ! ($first['seg'] && $toAyah === null)) {
            $n = $first['n'];
            for ($k = $start + 1; $k < count($units); $k++) {
                $u = $units[$k];
                if ($used[$k] || $u['s'] !== $first['s'] || $u['part'] || $u['af'] !== $units[$pick[count($pick) - 1]]['at'] + 1) {
                    break;
                }
                if ($toAyah !== null ? $u['at'] > $toAyah : $n + $u['n'] > $amount) {
                    break;
                }
                $pick[] = $k;
                $n += $u['n'];
            }
        }
        foreach ($pick as $k) {
            $used[$k] = true;
            $left -= $inTarget && $inTarget($units[$k]) ? 1 : 0;
        }
        $a = $units[$pick[0]];
        $b = $units[$pick[count($pick) - 1]];

        return ['s' => $a['s'], 'from' => $a['af'], 'to' => $b['at'], 'wf' => $a['wf'], 'wt' => $b['wt']];
    }

    // ------------------------------------------------------------------ views

    /** The 7 rows of the week that starts on $start (Saturday). Past days = what happened; today / future = the projection. */
    public function week(Child $c, CarbonInterface $start): array
    {
        $start = Carbon::parse($start)->startOfDay();
        $proj = $this->project($c);
        $past = $this->past($c, $start, $start->copy()->addDays(6));
        $rows = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $start->copy()->addDays($i);
            $key = $d->toDateString();
            if ($d->lt(today())) {
                $rows[] = $past[$key];
            } elseif (isset($proj['days'][$key])) {
                $rows[] = $this->present($c, $proj['days'][$key], $d);
            } else {
                $rows[] = ['date' => $key, 'state' => 'future', 'kind' => 'normal', 'new' => null, 'review' => null, 'label_new' => null, 'label_review' => null];
            }
        }

        return $rows;
    }

    /** One day (today or later) as a display row. */
    public function day(Child $c, CarbonInterface $d): array
    {
        $d = Carbon::parse($d)->startOfDay();
        if ($d->lt(today())) {
            return $this->past($c, $d, $d)[$d->toDateString()];
        }
        $p = $this->project($c)['days'][$d->toDateString()] ?? ['date' => $d->toDateString(), 'kind' => 'normal', 'new' => null, 'review' => null, 'override' => null, 'to_ayah' => null];

        return $this->present($c, $p, $d);
    }

    private function present(Child $c, array $p, Carbon $d): array
    {
        $state = $d->isToday() ? 'today' : 'future';
        if ($d->isToday()) {
            $plan = $this->plans->today($c);
            if (($plan['new'] ?? null) && (PlanMarks::state($c, $plan)['new']['done'] ?? false)) {
                $state = 'done';
            }
        }

        return $p + ['state' => $state, 'label_new' => $p['new'] ? $this->label($p['new']) : null, 'label_review' => $p['review'] ? $this->label($p['review']) : null];
    }

    /** Past days [from..to]: the stored plan of that day + the new-part tasmee (with its word: ممتاز / كويس / يعيده بكرة). */
    public function past(Child $c, CarbonInterface $from, CarbonInterface $to): array
    {
        $from = Carbon::parse($from)->startOfDay();
        $to = Carbon::parse($to)->startOfDay();
        $plans = DB::table('daily_plans')->where('child_id', $c->id)->whereBetween('day', [$from->toDateString(), $to->toDateString()])
            ->orderByDesc('updated_at')->get()->unique(fn ($r) => Carbon::parse($r->day)->toDateString())->keyBy(fn ($r) => Carbon::parse($r->day)->toDateString());
        $recs = DB::table('recitations')->where('child_id', $c->id)
            ->whereBetween('recorded_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->orderBy('recorded_at')
            ->get(['id', 'kind', 'surah_no', 'ayah_from', 'ayah_to', 'final_score', 'recorded_at'])
            ->groupBy(fn ($r) => Carbon::parse($r->recorded_at)->toDateString());
        $ov = $this->overrides($c);
        $out = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $key = $d->toDateString();
            $plan = isset($plans[$key]) ? json_decode($plans[$key]->plan, true) : null;
            $day = collect($recs[$key] ?? []);
            $newRec = $day->firstWhere('kind', 'new');
            $revRec = $day->first(fn ($r) => in_array($r->kind, ['near_review', 'far_review'], true));
            $new = $newRec ? ['s' => (int) $newRec->surah_no, 'from' => (int) $newRec->ayah_from, 'to' => (int) $newRec->ayah_to]
                : (($plan['new'] ?? null) ? ['s' => $plan['new']['surah'], 'from' => $plan['new']['from'], 'to' => $plan['new']['to']] : null);
            $rv = $revRec ? ['s' => (int) $revRec->surah_no, 'from' => (int) $revRec->ayah_from, 'to' => (int) $revRec->ayah_to]
                : (($plan['near'][0] ?? $plan['far'][0] ?? null) ? ['s' => ($plan['near'][0] ?? $plan['far'][0])['surah'], 'from' => ($plan['near'][0] ?? $plan['far'][0])['from'], 'to' => ($plan['near'][0] ?? $plan['far'][0])['to']] : null);
            $o = $ov[$key] ?? null;
            $kind = $o->kind ?? (self::newDay($c, $d) ? 'normal' : 'review');
            $state = $day->isNotEmpty() ? 'done' : ($kind === 'off' ? 'off' : ($plan && ($plan['new'] ?? null) ? 'missed' : 'none'));
            $out[$key] = ['date' => $key, 'kind' => $kind, 'state' => $state, 'new' => $new, 'review' => $rv, 'override' => $o->kind ?? null,
                'label_new' => $new ? $this->label($new) : null, 'label_review' => $rv ? $this->label($rv) : null,
                'result' => $newRec ? self::word((float) $newRec->final_score) : ($revRec ? self::word((float) $revRec->final_score) : null),
                'recitation' => ($newRec ?? $revRec)?->id];
        }

        return $out;
    }

    /** «الملك ٤ – ٦» (a single ayah: «الملك ٤»). */
    public function label(array $it): string
    {
        $s = $it['s'] ?? $it['surah'];

        return $this->quran->name($s).' '.Ar::num($it['from']).($it['to'] > $it['from'] ? ' – '.Ar::num($it['to']) : '');
    }

    /** a stored 0..10 score as the one word the guardian chose (config v2.labels) */
    public static function word(float $score): string
    {
        foreach (config('v2.labels') as [$min, $w]) {
            if ($score >= $min) {
                return $w;
            }
        }

        return 'يعيده بكرة';
    }

    /** Saturday of the week containing $d (the Dar's week starts on Saturday). */
    public static function weekStart(CarbonInterface $d): Carbon
    {
        $d = Carbon::parse($d)->startOfDay();

        return $d->subDays(($d->dayOfWeek + 1) % 7);
    }
}
