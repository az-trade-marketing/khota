<?php

namespace App\Services\Plan;

use App\Models\Child;
use App\Models\Goal;
use App\Services\Memory\SegmentationService;
use App\Services\Memory\Strength;
use App\Services\Quran\QuranRepo;
use App\Services\Settings;
use App\Support\GroupContext;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Daily plan (CLAUDE.md §5.3): new + near review (ربط) + far review (weakest). Stored per day. */
class PlanService
{
    public function __construct(private SegmentationService $seg, private QuranRepo $quran, private Settings $settings, private GoalService $goals) {}

    public function today(Child $c): array
    {
        $day = now()->toDateString();
        $gid = GroupContext::id(); // UPDATE-02 W2: a plan follows the group's goal
        $row = DB::table('daily_plans')->where('child_id', $c->id)->where('day', $day)
            ->when($gid, fn ($q) => $q->where('group_id', $gid), fn ($q) => $q->orderByDesc('updated_at'))->first();

        return $row ? json_decode($row->plan, true) : $this->build($c, now(), true);
    }

    public function build(Child $c, CarbonInterface $at, bool $store = true): array
    {
        $at = Carbon::parse($at);
        $all = $this->seg->forSurahs($c, range(1, 114));
        $order = QuranOrder::surahs($c);
        $flat = [];
        foreach ($order as $s) {
            foreach ($all[$s] ?? [] as $g) {
                $flat[] = $g;
            }
        }

        // ---- new: after the furthest memorised point along the direction
        $lastIdx = -1;
        foreach ($flat as $i => $g) {
            if ($g->status === 'memorised') {
                $lastIdx = $i;
            }
        }
        $amount = $this->dailyNewAyat($c, $at);
        $new = null;
        // UPDATE-07 W3: a day NOT among the learner's chosen «أيام الحفظ» = review only (no new portion)
        $reviewOnly = Calendar::chosen($c) !== null && ! Calendar::isWorking($c, $at);
        // UPDATE-09 W3 «الجدول»: an edit of this very day wins (off / review only / postponed / «لحد آية» / another surah)
        $ov = \Illuminate\Support\Facades\Schema::hasTable('schedule_days')
            ? DB::table('schedule_days')->where('child_id', $c->id)->where('day', $at->toDateString())->first() : null;
        $off = $ov && $ov->kind === 'off';
        if ($ov) {
            $reviewOnly = in_array($ov->kind, ['off', 'review', 'postpone'], true) ? true : ($ov->kind === 'custom' || $ov->kind === 'surah' ? false : $reviewOnly);
        }
        $next = $reviewOnly ? null : ($flat[$lastIdx + 1] ?? null);
        if (! $reviewOnly && $ov && $ov->kind === 'surah') { // the first part of that surah not memorised yet
            $next = collect($flat)->first(fn ($g) => $g->surah_no === (int) $ov->surah && $g->status !== 'memorised') ?? $next;
        }
        if ($next) {
            $count = $this->quran->ayatCount($next->surah_no);
            $from = $next->ayah_from;
            $fixed = Goal::where('child_id', $c->id)->where('status', 'active')->whereNotNull('daily_ayat')->exists();
            if ($next->word_from > 1) {
                $to = $next->ayah_to; // a part of a split ayah = its own item
            } elseif (! $fixed && \App\Models\SegmentPlan::where('child_id', $c->id)->where('surah_no', $next->surah_no)->exists()) {
                $to = $next->ayah_to; // UPDATE-04 W6: the learner's OWN split of this surah = his daily portion (unless a fixed daily amount)
            } else {
                $to = min($count, $from + $amount - 1);
            }
            if ($ov && $ov->kind === 'custom' && $ov->to_ayah && $next->word_from <= 1) {
                $to = max($from, min($count, (int) $ov->to_ayah)); // «لحد آية …»
            }
            $pages = DB::table('ayat')->where('surah_no', $next->surah_no)->whereBetween('ayah_no', [$from, $to])->distinct()->count('page');
            $new = ['surah' => $next->surah_no, 'name' => $this->quran->name($next->surah_no), 'from' => $from, 'to' => $to,
                'wf' => $next->word_from, 'wt' => $next->ayah_to === $to ? $next->word_to : $this->quran->wordCount($next->surah_no, $to),
                'ayat' => $to - $from + 1, 'pages' => $pages];
        }

        // ---- near review: memorised in the last N days
        $nearDays = (int) $this->settings->get('near_review_days', 7);
        $cap = (int) $this->settings->get('daily_review_segments_cap', 12);
        $mem = collect($flat)->filter(fn ($g) => $g->status === 'memorised');
        $near = $mem->filter(fn ($g) => ! $g->prior_balance && $g->memorised_at && $g->memorised_at->gte($at->copy()->subDays($nearDays)))->take($cap)->values();
        $nearIds = $near->pluck('id')->all();

        // ---- far review: N weakest memorised not in near; ties → oldest last_reviewed_at
        $n = $c->far_review_daily ?? (int) $this->settings->get('far_review_daily', 3);
        $far = $mem->reject(fn ($g) => in_array($g->id, $nearIds, true))
            ->map(fn ($g) => ['g' => $g, 's' => Strength::of($g, $at)])
            ->sort(fn ($a, $b) => [$a['s'], $a['g']->last_reviewed_at?->getTimestamp() ?? 0] <=> [$b['s'], $b['g']->last_reviewed_at?->getTimestamp() ?? 0])
            ->take(max(0, min($n, $cap - $near->count())))->pluck('g')->values();

        $item = fn ($g) => ['id' => $g->id, 'surah' => $g->surah_no, 'name' => $this->quran->name($g->surah_no), 'from' => $g->ayah_from, 'to' => $g->ayah_to,
            'wf' => $g->word_from, 'wt' => $g->word_to, 's' => Strength::of($g, $at), 'c' => Strength::category(Strength::of($g, $at))];
        if ($off) { // «إجازة»: nothing at all that day
            $near = collect();
            $far = collect();
        }
        $plan = ['day' => $at->toDateString(), 'computed_at' => now()->toIso8601String(), 'new' => $new, 'new_amount' => $amount, 'review_only' => $reviewOnly, 'off' => $off,
            'near' => $near->map($item)->all(), 'far' => $far->map($item)->all(), 'direction' => QuranOrder::direction($c)];
        if ($store) {
            DB::table('daily_plans')->updateOrInsert(['child_id' => $c->id, 'day' => $at->toDateString(), 'group_id' => GroupContext::id()], ['plan' => json_encode($plan, JSON_UNESCAPED_UNICODE), 'updated_at' => now(), 'created_at' => now()]);
        }

        return $plan;
    }

    /** Goal daily pace (if an active goal exists) else the age-band default (pages/month → ayat/working day). */
    public function dailyNewAyat(Child $c, CarbonInterface $at): int
    {
        $cap = (int) $this->settings->get('daily_new_ayat_cap', 20);
        $goal = Goal::where('child_id', $c->id)->where('status', 'active')->orderBy('due_date')->first();
        if ($goal && $goal->daily_ayat) { // UPDATE-04 W6: a fixed daily amount chosen in «عدّل الهدف»
            return max(1, min($cap, (int) $goal->daily_ayat));
        }
        if ($goal) {
            $f = $goal->forecast ?: $this->goals->forecast($goal, $at);
            if (($f['daily_pace'] ?? 0) > 0) {
                return max(1, min($cap, (int) $f['daily_pace']));
            }
        }
        $band = AgeBands::for($c, $at);
        $pagesMonth = (float) ($band->expected_pages_month ?? 4);
        $wd = max(1, Calendar::count($c, Carbon::parse($at)->startOfMonth(), Carbon::parse($at)->endOfMonth()));
        $avgAyatPerPage = 6236 / 604;

        return max(1, min($cap, (int) round($pagesMonth / $wd * $avgAyatPerPage)));
    }
}
