<?php

namespace App\Services\Plan;

use App\Models\Child;
use App\Models\Goal;
use App\Notifications\GoalAlert;
use App\Services\Quran\QuranRepo;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** Goals & forecast (CLAUDE.md §5.4). */
class GoalService
{
    public function __construct(private QuranRepo $quran) {}

    /** [surah => [ayah_from..ayah_to]] the goal targets. */
    public function targetAyat(Goal $g): array
    {
        $t = $g->target ?? [];
        $out = [];
        switch ($g->target_type) {
            case 'surah_range':
                $a = (int) $t['from_surah'];
                $b = (int) ($t['to_surah'] ?? $a);
                foreach (range(min($a, $b), max($a, $b)) as $s) {
                    $out[$s] = [1, $this->quran->ayatCount($s)];
                }
                break;
            case 'juz_range':
                foreach (DB::table('ayat')->whereBetween('juz', [min((int) $t['from_juz'], (int) $t['to_juz']), max((int) $t['from_juz'], (int) $t['to_juz'])])
                    ->selectRaw('surah_no, MIN(ayah_no) f, MAX(ayah_no) l')->groupBy('surah_no')->get() as $r) {
                    $out[(int) $r->surah_no] = [(int) $r->f, (int) $r->l];
                }
                break;
            case 'juz':
                foreach (DB::table('ayat')->where('juz', (int) $t['juz'])->selectRaw('surah_no, MIN(ayah_no) f, MAX(ayah_no) l')->groupBy('surah_no')->get() as $r) {
                    $out[(int) $r->surah_no] = [(int) $r->f, (int) $r->l];
                }
                break;
            case 'segments':
                foreach (DB::table('segments')->whereIn('id', $t['segment_ids'] ?? [])->get() as $s) {
                    $cur = $out[$s->surah_no] ?? [$s->ayah_from, $s->ayah_to];
                    $out[$s->surah_no] = [min($cur[0], $s->ayah_from), max($cur[1], $s->ayah_to)];
                }
                break;
            default: // whole_quran
                foreach (range(1, 114) as $s) {
                    $out[$s] = [1, $this->quran->ayatCount($s)];
                }
        }

        return $out;
    }

    /** Count ayat in the target that are not fully memorised (an ayah is memorised when every segment covering it is). */
    public function remaining(Goal $g, Child $c): array
    {
        $remaining = 0;
        $pages = [];
        $total = 0;
        foreach ($this->targetAyat($g) as $s => [$f, $l]) {
            $segs = DB::table('segments')->where('child_id', $c->id)->where('surah_no', $s)->whereNull('deleted_at')->get(['ayah_from', 'ayah_to', 'status']);
            $mem = [];
            for ($a = $f; $a <= $l; $a++) {
                $mem[$a] = null;
            }
            foreach ($segs as $sg) {
                for ($a = max($f, $sg->ayah_from); $a <= min($l, $sg->ayah_to); $a++) {
                    $mem[$a] = ($mem[$a] ?? true) && $sg->status === 'memorised';
                }
            }
            $open = array_keys(array_filter($mem, fn ($v) => $v !== true));
            $total += $l - $f + 1;
            $remaining += count($open);
            if ($open) {
                foreach (DB::table('ayat')->where('surah_no', $s)->whereIn('ayah_no', $open)->distinct()->pluck('page') as $p) {
                    $pages[$p] = true;
                }
            }
        }

        return ['ayat' => $remaining, 'pages' => count($pages), 'total' => $total];
    }

