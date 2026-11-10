<?php

namespace App\Livewire\Admin;

use App\Models\Evaluation;
use App\Models\Halaqa;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'التقارير'])]
class Reports extends Component
{
    public string $period = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('reports.view'), 403);
        $this->period = Evaluation::where('period', '<', now()->format('Y-m'))->max('period') ?? now()->format('Y-m');
    }

    public function render()
    {
        return view('livewire.admin.reports', [
            'halaqat' => Halaqa::where('active', true)->orderBy('name')->get(),
            'periods' => Evaluation::distinct()->orderByDesc('period')->pluck('period')->push(now()->format('Y-m'))->unique(),
        ]);
    }
}
