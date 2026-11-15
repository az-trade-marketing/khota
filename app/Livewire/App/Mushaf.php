<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Models\RecitationError;
use App\Services\Audio\Audio;
use App\Services\Memory\MapData;
use App\Services\Quran\MushafData;
use App\Services\Quran\QuranRepo;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * المصحف = real Madani pages (UPDATE-01 W4, this wins over CLAUDE.md §7 "surah view"): 604 pages, one page in the DOM (two on ≥1024 px),
 * flip / swipe / keys / «اذهب لصفحة» / surah / juz / hizb jumps, last page remembered, strength overlay, ayah sheet,
 * and FOLLOW-THE-RECITATION (the player's current ayah is always on screen unless the user flipped away).
 */
class Mushaf extends Component
{
    public ?Child $child = null; // UPDATE-03 W3: null on the public Mushaf (no child data at all)

    #[Url]
    public int $page = 0;

    #[Url(except: 0)]
    public int $surah = 0;     // deep link: ?surah=N (→ its first page) or ?surah=N&ayah=M

    #[Url(except: 0)]
    public int $ayah = 0;

    /** UPDATE-08 W0 deep link «افتح في المصحف»: end of the requested range (+ words of a split ayah), play it, repeat N */
    #[Url(except: 0)]
    public int $to = 0;

    #[Url(except: 0)]
    public int $wf = 0;

    #[Url(except: 0)]
    public int $wt = 0;

    #[Url(except: 0)]
    public int $play = 0;

    #[Url(except: 0)]
    public int $each = 0;

    /** the requested range, kept for this visit only: [s, from, to, wf, wt, play, each] */
    public ?array $hl = null;

    public bool $spread = false;

    /** UPDATE-03 W3: opened from a deep link (/mushaf/{page}, /surah/{n}, /juz/{n}) → do not jump to the guest's last page */
    public bool $fromLink = false;

    public bool $overlay = true;

    public ?string $sheet = null;

    protected function pref(string $k, mixed $d = null): mixed
    {
        return auth()->user() ? auth()->user()->pref($k, $d) : (($this->child?->prefs ?? [])[$k] ?? $d);
    }

    protected function setPref(string $k, mixed $v): void
    {
        if (auth()->user()) {
            auth()->user()->setPref($k, $v);
        } elseif ($this->child) { // guests on the public Mushaf: no server writes (their browser keeps the last page)
            $this->child->forceFill(['prefs' => array_merge($this->child->prefs ?? [], [$k => $v])])->saveQuietly();
        }
    }

    public function mount(?Child $child = null): void
    {
        $this->child = $child;
        $this->overlay = (bool) $this->pref('mushaf_overlay', true);
        $this->spreadPref = (bool) (auth()->user()?->pref('mushaf_spread', false) ?? false); // default: ONE page everywhere
        $m = app(MushafData::class);
        if ($this->surah) {
            $this->page = $this->ayah ? $m->pageOf($this->surah, $this->ayah) : (int) (app(QuranRepo::class)->surah($this->surah)['page_start'] ?? 1);
        } elseif (! $this->page) {
            $last = $this->pref('mushaf_last', []);
            $this->page = (int) ($last['page'] ?? 1);
        }
        if ($this->surah && $this->ayah) {
            $n = app(QuranRepo::class)->ayatCount($this->surah);
            $from = max(1, min($n, $this->ayah));
            $this->hl = ['s' => $this->surah, 'from' => $from, 'to' => max($from, min($n, $this->to ?: $from)), 'wf' => $this->wf ?: null, 'wt' => $this->wt ?: null,
                'play' => (bool) $this->play, 'each' => max(0, min(20, $this->each))];
        }
        $this->surah = 0;
        $this->ayah = 0;
        [$this->to, $this->wf, $this->wt, $this->play, $this->each] = [0, 0, 0, 0, 0]; // one-shot: a flip / refresh never replays
        $this->go($this->page);
    }

    private function go(int $p): void
    {
        $this->page = max(1, min(604, $p));
        $this->sheet = null;
        $this->setPref('mushaf_last', ['page' => $this->page]);
    }

    /** First page of the current view (spread: odd page on the right). */
    private function first(): int
    {
        return $this->spread && $this->page > 1 ? ($this->page % 2 ? $this->page : $this->page - 1) : $this->page;
    }

    /** UPDATE-03 W2: the reader's choice («صفحتين جنب بعض»); the view only offers it when the READING AREA is ≥ 900 px. */
    public bool $spreadPref = false;

    public function setSpread(bool $on, bool $remember = false): void
    {
        $this->spread = $on && ! $this->flow;
        if ($remember) {
            $this->spreadPref = $on;
            auth()->user()?->setPref('mushaf_spread', $on);
        }
    }

    /** UPDATE-04 W1: «قراءة متصلة» — bigger text; the page and the next one stacked with a divider (the card grows, no inner scroll). */
    public bool $flow = false;

    public function setFlow(bool $on): void
    {
        $this->flow = $on;
        if ($on) {
            $this->spread = false;
        }
    }

    public function flip(int $dir): void
    {
        $step = ($this->spread || $this->flow) ? 2 : 1;
        $this->go($this->first() + $dir * $step);
    }

    /**
     * UPDATE-06 W4: instant flip. The browser keeps the neighbour pages' HTML (asked for ONCE, in the background, after a
     * flip) and swaps them in locally — a flip itself is 0 requests. This call also remembers the page the reader is on.
     *
     * @param  array<int>  $want
     * @return array<int, string>
     */
    #[Renderless]
    public function pagesHtml(int $at, array $want): array
    {
        if ($this->spread || $this->flow) {
            return [];
        }
        $this->page = max(1, min(604, $at));
        if ((int) (($this->pref('mushaf_last', [])['page'] ?? 0)) !== $this->page) {
            $this->setPref('mushaf_last', ['page' => $this->page]);
        }
        $out = [];
        foreach (array_slice(array_unique(array_map('intval', $want)), 0, 4) as $n) {
            if ($n >= 1 && $n <= 604) {
                $out[$n] = $this->pageHtml($n);
            }
        }

        return $out;
    }

    private function pageHtml(int $n): string
    {
        $m = app(MushafData::class);
        $quran = app(QuranRepo::class);
        $pg = $m->page($n);

        return view('livewire.app.partials.mushaf-page', [
            'pg' => $pg, 'pi' => 0, 'flow' => false, 'quran' => $quran, 'basmala' => $m->basmala(),
            'overlay' => $this->overlay, 'overlayMap' => $this->overlay && $this->child ? $m->overlay($this->child, $pg['surahs']) : [],
            'audio' => Audio::available(), 'child' => $this->child, 'kidMode' => $this instanceof \App\Livewire\Kid\Mushaf || ! auth()->check(),
            'dot' => ['strong' => 'text-green', 'review' => 'text-gold', 'weak' => 'text-red', 'none' => 'hidden'],
        ])->render();
    }

    public function goPage(int $p): void
    {
        $this->go($p);
    }

    public function goSurah(int $n): void
    {
        $this->go((int) (app(QuranRepo::class)->surah(max(1, min(114, $n)))['page_start'] ?? 1));
    }

    /** Called by the player follow logic: show the page of s:a. */
    public function goAyah(int $s, int $a): void
    {
        $p = app(MushafData::class)->pageOf($s, $a);
        if ($p < $this->first() || $p > $this->first() + ($this->spread ? 1 : 0)) {
            $this->go($p);
        }
    }

    public function goJuz(int $j, MushafData $m): void
    {
        $this->go($m->juzStartPage(max(1, min(30, $j))));
    }

    public function goHizb(int $h, MushafData $m): void
    {
        $this->go($m->hizbStartPage(max(1, min(60, $h))));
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
        if (! $this->child) { // public Mushaf: the ayah sheet has play / repeat only — no strength, no errors
            [$s, $a] = array_map('intval', explode(':', $this->sheet));

            return ['s' => $s, 'a' => $a, 'name' => app(QuranRepo::class)->name($s), 'strength' => null, 'cat' => 'none', 'last' => null, 'errors' => collect(), 'public' => true];
        }
        [$s, $a] = array_map('intval', explode(':', $this->sheet));
        $segs = collect(app(MapData::class)->all($this->child)[$s] ?? [])->filter(fn ($g) => $g['from'] <= $a && $g['to'] >= $a);
        $weak = $segs->sortBy(fn ($g) => $g['s'] ?? -1)->first();
        $errors = RecitationError::query()->join('recitations', 'recitations.id', '=', 'recitation_errors.recitation_id')
            ->join('error_types', 'error_types.id', '=', 'recitation_errors.error_type_id')
            ->where('recitations.child_id', $this->child->id)->where('recitations.surah_no', $s)->where('recitation_errors.ayah_no', $a)
            ->orderByDesc('recitations.recorded_at')->limit(6)
            ->get(['error_types.name_ar', 'error_types.color', 'recitations.recorded_at', 'recitation_errors.word_no']);

        return ['s' => $s, 'a' => $a, 'name' => app(QuranRepo::class)->name($s), 'strength' => $weak['s'] ?? null, 'cat' => $weak['c'] ?? 'none',
            'last' => $weak['last'] ?? null, 'errors' => $errors];
    }

    public function render(MushafData $m, QuranRepo $quran)
    {
        $first = $this->first();
        $pages = [$m->page($first)];
        if (($this->spread && $first > 1 || $this->flow) && $first < 604) {
            $pages[] = $m->page($first + 1);
        }
        $surahs = array_values(array_unique(array_merge(...array_map(fn ($p) => $p['surahs'], $pages))));
        // warm the adjacent pages (text only) so the next flip is served from cache
        foreach ([$first - 1, $first + count($pages)] as $adj) {
            if ($adj >= 1 && $adj <= 604) {
                $m->page($adj);
            }
        }

        return view('livewire.app.mushaf', ['kidMode' => $this instanceof \App\Livewire\Kid\Mushaf || ! auth()->check(),
            'pages' => $pages, 'first' => $first, 'basmala' => $m->basmala(), 'hl' => $this->hl,
            'overlayMap' => $this->overlay && $this->child ? $m->overlay($this->child, $surahs) : [],
            'lite' => (bool) $this->pref('lite', false), 'quran' => $quran,
            'names' => collect($quran->surahs())->map(fn ($s) => ['n' => (int) $s['id'], 'name' => $s['name_ar'], 'p' => (int) $s['page_start']])->values()->all(),
            'info' => $this->sheetData(),
            'canTeach' => $this->child && (auth()->user()?->can('teach', $this->child) ?? false),
            'public' => $this->isPublic(), 'fromLink' => $this->fromLink,
            'audio' => Audio::available(),
            'juzRanges' => $m->juzRanges(),
        ])->layout($this->layoutName(), ['child' => $this->child, 'kid' => $this->child, 'tab' => 'mushaf', 'title' => 'المصحف', 'quranFont' => true, 'wide' => true, 'compact' => true]);
    }

    protected function isPublic(): bool
    {
        return false;
    }

    protected function layoutName(): string
    {
        return 'layouts.app';
    }
}
