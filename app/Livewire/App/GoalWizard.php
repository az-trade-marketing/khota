<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Models\Goal;
use App\Notifications\SimpleNotice;
use App\Policies\ChildPolicy;
use App\Services\Plan\Calendar;
use App\Services\Plan\GoalService;
use App\Services\Plan\PlanService;
use App\Services\Quran\QuranRepo;
use App\Support\Ar;
use Illuminate\Support\Carbon;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * «حدد هدف» — 3-step wizard (UPDATE-01 W6): 1) يحفظ إيه؟ 2) في قد إيه؟ 3) الملخص → احفظ.
 * One active goal per child; replacing keeps history (status replaced) and notifies the other side (teacher ↔ parents).
 */
class GoalWizard extends Component
{
    public ?int $childId = null;

    public bool $open = false;

    public int $step = 1;

    public string $what = 'juz30';    // juz30|juz29|juz28|quran|surahs|juzs|continue

    public int $fromSurah = 78;

    public int $toSurah = 114;

    public int $fromJuz = 30;

    public int $toJuz = 30;

    public int $untilSurah = 78;

    public string $howLong = 'duration';   // duration|date

    public int $amount = 3;

    public string $unit = 'months';        // weeks|months

    public string $due = '';

    public int $days = 5;

    public bool $confirmReplace = false;

    public const PICKS = ['juz30' => 'جزء عمّ', 'juz29' => 'جزء تبارك', 'juz28' => 'جزء قد سمع', 'quran' => 'القرآن كله'];

    #[On('open-goal')]
    public function start(int $child): void
    {
        $c = Child::with('halaqa')->findOrFail($child);
        abort_unless(auth()->user()->can('setGoal', $c), 403);
        $this->childId = $c->id;
        $this->step = 1;
        $this->confirmReplace = false;
        $this->days = $c->halaqa ? max(1, count($c->halaqa->scheduleDays())) : 5;
        $this->due = now()->addMonths(3)->toDateString();
        $this->open = true;
    }

    private function child(): Child
    {
        return Child::with('halaqa.teacher', 'guardians')->findOrFail($this->childId);
    }

    /** [type, target, title] for the current choice. */
    private function target(): array
    {
        $q = app(QuranRepo::class);

        return match ($this->what) {
            'juz30' => ['juz', ['juz' => 30], 'ختم جزء عمّ'],
            'juz29' => ['juz', ['juz' => 29], 'ختم جزء تبارك'],
            'juz28' => ['juz', ['juz' => 28], 'ختم جزء قد سمع'],
            'quran' => ['whole_quran', [], 'ختم القرآن كله'],
            'juzs' => ['juz_range', ['from_juz' => $this->fromJuz, 'to_juz' => $this->toJuz], 'من الجزء '.Ar::digits(min($this->fromJuz, $this->toJuz)).' للجزء '.Ar::digits(max($this->fromJuz, $this->toJuz))],
            'continue' => (function () use ($q) {
                $plan = app(PlanService::class)->build($this->child(), now(), false);
                $from = $plan['new']['surah'] ?? $this->untilSurah;

                return ['surah_range', ['from_surah' => $from, 'to_surah' => $this->untilSurah], 'يكمّل من '.$q->name($from).' لحد '.$q->name($this->untilSurah)];
            })(),
            default => ['surah_range', ['from_surah' => $this->fromSurah, 'to_surah' => $this->toSurah], 'من سورة '.$q->name($this->fromSurah).' لسورة '.$q->name($this->toSurah)],
        };
    }

    private function dueDate(): Carbon
    {
        return $this->howLong === 'date' && $this->due ? Carbon::parse($this->due) : ($this->unit === 'weeks' ? now()->addWeeks(max(1, $this->amount)) : now()->addMonths(max(1, $this->amount)));
    }

    /** Draft goal (not saved) for the summary. */
    private function draft(): Goal
    {
        [$type, $target, $title] = $this->target();
        $g = new Goal(['child_id' => $this->childId, 'title' => $title, 'target_type' => $type, 'target' => $target,
            'start_date' => now()->toDateString(), 'due_date' => $this->dueDate()->toDateString(), 'days_per_week' => max(1, min(7, $this->days)), 'status' => 'active']);
        $g->setRelation('child', $this->child());

        return $g;
    }

    public function next(): void
    {
        if ($this->step === 2 && $this->dueDate()->lte(now())) {
            $this->addError('due', 'الميعاد لازم يكون بعد النهارده.');

            return;
        }
        $this->step = min(3, $this->step + 1);
    }

    public function back(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function save(GoalService $gs, PlanService $ps): void
    {
        $c = $this->child();
        $u = auth()->user();
        abort_unless($u->can('setGoal', $c), 403);
        $existing = Goal::where('child_id', $c->id)->where('status', 'active')->first();
        if ($existing && ! $this->confirmReplace) {
            $this->confirmReplace = true;

            return;
        }
        $role = $u->isAdmin() ? 'admin' : (ChildPolicy::isHalaqaTeacher($u, $c) ? 'teacher' : 'parent');
        $g = $this->draft();
        $g->setRelations([]);
        $g->created_by = $u->id;
        $g->created_role = $role;
        if ($existing) {
            $existing->update(['status' => 'replaced']);
        }
        $g->save();
        $gs->refresh($g);
        $ps->build($c, now());
        // notify the other side (teacher ↔ parents)
        $to = $role === 'parent' ? collect([$c->halaqa?->teacher])->filter() : $c->guardians;
        $to = $to->merge($role === 'parent' ? $c->guardians : collect())->filter(fn ($x) => $x && $x->id !== $u->id)->unique('id');
        foreach ($to as $x) {
            $x->notify(new SimpleNotice($u->name.' حدد هدف لـ'.$c->name.': '.$g->title.' لحد '.Ar::date($g->due_date), route('app.plan', $c)));
        }
        activity('goals')->causedBy($u)->performedOn($c)->withProperties(['goal' => $g->title, 'due' => $g->due_date->toDateString(), 'role' => $role, 'replaced' => $existing?->id])->log('goal set');
        $this->open = false;
        $this->dispatch('goal-saved');
        $this->dispatch('toast', msg: 'اتحفظ الهدف ✓');
    }

    public function render(GoalService $gs, QuranRepo $q)
    {
        $summary = null;
        if ($this->open && $this->step === 3 && $this->childId) {
            $g = $this->draft();
            $f = $gs->forecast($g);
            $c = $g->child;
            $default = app(PlanService::class)->dailyNewAyat($c, now());
            $summary = ['goal' => $g, 'f' => $f, 'fast' => $f['daily_pace'] > max($default * 1.5, $default + 2), 'default' => $default,
                'due' => Ar::date($g->due_date, false, false), 'due_h' => Ar::date($g->due_date, false, true), 'mins' => max(5, (int) round($f['daily_pace'] * 2))];
        }

        return view('livewire.app.goal-wizard', [
            'c' => $this->childId ? Child::find($this->childId) : null, 'summary' => $summary,
            'surahs' => collect($q->surahs())->map(fn ($s) => $s['name_ar'])->all(),
            'existing' => $this->childId ? Goal::where('child_id', $this->childId)->where('status', 'active')->first() : null,
        ]);
    }
}
