<?php

namespace App\Livewire\Kid;

use App\Models\Child;
use App\Services\Plan\PlanMarks;
use App\Services\Plan\PlanService;
use Livewire\Component;

/** The child's own plan: UPDATE-05 W1 — the child marks a step himself («حفظت فعلًا؟»), never by time. */
class Plan extends Component
{
    private function child(): Child
    {
        return Child::findOrFail(session('kid_child_id'));
    }

    public function markDone(string $kind, PlanService $p): void
    {
        abort_unless(in_array($kind, PlanMarks::KINDS, true), 403);
        $c = $this->child();
        PlanMarks::mark($c, $kind, PlanMarks::items($p->today($c))[$kind] ?? [], null, 'button', null, 'child');
    }

    public function undoDone(string $kind): void
    {
        abort_unless(in_array($kind, PlanMarks::KINDS, true), 403);
        PlanMarks::undo($this->child(), $kind, null);
    }

    public function render(PlanService $p)
    {
        $c = $this->child();
        $plan = $p->today($c);
        $st = PlanMarks::state($c, $plan);

        return view('livewire.kid.plan', ['c' => $c, 'plan' => $plan, 'marks' => $st,
            'doneKinds' => collect($st)->map(fn ($x) => $x['done'])->filter()->all()])->layout('layouts.kid', ['kid' => $c]);
    }
}
