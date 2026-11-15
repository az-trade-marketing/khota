<?php

namespace App\Livewire\Kid;

use App\Models\Child;
use App\Services\Kid\MedalService;
use Livewire\Component;

/** UPDATE-08 W4: the child's own medals (earned in colour, locked with «فاضلك …»). No print / share / external links. */
class Medals extends Component
{
    public function render(MedalService $svc)
    {
        $c = Child::findOrFail(session('kid_child_id'));

        return view('livewire.kid.medals', ['c' => $c, 'medals' => $svc->progress($c)])->layout('layouts.kid', ['kid' => $c]);
    }
}
