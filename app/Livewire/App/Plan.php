<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Models\Goal;
use App\Models\Recitation;
use App\Services\Memory\MapData;
use App\Services\Plan\GoalService;
use App\Services\Plan\PlanService;
use App\Services\Quran\QuranRepo;
use App\Support\Ar;
use App\Support\Form;
use Livewire\Attributes\On;
use Livewire\Component;

/** الهدف وخطة اليوم: goal card + forecast + 3 plan blocks (new / near / far). */
class Plan extends Component
{
    public Child $child;

    public bool $showGoal = false;

    public array $g = [];

    public function mount(Child $child): void
    {
        $this->child = $child;
    }

    #[On('goal-saved')]
    public function goalSaved(): void {}

    public function refreshPlan(PlanService $p): void
    {
        $p->build($this->child, now());
        $this->dispatch('toast', msg: 'اتحدثت الخطة ✓');
    }

    public function newGoal(): void
    {
        $this->authorize('teach', $this->child);
        $this->g = ['title' => '', 'target_type' => 'juz', 'juz' => 30, 'from_surah' => 78, 'to_surah' => 114, 'due_date' => now()->addMonths(3)->toDateString()];
        $this->showGoal = true;
    }

    public function saveGoal(GoalService $gs, PlanService $ps): void
    {
        $this->authorize('teach', $this->child);
        $d = Form::normalize($this->g, [], ['title', 'due_date', 'target_type']);
        $this->g = $d;
        $this->validate(['g.target_type' => 'required|in:surah_range,juz,whole_quran', 'g.due_date' => 'required|date|after:today',
            'g.juz' => 'required_if:g.target_type,juz|nullable|integer|min:1|max:30', 'g.from_surah' => 'nullable|integer|min:1|max:114', 'g.to_surah' => 'nullable|integer|min:1|max:114',
            'g.title' => 'nullable|string|max:80'], [], ['g.due_date' => 'تاريخ الهدف']);
        $q = app(QuranRepo::class);
        $target = match ($d['target_type']) {
            'juz' => ['juz' => (int) $d['juz']],
            'surah_range' => ['from_surah' => (int) $d['from_surah'], 'to_surah' => (int) ($d['to_surah'] ?: $d['from_surah'])],
            default => [],
        };
        $title = $d['title'] ?: match ($d['target_type']) {
            'juz' => 'ختم الجزء '.Ar::digits($d['juz']),
            'surah_range' => 'من '.$q->name($target['from_surah']).' لـ'.$q->name($target['to_surah']),
            default => 'ختم القرآن',
        };
        Goal::where('child_id', $this->child->id)->where('status', 'active')->update(['status' => 'cancelled']);
        $goal = Goal::create(['child_id' => $this->child->id, 'title' => $title, 'target_type' => $d['target_type'], 'target' => $target,
            'start_date' => now()->toDateString(), 'due_date' => $d['due_date'], 'status' => 'active', 'created_by' => auth()->id()]);
        $gs->refresh($goal);
        $ps->build($this->child, now());
        $this->showGoal = false;
        $this->dispatch('toast', msg: 'اتحفظ الهدف ✓');
    }

    /** UPDATE-03 W7 home stats: memorised surahs · segments needing review · average memory strength. */
    private function stats(): array
    {
        $all = app(MapData::class)->all($this->child);
        $mem = collect($all)->flatten(1)->filter(fn ($g) => $g['status'] === 'memorised');
        $surahs = collect($all)->filter(fn ($segs) => $segs && collect($segs)->every(fn ($g) => $g['status'] === 'memorised'))->count();

        return ['surahs' => $surahs, 'review' => $mem->filter(fn ($g) => in_array($g['c'], ['review', 'weak'], true))->count(),
            'strength' => $mem->isNotEmpty() ? (int) round($mem->avg('s') * 100) : null];
    }

    public function render(PlanService $ps, GoalService $gs, QuranRepo $q)
    {
        $goal = Goal::where('child_id', $this->child->id)->whereIn('status', ['active', 'paused'])->latest('id')->first()
            ?? Goal::where('child_id', $this->child->id)->where('status', 'done')->latest('id')->first();
        $f = $goal ? ($goal->forecast ?: $gs->forecast($goal)) : null;

        return view('livewire.app.plan', [
            'plan' => $ps->today($this->child), 'goal' => $goal, 'f' => $f,
            // a checklist card ticks itself when a tasmee of that kind was saved today
            'doneKinds' => Recitation::where('child_id', $this->child->id)->whereDate('recorded_at', today())->pluck('kind')->unique()->flip()->map(fn () => true)->all(),
            'canTeach' => auth()->user()->can('teach', $this->child),
            'surahs' => collect($q->surahs())->map(fn ($s) => $s['name_ar'])->all(),
            'stats' => $this->stats(),
        ])->layout('layouts.app', ['child' => $this->child, 'tab' => 'plan', 'title' => 'خطة اليوم']);
    }
}
