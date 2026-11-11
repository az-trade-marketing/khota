<?php

namespace App\Livewire\Parent;

use App\Models\Evaluation;
use App\Models\Goal;
use App\Models\Recitation;
use App\Policies\ChildPolicy;
use App\Services\Memory\MapData;
use App\Services\Plan\PlanService;
use Livewire\Attributes\On;
use Livewire\Component;

/** Parent home (N1): one card per own child — map, today's plan, goal, evaluation, last tasmee. Own children only. */
class Home extends Component
{
    #[On('goal-saved')]
    public function refresh(): void {}

    public function dismissTip(): void
    {
        auth()->user()->setPref('tip_goal', true);
    }

    public function render(MapData $map, PlanService $plans)
    {
        $u = auth()->user();
        $children = $u->guardianOf()->with('halaqa.teacher')->orderBy('name')->get();
        $cards = $children->map(function ($c) use ($map, $plans, $u) {
            $link = $u->guardianOf()->where('children.id', $c->id)->first()?->pivot;

            return [
                'child' => $c, 'counts' => $map->counts($c), 'plan' => $plans->today($c),
                'goal' => Goal::where('child_id', $c->id)->where('status', 'active')->latest('id')->first(),
                'eval' => Evaluation::where('child_id', $c->id)->orderByDesc('period')->first(),
                'last' => Recitation::where('child_id', $c->id)->latest('recorded_at')->first(),
                'family' => (bool) $link?->family_teacher,
            ];
        });

        return view('livewire.parent.home', ['cards' => $cards, 'canAdd' => ChildPolicy::canAddChildren($u)])->layout('layouts.app', ['title' => 'أولادي']);
    }
}
