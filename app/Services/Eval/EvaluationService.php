<?php

namespace App\Services\Eval;

use App\Models\Child;
use App\Models\Evaluation;
use App\Services\Deeds\DeedService;
use App\Services\Memory\Strength;
use App\Services\Plan\AgeBands;
use App\Services\Plan\Calendar;
use App\Support\GroupConfig;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Monthly evaluation (CLAUDE.md §5.5). */
class EvaluationService
{
    public const MIN_GROUP = 5;

    /** Pure combination: Σ(score × weight) / Σ(active weights), rounded. */
    public static function combine(array $scores, array $weights): int
    {
        $sum = 0.0;
        $w = 0.0;
        foreach ($weights as $k => $wt) {
            if ($wt > 0 && array_key_exists($k, $scores)) {
                $sum += $scores[$k] * $wt;
                $w += $wt;
            }
        }

        return $w > 0 ? (int) round($sum / $w) : 0;
    }

    public static function level(int $final): array
    {
        $l = GroupConfig::table('eval_levels')->where('min_score', '<=', $final)->orderByDesc('min_score')->first();

        return ['name' => $l->name_ar ?? '', 'color' => $l->color ?? '#55645D'];
    }

    public static function activeWeights(): array
    {
        return GroupConfig::table('eval_components')->where('active', true)->pluck('weight', 'key')->map(fn ($v) => (int) $v)->all();
    }

    public static function period(string $period): array
    {
        $from = Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfDay();
        $to = $from->copy()->endOfMonth();

        return [$from, $to->min(now()->endOfDay())];
    }

    // ---------------------------------------------------------------- components

    public function quality(Child $c, Carbon $from, Carbon $to): array
    {
        $r = DB::table('recitations')->where('child_id', $c->id)->whereBetween('recorded_at', [$from, $to])->selectRaw('AVG(final_score) a, COUNT(*) n')->first();

        return ['score' => $r->n ? round((float) $r->a * 10, 1) : 0.0, 'count' => (int) $r->n, 'avg' => $r->n ? round((float) $r->a, 2) : null];
    }

    /** Pages memorised in the period measured by words: Σ_pages(new words on page / words on page). */
    public function pagesMemorised(Child $c, Carbon $from, Carbon $to): float
    {
        $segs = DB::table('segment_reviews')->join('segments', 'segments.id', '=', 'segment_reviews.segment_id')
            ->where('segments.child_id', $c->id)->where('segment_reviews.first_memorised', true)
            ->whereBetween('segment_reviews.reviewed_at', [$from, $to])
            ->get(['segments.surah_no', 'segments.ayah_from', 'segments.word_from', 'segments.ayah_to', 'segments.word_to']);
        $perPage = [];
        foreach ($segs as $s) {
            $q = DB::table('ayah_words')->where('surah_no', $s->surah_no)
                ->where(function ($w) use ($s) {
                    $w->where(fn ($x) => $x->where('ayah_no', '>', $s->ayah_from)->where('ayah_no', '<', $s->ayah_to))
                        ->orWhere(fn ($x) => $x->where('ayah_no', $s->ayah_from)->where('ayah_no', '<', $s->ayah_to)->where('word_no', '>=', $s->word_from))
                        ->orWhere(fn ($x) => $x->where('ayah_no', $s->ayah_to)->where('ayah_no', '>', $s->ayah_from)->where('word_no', '<=', $s->word_to))
                        ->orWhere(fn ($x) => $x->where('ayah_no', $s->ayah_from)->where('ayah_no', $s->ayah_to)->whereBetween('word_no', [$s->word_from, $s->word_to]));
                })->selectRaw('page, COUNT(*) n')->groupBy('page')->pluck('n', 'page');
            foreach ($q as $p => $n) {
                $perPage[$p] = ($perPage[$p] ?? 0) + $n;
            }
        }
        $total = 0.0;
        foreach ($perPage as $p => $n) {
            $wp = Cache::rememberForever("quran:page-words:$p", fn () => DB::table('ayah_words')->where('page', $p)->count());
            $total += $wp ? min(1.0, $n / $wp) : 0;
        }

        return round($total, 2);
    }

