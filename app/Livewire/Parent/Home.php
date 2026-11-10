<?php

namespace App\Livewire\Parent;

use Livewire\Component;

/** Parent home: children cards (N1 completes it). */
class Home extends Component
{
    public function render()
    {
        $children = auth()->user()->guardianOf()->with('halaqa.teacher')->orderBy('name')->get();

        return view('livewire.parent.home', ['children' => $children])->layout('layouts.app', ['title' => 'أولادي']);
    }
}
