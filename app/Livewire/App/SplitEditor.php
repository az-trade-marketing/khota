<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Services\Memory\SegmentationService;
use App\Services\Memory\SegmentBuilder;
use App\Services\Quran\QuranRepo;
use App\Services\Settings;
use App\Support\Ar;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/** «قسّم الآية» — word-level split of one ayah (CLAUDE.md §5.1). Words come from `ayah_words` (never typed). */
class SplitEditor extends Component
{
    public Child $child;

    public int $surah;

    #[Url]
    public int $ayah = 0;

    public array $cuts = [];

    public string $error = '';

    public function mount(Child $child, int $surah): void
    {
        abort_unless(SegmentationService::canEdit(auth()->user(), $child), 403);
        abort_unless($surah >= 1 && $surah <= 114, 404);
        $this->child = $child;
        $this->surah = $surah;
        if ($this->ayah) {
            $this->loadCuts();
        }
    }

    public function choose(int $a): void
    {
        $this->ayah = max(1, min(app(QuranRepo::class)->ayatCount($this->surah), $a));
        $this->error = '';
        $this->loadCuts();
    }

    private function loadCuts(): void
    {
        $this->cuts = app(SegmentationService::class)->splitsFor($this->child, $this->surah)[$this->ayah] ?? [];
    }

    public function suggest(Settings $s): void
    {
        $words = DB::table('ayah_words')->where(['surah_no' => $this->surah, 'ayah_no' => $this->ayah])->orderBy('word_no')->get(['word_no', 'has_waqf']);
        $this->cuts = SegmentBuilder::suggestCuts($words->count(), $words->where('has_waqf', true)->pluck('word_no')->map(fn ($v) => (int) $v)->all(),
            (int) $s->get('ayah_part_words', 30), (int) $s->get('min_part_words', 3));
        if (! $this->cuts) {
            $this->error = 'الآية دي قصيرة — مفيش تقسيم مقترح.';
        }
    }

    public function save(SegmentationService $svc): void
    {
        $this->error = '';
        try {
            $svc->setSplit($this->child, $this->surah, $this->ayah, array_map('intval', $this->cuts), auth()->user());
            $this->dispatch('toast', msg: $this->cuts ? 'اتقسمت الآية ✓ — كل جزء بقى لوحده في الخريطة' : 'اتمسح التقسيم ✓');
        } catch (\InvalidArgumentException) {
            $this->error = 'كل جزء لازم يبقى '.Ar::digits(app(Settings::class)->get('min_part_words', 3)).' كلمات على الأقل.';
        } catch (AuthorizationException) {
            $this->error = 'مش مسموحلك تقسّم.';
        }
    }

    public function render(QuranRepo $quran, Settings $s)
    {
        $long = (int) $s->get('long_ayah_words', 40);
        $words = $this->ayah ? DB::table('ayah_words')->where(['surah_no' => $this->surah, 'ayah_no' => $this->ayah])->orderBy('word_no')->get(['word_no', 'text', 'has_waqf'])->all() : [];

        return view('livewire.app.split-editor', [
            'name' => $quran->name($this->surah),
            'ayat' => $quran->ayatCount($this->surah),
            'longAyat' => collect($quran->wordCounts($this->surah))->filter(fn ($c) => $c > $long)->keys()->all(),
            'splitAyat' => array_keys(app(SegmentationService::class)->splitsFor($this->child, $this->surah)),
            'words' => $words,
            'minPart' => (int) $s->get('min_part_words', 3),
        ])->layout('layouts.app', ['child' => $this->child, 'tab' => 'map', 'title' => 'قسّم الآية', 'quranFont' => true]);
    }
}
