<?php

namespace App\Livewire\Kid;

use App\Models\Child;

/** Child-view Mushaf: same reader, prefs stored on the child, no teacher actions. */
class Mushaf extends \App\Livewire\App\Mushaf
{
    public function mount(?Child $child = null): void
    {
        parent::mount(Child::findOrFail(session('kid_child_id')));
    }

    protected function layoutName(): string
    {
        return 'layouts.kid';
    }
}
