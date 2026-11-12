<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Services\Audio\Audio;
use App\Services\Memory\MapData;
use App\Services\Memory\SegmentationService;
use App\Services\Quran\QuranRepo;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Attributes\On;
use Livewire\Component;

/** Selected-surah card: segment bars + segmentation panel (size pills, manual editor, «مين بيحدد»). */
class SurahCard extends Component
{
    public Child $child;

    public int $surah;

    public bool $manual = false;

    public array $starts = [];

    public string $error = '';

    public function mount(Child $child, int $surah): void
    {
        $this->child = $child;
        $this->surah = $surah;
    }

    #[On('pick-surah')]
    public function pick(int $surah): void
    {
        if ($surah >= 1 && $surah <= 114) {
            $this->surah = $surah;
            $this->manual = false;
            $this->error = '';
        }
    }

    public function setSize(int $size, SegmentationService $svc): void
    {
        $this->error = '';
        try {
            $svc->setPlan($this->child, $this->surah, 'size', $size, [], auth()->user());
            $this->manual = false;
            $this->dispatch('map-changed');
            $this->dispatch('toast', msg: 'اتغير التقسيم ✓ — القوة اتنقلت من الأضعف');
        } catch (\Throwable $e) {
            $this->error = $e instanceof AuthorizationException ? 'مش مسموحلك تغيّر التقسيم.' : 'التقسيم مش صحيح.';
        }
    }

    // UPDATE-04 W6 «أعد التقسيم»: only the not-yet-memorised part, on this learner's own amount
    public string $rMethod = 'ayat';

    public int $rN = 5;

    public function resplit(string $method, int $n, SegmentationService $svc): void
    {
        $this->error = '';
        abort_unless(in_array($method, ['ayat', 'lines', 'half_page', 'page'], true), 422);
        try {
            $svc->resplitRemaining($this->child, $this->surah, $method, max(1, min(60, $n)), auth()->user());
            $this->manual = false;
            $this->dispatch('map-changed');
            $this->dispatch('toast', msg: 'اتقسمت السورة تاني ✓ — اللي اتحفظ زي ما هو');
        } catch (\Throwable $e) {
            $this->error = $e instanceof AuthorizationException ? 'مش مسموحلك تغيّر التقسيم.' : 'التقسيم مش صحيح.';
        }
    }

    public function openManual(SegmentationService $svc): void
    {
        $this->manual = true;
        $this->starts = $svc->segments($this->child, $this->surah)->unique('ayah_from')->pluck('ayah_from')->values()->all();
    }

    public function toggleStart(int $ayah): void
    {
        if ($ayah === 1) {
            return; // first segment always starts at ayah 1
        }
        $this->starts = in_array($ayah, $this->starts, true) ? array_values(array_diff($this->starts, [$ayah])) : array_merge($this->starts, [$ayah]);
        sort($this->starts);
    }

    public function saveManual(SegmentationService $svc): void
    {
        $this->error = '';
        try {
            $starts = array_values(array_unique(array_merge([1], array_map('intval', $this->starts))));
            sort($starts);
            $svc->setPlan($this->child, $this->surah, 'manual', null, $starts, auth()->user());
            $this->manual = false;
            $this->dispatch('map-changed');
            $this->dispatch('toast', msg: 'اتحفظ التقسيم اليدوي ✓');
        } catch (\Throwable $e) {
            $this->error = $e instanceof AuthorizationException ? 'مش مسموحلك تغيّر التقسيم.' : 'التقسيم لازم يغطي السورة كلها من أول آية.';
        }
    }

    public function setOwner(string $o, SegmentationService $svc): void
    {
        try {
            $svc->setOwner($this->child, $o, auth()->user());
            $this->child->refresh();
        } catch (\Throwable) {
            $this->error = 'مش مسموحلك.';
        }
    }

    public function render(MapData $map, QuranRepo $quran, SegmentationService $svc)
    {
        $segs = $map->all($this->child)[$this->surah] ?? [];
        $plan = $svc->planFor($this->child, $this->surah);
        $u = auth()->user();
        $owner = SegmentationService::owner($this->child);
        $teacher = $this->child->halaqa?->teacher?->name ?? 'المحفظ';

        return view('livewire.app.surah-card', [
            'name' => $quran->name($this->surah),
            'ayat' => $quran->ayatCount($this->surah),
            'segs' => array_map(fn ($g) => $g + ['label' => $map->label($this->surah, $g, $segs),
                'part' => $g['from'] === $g['to'] && count(array_filter($segs, fn ($x) => $x['from'] === $g['from'] && $x['to'] === $g['from'])) > 1], $segs),
            'plan' => $plan,
            'canTeach' => $u->can('teach', $this->child),
            'canEdit' => SegmentationService::canEdit($u, $this->child),
            'owner' => $owner,
            'hasFamily' => $this->child->guardians()->wherePivot('family_teacher', true)->exists(),
            'ownerName' => $owner === 'parent' ? 'ولي الأمر (وهو المحفظ في البيت)' : $teacher,
            'teacherName' => $teacher,
            'audio' => Audio::available(),
        ]);
    }
}