    /** Average strength of all memorised segments at period end (reviews replayed up to $to). */
    public function retention(Child $c, Carbon $to): array
    {
        // segment set as of $to, per surah: if the surah was re-segmented after $to, the rows replaced then are the
        // ones that existed at $to; otherwise the current rows (materialised lazily, so created_at is not meaningful).
        $rows = DB::table('segments')->where('child_id', $c->id)->where(fn ($q) => $q->whereNull('deleted_at')->orWhere('deleted_at', '>', $to))
            ->get(['id', 'surah_no', 'created_at', 'deleted_at'])->groupBy('surah_no');
        $segs = collect();
        foreach ($rows as $list) {
            $replacedAfter = $list->whereNotNull('deleted_at');
            $segs = $segs->merge(($replacedAfter->isNotEmpty() ? $replacedAfter : $list)->pluck('id'));
        }
        if ($segs->isEmpty()) {
            return ['score' => 0.0, 'segments' => 0];
        }
        $last = DB::table('segment_reviews')->whereIn('segment_id', $segs)->where('reviewed_at', '<=', $to)
            ->orderBy('segment_id')->orderBy('reviewed_at')->orderBy('id')->get(['segment_id', 'score_used', 'stability_after', 'status_before', 'first_memorised', 'reviewed_at'])
            ->groupBy('segment_id')->map->last();
        // segments that inherited a memorised state on re-segmentation carry it on the row itself
        $inherited = DB::table('segments')->whereIn('id', $segs)->where('status', 'memorised')->whereNotNull('last_reviewed_at')->where('last_reviewed_at', '<=', $to)->get()->keyBy('id');
        $sum = 0.0;
        $n = 0;
        foreach ($segs as $id) {
            if ($rv = $last->get($id)) {
                $mem = $rv->status_before === 'memorised' || $rv->first_memorised || (float) $rv->score_used >= 6;
                if (! $mem) {
                    continue;
                }
                $sum += Strength::value((float) $rv->score_used / 10, Strength::elapsedDays(Carbon::parse($rv->reviewed_at), $to), (float) $rv->stability_after);
                $n++;
            } elseif ($s = $inherited->get($id)) {
                $sum += Strength::of($s, $to) ?? 0;
                $n++;
            }
        }

        return ['score' => $n ? round($sum / $n * 100, 1) : 0.0, 'segments' => $n];
    }

    public function commitment(Child $c, Carbon $from, Carbon $to): array
    {
        if ($c->halaqa_id) {
            $sessions = DB::table('attendance')->where('halaqa_id', $c->halaqa_id)->whereBetween('date', [$from->toDateString(), $to->toDateString()])->distinct()->count('date');
            $att = DB::table('attendance')->where('halaqa_id', $c->halaqa_id)->where('child_id', $c->id)->whereBetween('date', [$from->toDateString(), $to->toDateString()])
                ->whereIn('status', ['present', 'late', 'excused'])->count();

            return ['score' => $sessions ? round(min(1, $att / $sessions) * 100, 1) : 0.0, 'attended' => $att, 'scheduled' => $sessions];
        }
        $start = $c->joined_at && $c->joined_at->gt($from) ? Carbon::parse($c->joined_at) : $from;
        $expected = Calendar::count($c, $start, $to);
        $days = DB::table('recitations')->where('child_id', $c->id)->whereBetween('recorded_at', [$from, $to])->selectRaw('DATE(recorded_at) d')->distinct()->get()->count();

        return ['score' => $expected ? round(min(1, $days / $expected) * 100, 1) : 0.0, 'attended' => $days, 'scheduled' => $expected];
    }

    // ---------------------------------------------------------------- calc

