<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Services\Memory\MapData;
use App\Services\Quran\QuranRepo;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/** خريطة السور (prototype tab "السور"). Rows here; the selected-surah card is a child component (small round-trips). */
class SurahMap extends Component
{
    public Child $child;

    #[Url(except: 'j30')]
    public string $filter = 'j30';     // j30 | j29 | j28 | juzN | all

    #[Url(as: 's', except: 0)]
    public int $sel = 0;

    public int $allLoaded = 1;         // «كل السور»: juz pages loaded (30, 29, ...)

    public const FILTERS = ['j30' => 'جزء عمّ', 'j29' => 'تبارك', 'j28' => 'قد سمع', 'all' => 'كل السور'];

    public function mount(Child $child): void
    {
        $this->child = $child;
        auth()->user()->setPref('last_child_id', $child->id);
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
            $rows[] = ['n' => $n, 'name' => $quran->name($n), 'ayat' => $quran->ayatCount($n), 'cells' => array_column($all[$n] ?? [], 'c')];
        }

        return view('livewire.app.surah-map', [
            'rows' => $rows,
            'counts' => $map->counts($this->child),
            'canMore' => $this->filter === 'all' && $this->allLoaded < 30,
        ])->layout('layouts.app', ['child' => $this->child, 'tab' => 'map', 'title' => 'خريطة السور']);
    }
}
