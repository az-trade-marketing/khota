<?php

namespace App\Livewire\App;

use Livewire\Component;
use Livewire\WithPagination;

/** In-app notifications (always on — CLAUDE.md §8). */
class Notifications extends Component
{
    use WithPagination;

    public function paginationView()
    {
        return 'vendor.pagination.khota';
    }

    public function open(string $id)
    {
        $n = auth()->user()->notifications()->findOrFail($id);
        $n->markAsRead();

        return redirect($n->data['url'] ?? route('home'));
    }

    public function readAll(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
    }

    public function render()
    {
        return view('livewire.app.notifications', ['rows' => auth()->user()->notifications()->paginate(20)])
            ->layout(auth()->user()->isStaffWide() && ! auth()->user()->hasAnyRole(['teacher', 'parent']) ? 'layouts.admin' : 'layouts.app', ['title' => 'التنبيهات']);
    }
}