    public function calculate(Child $c, string $period): ?Evaluation
    {
        $ev = Evaluation::firstOrNew(['child_id' => $c->id, 'period' => $period]);
        if ($ev->locked_at) {
            return $ev; // locked evaluations keep their stored copies
        }
        [$from, $to] = self::period($period);
        $band = AgeBands::for($c, $from->copy()->endOfMonth());
        $quality = $this->quality($c, $from, $to);
        $pages = $this->pagesMemorised($c, $from, $to);
        $expected = (float) ($band->expected_pages_month ?? 0);
        $achievement = $expected > 0 ? min(100, round($pages / $expected * 100, 1)) : 0.0;
        $retention = $this->retention($c, $to);
        $commit = $this->commitment($c, $from, $to);
        $scores = ['quality' => $quality['score'], 'achievement' => $achievement, 'retention' => $retention['score'], 'commitment' => $commit['score']];
        if (Schema::hasTable('deed_logs')) {   // UPDATE-01 W7: optional «العبادات والطاعات» (weight 0 by default)
            $scores['worship'] = (float) app(DeedService::class)->summary($c, $from, $to)['percent'];
        }
        $weights = self::activeWeights();
        $final = self::combine($scores, $weights);
        $lvl = self::level($final);
        $ev->fill([
            'age_band_id' => $band->id ?? null, 'components' => $scores, 'weights' => $weights,
            'details' => ['recitations' => $quality['count'], 'avg_score' => $quality['avg'], 'pages' => $pages, 'expected_pages' => $expected,
                'achievement_raw' => $expected > 0 ? round($pages / $expected * 100) : null, 'retention_segments' => $retention['segments'],
                'attended' => $commit['attended'], 'scheduled' => $commit['scheduled'], 'age' => $c->ageAt($from->copy()->endOfMonth())],
            'final_score' => $final, 'level' => $lvl['name'], 'level_color' => $lvl['color'], 'calculated_at' => now(),
        ])->save();

        return $ev;
    }

    /** Recompute every unlocked evaluation of a period (+ percentiles). */
    public function calculateAll(string $period): int
    {
        $n = 0;
        Child::where('status', 'active')->with('halaqa')->chunkById(50, function ($cs) use ($period, &$n) {
            foreach ($cs as $c) {
                $this->calculate($c, $period);
                $n++;
            }
        });
        $this->percentiles($period);

        return $n;
    }

    /** % of children in the same group with a lower final (age band / halaqa / dar); only for groups ≥ 5. */
    public function percentiles(string $period): void
    {
        $evs = Evaluation::where('period', $period)->with('child:id,halaqa_id')->get();
        $pct = function ($group, $e) {
            if ($group->count() < self::MIN_GROUP) {
                return null;
            }
            $lower = $group->filter(fn ($x) => $x->final_score < $e->final_score)->count();

            return (int) round($lower / $group->count() * 100);
        };
        $byBand = $evs->groupBy('age_band_id');
        $byHalaqa = $evs->filter(fn ($e) => $e->child?->halaqa_id)->groupBy(fn ($e) => $e->child->halaqa_id);
        foreach ($evs as $e) {
            if ($e->locked_at) {
                continue;
            }
            $hg = $e->child?->halaqa_id ? $byHalaqa->get($e->child->halaqa_id, collect()) : collect();
            $e->forceFill([
                'percentile_age' => $pct($byBand->get($e->age_band_id, collect()), $e),
                'percentile_halaqa' => $hg->isEmpty() ? null : $pct($hg, $e),
                'percentile_dar' => $pct($evs, $e),
                'group_sizes' => ['age' => $byBand->get($e->age_band_id, collect())->count(), 'halaqa' => $hg->count(), 'dar' => $evs->count()],
            ])->save();
        }
    }

    /** Recalc every unlocked evaluation (after the admin changes bands/weights/levels). */
    public function recalcUnlocked(): int
    {
        $periods = Evaluation::whereNull('locked_at')->distinct()->pluck('period');
        $n = 0;
        foreach ($periods as $p) {
            foreach (Evaluation::where('period', $p)->whereNull('locked_at')->with('child.halaqa')->get() as $e) {
                if ($e->child) {
                    $this->calculate($e->child, $p);
                    $n++;
                }
            }
            $this->percentiles($p);
        }

        return $n;
    }
}
