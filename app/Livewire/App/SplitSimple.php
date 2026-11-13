<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Models\Goal;
use App\Services\Memory\SegmentationService;
use App\Services\Plan\Calendar;
use App\Services\Plan\PlanService;
use App\Services\Plan\SplitDefaults;
use App\Services\Quran\QuranRepo;
use App\Support\Ar;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * UPDATE-07 W4 «قسّم السورة» (board Split.dc.html) — two steps only: 1) «يحفظ كام آية في اليوم؟» (− / + and presets
 * سهل ٣ / متوسط ٥ / مكثّف ١٠; long ayat weighted automatically), 2) live preview of the days (memorised parts greyed,
 * «مش هيتغير»), end date, one «تمام، احفظ التقسيم». Advanced «عايز تقص بإيدك؟» = the surah's text with a ✂ between ayat
 * (only in the not-memorised part) + «قسّم آية طويلة بالكلمات». Re-splits ONLY the not-memorised part (per learner, audited).
 */
class SplitSimple extends Component
{
    public Child $child;

    #[Url(except: 0)]
    public int $surah = 0;

    public int $n = 5;

    public bool $cutMode = false;

    public array $cuts = [];

    public const PRESETS = [3 => 'سهل', 5 => 'متوسط', 10 => 'مكثّف'];

    public function mount(Child $child, ?int $surah = null): void
    {
        abort_unless(SegmentationService::canEdit(auth()->user(), $child), 403);
        $this->child = $child;
        // no surah → today's new surah, else the first surah in the learner's order (never a dead end)
        $this->surah = $surah ?: ($this->surah ?: (int) (app(PlanService::class)->build($child, now(), false)['new']['surah'] ?? \App\Services\Plan\QuranOrder::surahs($child)[0]));
        abort_unless($this->surah >= 1 && $this->surah <= 114, 404);
        $goal = Goal::where('child_id', $child->id)->where('status', 'active')->first();
        $this->n = (int) ($goal?->daily_ayat ?: app(PlanService::class)->dailyNewAyat($child, now()));
        $this->n = max(1, min(60, $this->n));
    }

    public function step(int $d): void
    {
        $this->n = max(1, min(60, $this->n + $d));
    }

    public function toggleCut(int $a): void
    {
        $this->cuts = in_array($a, $this->cuts, true) ? array_values(array_diff($this->cuts, [$a])) : array_merge($this->cuts, [$a]);
    }

    public function openCuts(SegmentationService $seg): void
    {
        $r = $seg->remainingStarts($this->child, $this->surah, 'weighted', $this->n);
        $this->cuts = $r['starts']; // start from the current preview; the user adds / removes ✂
        $this->cutMode = true;
    }

    public function save(SegmentationService $seg)
    {
        $u = auth()->user();
        abort_unless(SegmentationService::canEdit($u, $this->child), 403);
        if ($this->cutMode) {
            $seg->cutRemaining($this->child, $this->surah, $this->cuts, $u);
        } else {
            $seg->resplitRemaining($this->child, $this->surah, 'weighted', $this->n, $u);
            // the daily amount is also the plan's pace: the active goal follows (audited) and its other surahs too
            if ($g = Goal::where('child_id', $this->child->id)->where('status', 'active')->first()) {
                if ((int) $g->daily_ayat !== $this->n) {
                    PlanSetup::applyEditFor($g, $this->child, ['daily_ayat' => $this->n], 'settings');
                }
                app(SplitDefaults::class)->apply($this->child, $g->fresh(), $this->n, $u, array_values(array_diff(array_keys(app(\App\Services\Plan\GoalService::class)->targetAyat($g)), [$this->surah])));
            }
        }
        app(PlanService::class)->build($this->child, now());
        session()->flash('status', 'اتحفظ التقسيم ✓ — اللي اتحفظ قبل كده زي ما هو');

        return redirect()->route('app.plan', $this->child);
    }

    public function render(SegmentationService $seg, QuranRepo $q)
    {
        $r = $seg->remainingStarts($this->child, $this->surah, $this->cutMode ? 'cuts' : 'weighted', $this->n, $this->cuts);
        $count = $r['count'];
        $segs = $seg->segments($this->child, $this->surah);
        $splits = $seg->splitsFor($this->child, $this->surah);
        $locked = array_flip($r['locked']);
        $wc = $q->wordCounts($this->surah);
        // the preview rows: kept segments (greyed) + the new days from the starts that fall in free runs
        $rows = [];
        foreach ($segs->filter(fn ($s) => $s->status !== 'none') as $s) {
            $rows[] = ['kept' => true, 'from' => $s->ayah_from, 'to' => $s->ayah_to, 'status' => $s->status, 'wf' => $s->word_from, 'wt' => $s->word_to];
        }
        $starts = $r['starts'];
        foreach ($starts as $i => $st) {
            if (isset($locked[$st]) || isset($splits[$st])) {
                continue;
            }
            $end = ($starts[$i + 1] ?? $count + 1) - 1;
            // stop at the first locked / split ayah (the run ends there)
            for ($e = $st; $e <= $end; $e++) {
                if (isset($locked[$e]) || isset($splits[$e])) {
                    $end = $e - 1;
                    break;
                }
            }
            if ($end >= $st) {
                $rows[] = ['kept' => false, 'from' => $st, 'to' => $end, 'ayat' => $end - $st + 1];
            }
        }
        foreach ($segs->filter(fn ($s) => $s->status === 'none' && isset($splits[$s->ayah_from])) as $s) {
            $rows[] = ['kept' => false, 'from' => $s->ayah_from, 'to' => $s->ayah_to, 'ayat' => 1, 'part' => true, 'wf' => $s->word_from, 'wt' => $s->word_to];
        }
        usort($rows, fn ($a, $b) => [$a['from'], $a['wf'] ?? 1] <=> [$b['from'], $b['wf'] ?? 1]);
        $day = 0;
        foreach ($rows as &$row) {
            if (! $row['kept']) {
                $row['day'] = ++$day;
                $row['long'] = ! ($row['part'] ?? false) && $row['ayat'] < $this->n && $row['to'] < $count
                    && (array_sum(array_map(fn ($a) => (int) ($wc[$a] ?? 1), range($row['from'], $row['to']))) >= $this->n * 12.4 * 0.75);
            }
        }
        unset($row);
        $memorised = $segs->where('status', 'memorised')->sum(fn ($s) => $s->ayah_to - $s->ayah_from + 1);
        $end = $day ? Calendar::addWorkingDays($this->child, now(), $day) : null;
        $today = app(PlanService::class)->build($this->child, now(), false)['new'] ?? null;

        return view('livewire.app.split-simple', [
            'name' => $q->name($this->surah), 'count' => $count, 'memorised' => $memorised, 'rows' => $rows, 'days' => $day,
            'end' => $end ? Ar::date($end, true, false) : null, 'first' => explode(' ', $this->child->name)[0],
            'todayFrom' => ($today['surah'] ?? 0) === $this->surah ? (int) $today['from'] : null,
            'ayat' => $this->cutMode ? DB::table('ayat')->where('surah_no', $this->surah)->orderBy('ayah_no')->get(['ayah_no', 'text_uthmani']) : collect(),
            'locked' => $locked, 'splitsAyat' => $splits,
        ])->layout('layouts.app', ['child' => $this->child, 'title' => 'قسّم السورة', 'tab' => 'map']);
    }
}
