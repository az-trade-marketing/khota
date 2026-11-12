<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Services\Memory\MapData;
use App\Services\Plan\PlanService;
use App\Services\Quran\QuranRepo;
use App\Support\Ar;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/** خريطة السور (prototype tab "السور"). Rows here; the selected-surah card is a child component (small round-trips). */
class SurahMap extends Component
{
    public Child $child;

    #[Url(except: '')]
    public string $filter = '';        // j30 | j29 | j28 | juzN | all ('' = the child's current juz)

    /** UPDATE-03 W7 status chips: '' الكل · learning بيتحفظ · review مراجعة · none لسه */
    #[Url(as: 'st', except: '')]
    public string $st = '';

    #[Url(as: 's', except: 0)]
    public int $sel = 0;

    public int $allLoaded = 1;

    public string $q = '';             // search by surah name / number across all 114         // «كل السور»: juz pages loaded (30, 29, ...)

    public const FILTERS = ['j30' => 'جزء عمّ', 'j29' => 'تبارك', 'j28' => 'قد سمع', 'all' => 'كل السور'];

    public function mount(Child $child): void
    {
        $this->child = $child;
        auth()->user()->setPref('last_child_id', $child->id);
        if ($this->filter === '') {   // UPDATE-01 W12: default = the juz the child is memorising now
            $new = app(PlanService::class)->today($child)['new'] ?? null;
            $j = $new ? (int) DB::table('ayat')->where(['surah_no' => $new['surah'], 'ayah_no' => $new['from']])->value('juz') : 30;
            $this->filter = ['30' => 'j30', '29' => 'j29', '28' => 'j28'][(string) $j] ?? 'juz'.$j;
        }
        if (! $this->sel) {
            $this->sel = $this->defaultSelection();
        }
    }

    private function defaultSelection(): int
    {
        $list = $this->surahList();

        return $list[0] ?? 114;
    }

    public function setFilter(string $f): void
    {
        if (isset(self::FILTERS[$f]) || preg_match('/^juz([1-9]|[12]\d|30)$/', $f)) {
            $this->filter = $f;
            $this->allLoaded = 1;
        }
    }

    #[On('map-changed')]
    public function refreshMap(): void
    {
        // re-render rows + tiles after a segmentation change
    }

    public function more(): void
    {
        $this->allLoaded = min(30, $this->allLoaded + 1);
    }

    /** Surah numbers to show, descending (من الناس للبقرة), per prototype. */
    public function surahList(): array
    {
        $q = app(QuranRepo::class);
        if (trim($this->q) !== '') {
            $needle = Ar::normalize($this->q);
            $num = (int) Ar::toWestern(trim($this->q));
            $hits = collect($q->surahs())->filter(fn ($s) => ($num && (int) $s['id'] === $num) || str_contains($s['name_normalized'], $needle))->keys()->map(fn ($v) => (int) $v)->sortDesc()->values()->all();

            return $hits;
        }
        $juzs = match (true) {
            $this->filter === 'j30' => [30],
            $this->filter === 'j29' => [29],
            $this->filter === 'j28' => [28],
            str_starts_with($this->filter, 'juz') => [(int) substr($this->filter, 3)],
            default => range(30, 31 - $this->allLoaded),
        };
        $list = [];
        foreach ($juzs as $j) {
            foreach (array_reverse($q->surahsInJuz($j)) as $s) {
                $list[$s] = $s;
            }
        }
        krsort($list);

        return array_values($list);
    }

    public function render(MapData $map, QuranRepo $quran)
    {
        $all = $map->all($this->child);
        $rows = [];
        foreach ($this->surahList() as $n) {
            $segs = $all[$n] ?? [];
            $mem = array_values(array_filter($segs, fn ($g) => $g['status'] === 'memorised'));
            $memAyat = array_sum(array_map(fn ($g) => $g['to'] - $g['from'] + 1, $mem));
            if (! $mem) {
                $state = 'none';
            } elseif (count($mem) < count($segs)) {
                $state = 'learning';
            } else {
                $worst = collect($mem)->sortBy(fn ($g) => $g['s'] ?? 0)->first();
                $state = $worst['c'] === 'strong' ? 'strong' : ($worst['c'] === 'review' ? 'review' : 'weak');
            }
            $avg = $mem ? collect($mem)->avg('s') : null;
            $rows[] = ['n' => $n, 'name' => $quran->name($n), 'ayat' => $quran->ayatCount($n), 'cells' => array_column($segs, 'c'),
                'state' => $state, 'avg' => $avg, 'memAyat' => min($memAyat, $quran->ayatCount($n))];
        }
        if ($this->st !== '') {
            $rows = array_values(array_filter($rows, fn ($r) => $this->st === 'review' ? in_array($r['state'], ['review', 'weak'], true) : $r['state'] === $this->st));
        }
        // summary (whole Quran, not the filtered list)
        $fullSurahs = collect($all)->filter(fn ($segs) => $segs && collect($segs)->every(fn ($g) => $g['status'] === 'memorised'));
        $memAll = collect($all)->flatten(1)->filter(fn ($g) => $g['status'] === 'memorised');
        $summary = ['surahs' => $fullSurahs->count(),
            'review' => $fullSurahs->filter(fn ($segs) => collect($segs)->contains(fn ($g) => in_array($g['c'], ['review', 'weak'], true)))->count(),
            'strength' => $memAll->isNotEmpty() ? (int) round($memAll->avg('s') * 100) : null];

        // «محتاج مراجعة النهارده»: the 3 weakest memorised parts
        $weak = collect($all)->flatMap(fn ($segs, $n) => collect($segs)->filter(fn ($g) => $g['s'] !== null)->map(fn ($g) => $g + ['n' => $n]))
            ->sortBy('s')->take(3)->values()->all();

        return view('livewire.app.surah-map', [
            'rows' => $rows, 'weak' => $weak, 'summary' => $summary,
            'counts' => $map->counts($this->child),
            'canMore' => $this->filter === 'all' && $this->allLoaded < 30 && trim($this->q) === '',
        ])->layout('layouts.app', ['child' => $this->child, 'tab' => 'map', 'title' => 'خريطة السور']);
    }
}
