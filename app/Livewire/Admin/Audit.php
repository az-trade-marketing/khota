<?php

namespace App\Livewire\Admin;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.admin', ['title' => 'سجل التعديلات'])]
class Audit extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $log = '';

    public function paginationView()
    {
        return 'vendor.pagination.khota';
    }

    public function mount(): void
    {
        abort_unless(auth()->user()->can('audit.view'), 403);
    }

    public function render()
    {
        $q = Activity::query()->with('causer')->latest('id');
        if ($this->log !== '') {
            $q->where('log_name', $this->log);
        }

        return view('livewire.admin.audit', [
            'rows' => $q->paginate(20),
            'logs' => Activity::query()->distinct()->orderBy('log_name')->pluck('log_name')->filter()->values(),
        ]);
    }
}
