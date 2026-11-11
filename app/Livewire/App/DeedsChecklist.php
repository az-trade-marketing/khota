<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Services\Deeds\DeedService;
use App\Services\Kid\Garden;
use App\Support\Ar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/** «طاعاتي» checklist. mode: kid (ticks, unconfirmed) | parent (confirms / records directly) | teacher (read-only). */
class DeedsChecklist extends Component
{
    public int $childId;

    public string $mode = 'kid';

    public string $day = '';

    public function mount(int $childId, string $mode = 'kid'): void
    {
        $this->childId = $childId;
        $this->mode = $mode;
        $this->day = now()->toDateString();
        $this->guard();
    }

    private function child(): Child
    {
        return Child::findOrFail($this->childId);
    }

    private function guard(): void
    {
        $c = $this->child();
        if ($this->mode === 'kid') {
            abort_unless((int) session('kid_child_id') === $c->id, 403);
        } else {
            abort_unless(auth()->user()?->can('viewDeeds', $c), 403);
            $this->mode = auth()->user()->can('recordDeeds', $c) || auth()->user()->isAdmin() ? 'parent' : 'teacher';
        }
    }

    public function setDay(string $d): void
    {
        $day = Carbon::parse($d);
        if ($day->lte(now()) && $day->gte(app(DeedService::class)->weekStart(now()))) {
            $this->day = $day->toDateString();
        }
    }

    public function mark(int $itemId, string $status, DeedService $s): void
    {
        $this->guard();
        abort_if($this->mode === 'teacher', 403);
        $c = $this->child();
        $s->record($c, $itemId, Carbon::parse($this->day), $status, $this->mode === 'kid' ? 'child' : (auth()->user()->isAdmin() && ! auth()->user()->can('recordDeeds', $c) ? 'admin' : 'parent'), auth()->user());
        if ($this->mode === 'kid') {
            app(Garden::class)->awardBadges($c);
        }
    }

    public function confirmAll(DeedService $s): void
    {
        $this->guard();
        abort_unless($this->mode === 'parent', 403);
        $n = $s->confirm($this->child(), auth()->user());
        $this->dispatch('toast', msg: 'اتأكد '.Ar::digits($n).' ✓');
    }

    public function render(DeedService $s)
    {
        $c = $this->child();
        $day = Carbon::parse($this->day);
        $s->autoQuran($c, $day);
        $logs = DB::table('deed_logs')->where('child_id', $c->id)->where('day', $day->toDateString())->get()->keyBy('item_id');
        $ws = $s->weekStart(now());
        $week = $s->summary($c, $ws, now());
        $pending = DB::table('deed_logs')->where('child_id', $c->id)->whereNull('confirmed_at')->where('day', '>=', $ws->toDateString())->count();

        return view('livewire.app.deeds-checklist', [
            'c' => $c, 'items' => $s->items($c, $day), 'logs' => $logs, 'week' => $week, 'pending' => $pending,
            'days' => collect(range(0, 6))->map(fn ($i) => $ws->copy()->addDays($i))->filter(fn ($d) => $d->lte(now())),
            'open' => $s->isOpen($day), 'encourage' => $s->encouragement($c),
        ]);
    }
}
