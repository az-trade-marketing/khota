<?php

namespace App\Livewire\Kid;

use App\Models\Child;
use App\Models\Recitation;
use App\Services\Plan\PlanService;
use Livewire\Component;

class Plan extends Component
{
    public function render(PlanService $p)
    {
        $c = Child::findOrFail(session('kid_child_id'));

        return view('livewire.kid.plan', ['c' => $c, 'plan' => $p->today($c),
            'doneKinds' => Recitation::where('child_id', $c->id)->whereDate('recorded_at', today())->pluck('kind')->unique()->flip()->map(fn () => true)->all()])->layout('layouts.kid', ['kid' => $c]);
    }
}
