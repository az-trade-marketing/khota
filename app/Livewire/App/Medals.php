<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Services\Kid\MedalService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/** UPDATE-07 W5 «أوسمة» of one learner: every medal (earned in colour, locked grey with «فاضلك …») + his certificates (print / share). */
class Medals extends Component
{
    public Child $child;

    public function mount(Child $child): void
    {
        $this->child = $child;
    }

    public function render(MedalService $svc)
    {
        return view('livewire.app.medals', [
            'medals' => $svc->progress($this->child),
            'certs' => DB::table('certificates')->where('child_id', $this->child->id)->whereNull('revoked_at')->orderByDesc('issued_at')->orderByDesc('id')->get(),
            'first' => explode(' ', $this->child->name)[0],
        ])->layout('layouts.app', ['child' => $this->child, 'title' => 'الأوسمة والشهادات', 'tab' => 'eval']);
    }
}
