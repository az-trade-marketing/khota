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

    /** learner himself (adult own record), guardian, teacher, admin — not a supervisor (read only) */
    private function canMark(): bool
    {
        $u = auth()->user();

        return (int) $this->child->self_user_id === (int) $u->id || $u->can('teach', $this->child) || \App\Policies\ChildPolicy::guardianLink($u, $this->child) !== null;
    }

    public function markDone(string $kind, PlanService $ps): void
    {
        abort_unless($this->canMark() && in_array($kind, \App\Services\Plan\PlanMarks::KINDS, true), 403);
        $items = \App\Services\Plan\PlanMarks::items($ps->today($this->child))[$kind] ?? [];
        $u = auth()->user();
        \App\Services\Plan\PlanMarks::mark($this->child, $kind, $items, $u, 'button', null, (int) $this->child->self_user_id === (int) $u->id ? 'self' : ($u->can('teach', $this->child) ? 'teacher' : 'parent'));
        $this->dispatch('toast', msg: 'اتعلّمت ✓');
    }

    /** UPDATE-05 W2 «ولي الأمر هو المحفظ»: the guardian (his own link) or the group manager (all guardians) — audited. */
    public function toggleFamily(): void
    {
        $u = auth()->user();
        $own = \App\Policies\ChildPolicy::guardianLink($u, $this->child);
        abort_unless($own || $u->isAdmin(), 403);
        $ids = $own && ! $u->isAdmin() ? [$u->id] : \Illuminate\Support\Facades\DB::table('guardians')->where('child_id', $this->child->id)->where('relation', '!=', 'self')->pluck('user_id')->all();
        $on = ! \Illuminate\Support\Facades\DB::table('guardians')->where('child_id', $this->child->id)->whereIn('user_id', $ids)->where('family_teacher', true)->exists();
        \Illuminate\Support\Facades\DB::table('guardians')->where('child_id', $this->child->id)->whereIn('user_id', $ids)->update(['family_teacher' => $on, 'updated_at' => now()]);
        activity('guardians')->causedBy($u)->performedOn($this->child)->withProperties(['users' => $ids, 'family_teacher' => $on])->log('guardian-is-teacher switched');
        $this->dispatch('toast', msg: $on ? 'ولي الأمر بقى المحفظ ✓' : 'اتقفل');
    }

    /** UPDATE-08 W4 «أكّد ✓»: an adult confirms what the child marked himself (then it counts). */
    public function confirmMark(string $kind): void
    {
        abort_unless($this->canMark() && in_array($kind, \App\Services\Plan\PlanMarks::KINDS, true), 403);
        if (\App\Services\Plan\PlanMarks::confirm($this->child, $kind, auth()->user())) {
            try {
                app(\App\Services\Kid\MedalService::class)->check($this->child);
            } catch (\Throwable $e) {
                report($e);
            }
        }
        $this->dispatch('toast', msg: 'اتأكدت ✓');
    }

    public function undoDone(string $kind): void
    {
        abort_unless($this->canMark() && in_array($kind, \App\Services\Plan\PlanMarks::KINDS, true), 403);
        \App\Services\Plan\PlanMarks::undo($this->child, $kind, auth()->user());
    }

    public function render(PlanService $ps, GoalService $gs, QuranRepo $q)
    {
        $goal = Goal::where('child_id', $this->child->id)->whereIn('status', ['active', 'paused'])->latest('id')->first()
            ?? Goal::where('child_id', $this->child->id)->where('status', 'done')->latest('id')->first();
        $f = $goal ? ($goal->forecast ?: $gs->forecast($goal)) : null;
        $plan = $ps->today($this->child);
        $st = \App\Services\Plan\PlanMarks::state($this->child, $plan);

        return view('livewire.app.plan', [
            'plan' => $plan, 'goal' => $goal, 'f' => $f,
            // UPDATE-05 W1: done ONLY by an explicit mark or a covering tasmee (never by time / listening)
            'marks' => $st,
            'doneKinds' => collect($st)->map(fn ($x) => $x['done'])->filter()->all(),
            'canMark' => $this->canMark(),
            'canTeach' => auth()->user()->can('teach', $this->child),
            // UPDATE-05 W2
            'youTeach' => \App\Policies\ChildPolicy::guardianTeaches(auth()->user(), $this->child) && ! $this->child->self_user_id,
            'hasTeacher' => \App\Policies\ChildPolicy::hasTeacher($this->child),
            'familyOn' => \Illuminate\Support\Facades\DB::table('guardians')->where('child_id', $this->child->id)->where('relation', '!=', 'self')->where('family_teacher', true)->exists(),
            'canFamily' => ! $this->child->self_user_id && (\App\Policies\ChildPolicy::guardianLink(auth()->user(), $this->child) || auth()->user()->isAdmin()),
            'surahs' => collect($q->surahs())->map(fn ($s) => $s['name_ar'])->all(),
            'stats' => $this->stats(),
        ])->layout('layouts.app', ['child' => $this->child, 'tab' => 'plan', 'title' => 'خطة اليوم']);
    }
}
