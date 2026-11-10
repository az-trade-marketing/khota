<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Models\RecitationError;
use App\Services\Memory\MapData;
use App\Services\Memory\Strength;
use App\Services\Quran\MushafData;
use App\Services\Quran\QuranRepo;
use App\Support\Ar;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * المصحف (CLAUDE.md §7): surah view (continuous, loaded in page chunks) or Madani page view; one section in the DOM.
 * Strength overlay toggle; ayah sheet; last position per user.
 */
class Mushaf extends Component
{
    public Child $child;

    #[Url]
    public string $mode = 'surah';     // surah|page

    #[Url]
    public int $surah = 0;

    #[Url]
    public int $page = 0;

    public int $chunks = 1;            // surah view: page windows loaded (CHUNK pages each)

    public bool $overlay = true;

    public ?string $sheet = null;      // "s:a"

    public const CHUNK = 3;

    protected function pref(string $k, mixed $d = null): mixed
    {
        return auth()->user() ? auth()->user()->pref($k, $d) : (($this->child->prefs ?? [])[$k] ?? $d);
    }

    protected function setPref(string $k, mixed $v): void
    {
        if (auth()->user()) {
            auth()->user()->setPref($k, $v);
        } else {
            $this->child->forceFill(['prefs' => array_merge($this->child->prefs ?? [], [$k => $v])])->saveQuietly();
        }
    }

    public function mount(Child $child): void
    {
        $this->child = $child;
        $last = $this->pref('mushaf_last', []);
        $this->overlay = (bool) $this->pref('mushaf_overlay', true);
        if (! $this->surah && ! $this->page) {
            $this->mode = $last['mode'] ?? 'surah';
            $this->surah = (int) ($last['surah'] ?? 1);
            $this->page = (int) ($last['page'] ?? 1);
        }
        if ($this->mode === 'page' && $this->page && ! $this->surah) {
            $this->surah = (int) (DB::table('ayat')->where('page', $this->page)->orderBy('id')->value('surah_no') ?: 1);
        }
        $this->normalize();
    }

    private function normalize(): void
    {
        $this->mode = $this->mode === 'page' ? 'page' : 'surah';
        $this->surah = max(1, min(114, $this->surah ?: 1));
        $this->page = max(1, min(604, $this->page ?: (int) (app(QuranRepo::class)->surah($this->surah)['page_start'] ?? 1)));
        $this->setPref('mushaf_last', ['mode' => $this->mode, 'surah' => $this->surah, 'page' => $this->page]);
    }

    public function goSurah(int $n): void
    {
        $this->mode = 'surah';
        $this->surah = $n;
        $this->page = 0;
        $this->chunks = 1;
        $this->sheet = null;
        $this->normalize();
    }

    public function goPage(int $p): void
    {
        $this->mode = 'page';
        $this->page = $p;
        $this->sheet = null;
        $ay = DB::table('ayat')->where('page', $p)->orderBy('id')->value('surah_no');
        $this->surah = (int) ($ay ?: $this->surah);
        $this->normalize();
    }

    public function goJuz(int $j, MushafData $m): void
    {
        $this->goPage($m->juzStartPage(max(1, min(30, $j))));
    }

    public function goHizb(int $h, MushafData $m): void
    {
        $this->goPage($m->hizbStartPage(max(1, min(60, $h))));
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode;
        $this->chunks = 1;
        $this->normalize();
    }

    public function more(): void
    {
        $this->chunks++;
    }

    public function toggleOverlay(): void
    {
        $this->overlay = ! $this->overlay;
        $this->setPref('mushaf_overlay', $this->overlay);
    }

    public function openAyah(string $key): void
    {
        $this->sheet = preg_match('/^\d{1,3}:\d{1,3}$/', $key) ? $key : null;
    }

    private function sheetData(): ?array
    {
        if (! $this->sheet) {
            return null;
        }
        [$s, $a] = array_map('intval', explode(':', $this->sheet));
        $segs = collect(app(MapData::class)->all($this->child)[$s] ?? [])->filter(fn ($g) => $g['from'] <= $a && $g['to'] >= $a);
        $weak = $segs->sortBy(fn ($g) => $g['s'] ?? -1)->first();
        $errors = RecitationError::query()->join('recitations', 'recitations.id', '=', 'recitation_errors.recitation_id')
            ->join('error_types', 'error_types.id', '=', 'recitation_errors.error_type_id')
            ->where('recitations.child_id', $this->child->id)->where('recitations.surah_no', $s)->where('recitation_errors.ayah_no', $a)
            ->orderByDesc('recitations.recorded_at')->limit(6)
            ->get(['error_types.name_ar', 'error_types.color', 'recitations.recorded_at', 'recitation_errors.word_no']);

        return [
            's' => $s, 'a' => $a, 'name' => app(QuranRepo::class)->name($s),
            'strength' => $weak['s'] ?? null, 'cat' => $weak['c'] ?? 'none', 'last' => $weak['last'] ?? null,
            'errors' => $errors,
        ];
    }

    public function render(MushafData $m, QuranRepo $quran)
    {
        $basmala = $m->basmala();
        $canMore = false;
        if ($this->mode === 'page') {
            $ayat = $m->ayat(null, $this->page);
        } else {
            $pages = $m->surahPages($this->surah);
            $upto = $pages ? min(end($pages), $pages[0] + self::CHUNK * $this->chunks - 1) : 1;
            $ayat = $m->ayat($this->surah, $pages[0] ?? 1, $upto);
            $canMore = $pages && $upto < end($pages);
        }
        $surahs = array_values(array_unique(array_column($ayat, 's')));
        $overlay = $this->overlay ? $m->overlay($this->child, $surahs) : [];
        $u = auth()->user();
        $lite = (bool) $this->pref('lite', false);

        return view('livewire.app.mushaf', [
            'ayat' => $ayat, 'basmala' => $basmala, 'overlayMap' => $overlay, 'canMore' => $canMore, 'lite' => $lite,
            'names' => collect($quran->surahs())->map(fn ($s) => ['n' => (int) $s['id'], 'name' => $s['name_ar']])->values()->all(),
            'info' => $this->sheetData(),
            'canTeach' => $u?->can('teach', $this->child) ?? false,
            'pageJuz' => $ayat[0]['juz'] ?? null,
            'audio' => \App\Services\Audio\Audio::available(),
        ])->layout($this->layoutName(), ['child' => $this->child, 'kid' => $this->child, 'tab' => 'mushaf', 'title' => 'المصحف', 'quranFont' => true]);
    }

    protected function layoutName(): string
    {
        return 'layouts.app';
    }
}
