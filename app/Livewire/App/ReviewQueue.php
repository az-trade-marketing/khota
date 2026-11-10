<?php

namespace App\Livewire\App;

use App\Models\HomeRecording;
use App\Policies\ChildPolicy;
use Livewire\Component;

/** Teacher review queue for home recordings (also used by admin/supervisor). */
class ReviewQueue extends Component
{
    public function render()
    {
        $u = auth()->user();
        $q = HomeRecording::with('child.halaqa', 'uploader')->where('status', 'pending')->oldest('id');
        if (! $u->can('recordings.review_all')) {
            $q->whereIn('child_id', ChildPolicy::visibleQuery($u)->pluck('id'));
        }
        $rows = $q->limit(50)->get()->filter(fn ($r) => $u->can('teach', $r->child) || $u->can('recordings.review_all'));

        return view('livewire.app.review-queue', ['rows' => $rows])->layout('layouts.app', ['title' => 'تسجيلات البيت']);
    }
}
