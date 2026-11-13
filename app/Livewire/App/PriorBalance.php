<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Models\Segment;
use App\Services\Memory\PriorBalanceService;
use App\Services\Plan\QuranOrder;
use App\Services\Quran\QuranRepo;
use App\Support\Ar;
use Livewire\Attributes\Url;
use Livewire\Component;

/** UPDATE-02 W1 «حافظ إيه قبل كده؟» — prior balance picker (child page + onboarding step 2). */
class PriorBalance extends Component
{
    public Child $child;

    /** surah => ['from' => int, 'to' => int, 'level' => strong|review|weak] */
    public array $picks = [];

    public string $level = 'strong';

    public string $q = '';

    #[Url]
    public bool $onboarding = false;

    public ?int $open = null; // surah whose «جزء منها» editor is open

    public bool $showAll = false; // unpicked surahs are listed only on search or «اعرض كل السور»

    public function mount(Child $child, PriorBalanceService $svc): void
    {
        abort_unless(PriorBalanceService::canEdit(auth()->user(), $child), 403);
        $this->child = $child;
        $this->picks = $svc->picks($child);
    }

    private function quran(): QuranRepo
    {
        return app(QuranRepo::class);
    }

    public function setLevel(string $l): void
    {
        if (isset(PriorBalanceService::LEVELS[$l])) {
            $this->level = $l;
        }
    }

    /** Toggle a whole juz (quick picks use their juz too). */
    public function toggleJuz(int $juz): void
    {
        $ranges = app(PriorBalanceService::class)->juzRanges(max(1, min(30, $juz)));
        if ($this->juzOn($juz)) {
            foreach ($ranges as $s => [$f, $t]) {
                $p = $this->picks[$s] ?? null;
                if (! $p) {
                    continue;
                }
                // remove only the juz's part of the surah's range
                if ($f <= $p['from'] && $t >= $p['to']) {
                    unset($this->picks[$s]);
                } elseif ($f <= $p['from']) {
                    $this->picks[$s]['from'] = $t + 1;
                } elseif ($t >= $p['to']) {
                    $this->picks[$s]['to'] = $f - 1;
                }
            }

            return;
        }
        foreach ($ranges as $s => [$f, $t]) {
            $p = $this->picks[$s] ?? null;
            $this->picks[$s] = $p ? ['from' => min($p['from'], $f), 'to' => max($p['to'], $t), 'level' => $p['level']] : ['from' => $f, 'to' => $t, 'level' => $this->level];
        }
    }

    public function juzOn(int $juz): bool
    {
        $ranges = app(PriorBalanceService::class)->juzRanges($juz);

        return $ranges && collect($ranges)->every(fn ($r, $s) => isset($this->picks[$s]) && $this->picks[$s]['from'] <= $r[0] && $this->picks[$s]['to'] >= $r[1]);
    }

    public function toggleSurah(int $s): void
    {
        if ($s < 1 || $s > 114) {
            return;
        }
        if (isset($this->picks[$s])) {
            unset($this->picks[$s]);
            $this->open = null;
        } else {
            $this->picks[$s] = ['from' => 1, 'to' => $this->quran()->ayatCount($s), 'level' => $this->level];
        }
    }

    /** One chip per row: tap cycles متين → محتاج مراجعة → ضعيف. */
    public function cycleLevel(int $s): void
    {
        if (isset($this->picks[$s])) {
            $keys = array_keys(PriorBalanceService::LEVELS);
            $this->picks[$s]['level'] = $keys[(array_search($this->picks[$s]['level'], $keys, true) + 1) % count($keys)];
        }
    }

    public function levelAll(string $l): void
    {
        if (isset(PriorBalanceService::LEVELS[$l])) {
            foreach ($this->picks as $s => $p) {
                $this->picks[$s]['level'] = $l;
            }
            $this->level = $l;
        }
    }

    public function pickLevel(int $s, string $l): void
    {
        if (isset($this->picks[$s], PriorBalanceService::LEVELS[$l])) {
            $this->picks[$s]['level'] = $l;
        }
    }

    public function setRange(int $s, $from, $to): void
    {
        if (! isset($this->picks[$s])) {
            return;
        }
        $n = $this->quran()->ayatCount($s);
        $f = max(1, min($n, (int) Ar::toWestern((string) $from) ?: 1));
        $t = max($f, min($n, (int) Ar::toWestern((string) $to) ?: $n));
        $this->picks[$s]['from'] = $f;
        $this->picks[$s]['to'] = $t;
        $this->open = null;
    }

    public function save(PriorBalanceService $svc)
    {
        $res = $svc->save($this->child, auth()->user(), $this->picks);
        if ($this->onboarding) {
            return redirect()->route('app.plan.setup', $this->child); // UPDATE-07 W3: onboarding step 3 = «خطة الحفظ»
        }
        session()->flash('status', 'اتسجل الرصيد السابق ✓ ('.Ar::digits($res['surahs']).' سورة)');

        return redirect()->route('app.map', $this->child);
    }

    public function render()
    {
        $quran = $this->quran();
        $needle = Ar::normalize($this->q);
        $rows = [];
        $more = [];
        foreach (QuranOrder::surahs($this->child) as $s) {
            $row = ['no' => $s, 'name' => $quran->name($s), 'n' => $quran->ayatCount($s), 'pick' => $this->picks[$s] ?? null];
            if ($row['pick']) {
                $rows[] = $row;
            } elseif ($needle !== '' ? (str_contains(Ar::normalize($row['name']), $needle) || (string) $s === $needle) : $this->showAll) {
                $more[] = $row;
            }
        }
        $juz = [];
        for ($j = 1; $j <= 30; $j++) {
            $juz[$j] = $this->juzOn($j);
        }
        // «اختبار تحديد مستوى»: a random prior segment (only once saved)
        $test = Segment::where('child_id', $this->child->id)->where('prior_balance', true)->inRandomOrder()->first();

        return view('livewire.app.prior-balance', [
            'rows' => $rows, 'more' => $more, 'juz' => $juz, 'test' => $test, 'levels' => PriorBalanceService::LEVELS, 'quick' => PriorBalanceService::QUICK,
            'ayatTotal' => collect($this->picks)->sum(fn ($p) => $p['to'] - $p['from'] + 1),
        ])->layout('layouts.app', ['title' => 'حافظ إيه قبل كده؟', 'child' => $this->child]);
    }
}
