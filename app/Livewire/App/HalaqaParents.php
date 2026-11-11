<?php

namespace App\Livewire\App;

use App\Models\Halaqa;
use App\Models\User;
use App\Services\InviteService;
use Livewire\Component;

/** Forgot password (CLAUDE.md §3): the teacher issues a new login link for parents of his halaqat (wa.me). */
class HalaqaParents extends Component
{
    public array $result = [];

    private function parents()
    {
        $u = auth()->user();
        $ids = $u->isAdmin() ? Halaqa::pluck('id') : $u->halaqat()->pluck('id');

        return User::whereHas('guardianOf', fn ($q) => $q->whereIn('halaqa_id', $ids))->with(['guardianOf' => fn ($q) => $q->whereIn('halaqa_id', $ids)])->orderBy('name')->get();
    }

    public function link(int $id, InviteService $inv): void
    {
        $u = $this->parents()->firstWhere('id', $id);
        abort_unless($u, 403);
        $r = $inv->issue($u, auth()->user(), 'reset');
        $this->result = ['name' => $u->name, 'wa' => $r['wa'], 'url' => $r['url']];
    }

    public function render()
    {
        abort_unless(auth()->user()->hasRole('teacher') || auth()->user()->isAdmin(), 403);

        return view('livewire.app.halaqa-parents', ['rows' => $this->parents()])->layout('layouts.app', ['title' => 'أولياء أمور الحلقة']);
    }
}
