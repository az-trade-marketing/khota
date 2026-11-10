<?php

namespace App\Livewire\Kid;

use App\Models\Child;
use App\Models\ListeningTask;
use App\Services\Kid\Garden as G;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/** بستان الطفل (Garden artboard). Self-comparison only — never peers. */
class Garden extends Component
{
    public function render(G $g)
    {
        $c = Child::findOrFail(session('kid_child_id'));
        $g->awardBadges($c);
        $trees = $g->trees($c);
        $thisWeek = $g->pagesBetween($c, now()->subDays(6)->startOfDay(), now());
        $lastWeek = $g->pagesBetween($c, now()->subDays(13)->startOfDay(), now()->subDays(7)->endOfDay());
        $thirsty = collect($trees)->filter(fn ($t) => $t['s'] >= 0.2 && $t['s'] < 0.5)->sortBy('s')->first();
        $badges = DB::table('badges')->where('active', true)->orderBy('sort')->get();
        $earned = DB::table('child_badges')->where('child_id', $c->id)->pluck('badge_id')->flip();

        return view('livewire.kid.garden', [
            'c' => $c, 'trees' => $trees, 'streak' => $g->streak($c), 'thisWeek' => $thisWeek, 'lastWeek' => $lastWeek, 'thirsty' => $thirsty,
            'badges' => $badges, 'earned' => $earned,
            'tasks' => ListeningTask::where('child_id', $c->id)->whereNull('completed_at')->with('reciter')->latest('id')->limit(2)->get(),
        ])->layout('layouts.kid', ['kid' => $c]);
    }
}