    /** New ayat memorised (first_memorised reviews) per working day over the last 28 days. null = not enough data (< 7 days). */
    public function actualPace(Child $c, CarbonInterface $today): ?float
    {
        $from = Carbon::parse($today)->subDays(27)->startOfDay();
        $firstEver = DB::table('segment_reviews')->join('segments', 'segments.id', '=', 'segment_reviews.segment_id')
            ->where('segments.child_id', $c->id)->min('segment_reviews.reviewed_at');
        if (! $firstEver || Carbon::parse($firstEver)->diffInDays($today) < 7) {
            return null;
        }
        $start = Carbon::parse($firstEver)->max($from);
        $rows = DB::table('segment_reviews')->join('segments', 'segments.id', '=', 'segment_reviews.segment_id')
            ->where('segments.child_id', $c->id)->where('segment_reviews.first_memorised', true)
            ->whereBetween('segment_reviews.reviewed_at', [$start, Carbon::parse($today)->endOfDay()])
            ->get(['segments.surah_no', 'segments.ayah_from', 'segments.word_from', 'segments.ayah_to', 'segments.word_to']);
        $ayat = 0.0;
        foreach ($rows as $s) {
            if ($s->ayah_from === $s->ayah_to) {
                $ayat += ($s->word_to - $s->word_from + 1) / max(1, $this->quran->wordCount($s->surah_no, $s->ayah_from));
            } else {
                $ayat += $s->ayah_to - $s->ayah_from + 1;
            }
        }
        $wd = max(1, Calendar::count($c, $start, $today));

        return $ayat / $wd;
    }

    public function forecast(Goal $g, ?CarbonInterface $today = null): array
    {
        $today = Carbon::parse($today ?? now())->startOfDay();
        $c = $g->child;
        $rem = $this->remaining($g, $c);
        $due = Carbon::parse($g->due_date)->startOfDay();
        $daysLeft = $due->lt($today) ? 0 : ($g->days_per_week
            ? (int) max(1, floor(($today->diffInDays($due) + 1) * $g->days_per_week / 7))
            : Calendar::count($c, $today, $due));
        $pace = $daysLeft > 0 ? (int) ceil($rem['ayat'] / $daysLeft) : $rem['ayat'];
        $pagesPerDay = $rem['ayat'] > 0 && $daysLeft > 0 ? round($pace * $rem['pages'] / $rem['ayat'], 2) : 0.0;
        $actual = $this->actualPace($c, $today);
        $out = ['remaining' => $rem['ayat'], 'remaining_pages' => $rem['pages'], 'total' => $rem['total'], 'days_left' => $daysLeft,
            'daily_pace' => $pace, 'pages_per_day' => $pagesPerDay, 'actual_pace' => $actual === null ? null : round($actual, 3),
            'forecast_date' => null, 'status' => null];
        if ($rem['ayat'] === 0) {
            $out['status'] = 'done';
            $out['forecast_date'] = $today->toDateString();

            return $out;
        }
        if ($actual === null) {
            return $out; // «لسه بدري نتوقع»
        }
        if ($actual <= 0) {
            $out['status'] = 'behind';

            return $out;
        }
        $f = Calendar::addWorkingDays($c, $today, $rem['ayat'] / $actual);
        $out['forecast_date'] = $f->toDateString();
        $out['status'] = $f->lte($due) ? 'on_track' : ($f->lte($due->copy()->addDays(14)) ? 'at_risk' : 'behind');

        return $out;
    }

    /** Recompute, store and alert teacher + parents when the status worsens to at_risk/behind. */
    public function refresh(Goal $g, ?CarbonInterface $today = null): array
    {
        $f = $this->forecast($g, $today);
        $old = $g->forecast_status;
        $g->forceFill(['forecast' => $f, 'forecast_status' => $f['status'], 'forecast_date' => $f['forecast_date'],
            'status' => $f['status'] === 'done' ? 'done' : ($g->status ?? 'active')])->save();
        if (in_array($f['status'], ['at_risk', 'behind'], true) && $old !== $f['status']) {
            $c = $g->child;
            $users = $c->guardians()->get();
            if ($c->halaqa?->teacher) {
                $users->push($c->halaqa->teacher);
            }
            Notification::send($users->unique('id'), new GoalAlert($g, $f['status']));
        }

        return $f;
    }

    public static function statusLabel(?string $s): string
    {
        return ['on_track' => 'ماشي في معاده', 'at_risk' => 'محتاج يسرّع شوية', 'behind' => 'متأخر', 'done' => 'خلص الهدف', null => 'لسه بدري نتوقع'][$s] ?? 'لسه بدري نتوقع';
    }
}
