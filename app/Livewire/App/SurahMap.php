<?php

namespace App\Livewire\App;

use App\Models\Child;
use Livewire\Component;

/** خريطة السور — full screen built in M3. */
class SurahMap extends Component
{
    public Child $child;

    public function mount(Child $child): void
    {
        $this->child = $child;
        auth()->user()->setPref('last_child_id', $child->id);
    }

    public function render()
    {
        return view('livewire.app.surah-map')->layout('layouts.app', ['child' => $this->child, 'tab' => 'map', 'title' => 'خريطة السور']);
    }
}
