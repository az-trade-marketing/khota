<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Models\PriorBalanceEntry;
use App\Models\Recitation;
use Livewire\Component;
use Livewire\WithPagination;

/** Child recitation history (shown under the map + on the evaluation tab). «معدّل» tag on adjusted scores. */
class History extends Component
{
    use WithPagination;

    public Child $child;

    public int $perPage = 5;

    public function paginationView()
    {
        return 'vendor.pagination.khota';
    }

    public function render()
    {
        $this->authorize('view', $this->child);

        return view('livewire.app.history', [
            'rows' => Recitation::where('child_id', $this->child->id)->with('recorder')->latest('recorded_at')->paginate($this->perPage),
            // UPDATE-02 W1: prior balance («رصيد سابق») shown with the history
            'prior' => PriorBalanceEntry::where('child_id', $this->child->id)->with('setBy')->orderBy('surah_no')->get(),
        ]);
    }
}
