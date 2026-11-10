<?php

namespace App\Livewire\Admin;

use App\Models\Recitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** «الدرجات المعدّلة» (CLAUDE.md §5.6): per teacher / parent — count, average delta — to spot systematic inflation. */
#[Layout('layouts.admin', ['title' => 'الدرجات المعدّلة'])]
class Adjusted extends Component
{
    use WithPagination;

    #[Url]
    public string $period = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('reports.view'), 403);
        $this->period = $this->period ?: now()->format('Y-m');
    }

    public function paginationView()
    {
        return 'vendor.pagination.khota';
    }

    public function render()
    {
        [$y, $m] = array_map('intval', explode('-', $this->period.'-01'));
        $from = now()->setDate($y, $m, 1)->startOfDay();
        $to = $from->copy()->endOfMonth();
        $summary = Recitation::query()->whereBetween('recorded_at', [$from, $to])
            ->selectRaw('recorded_by, role_context, COUNT(*) total, SUM(CASE WHEN ABS(final_score - auto_score) > 0.001 THEN 1 ELSE 0 END) adjusted,
                AVG(CASE WHEN ABS(final_score - auto_score) > 0.001 THEN final_score - auto_score END) avg_delta')
            ->groupBy('recorded_by', 'role_context')->orderByDesc('adjusted')->get();
        $users = User::whereIn('id', $summary->pluck('recorded_by'))->pluck('name', 'id');
        $rows = Recitation::query()->with(['child', 'recorder'])->whereBetween('recorded_at', [$from, $to])
            ->whereRaw('ABS(final_score - auto_score) > 0.001')->latest('recorded_at')->paginate(20);

        return view('livewire.admin.adjusted', compact('summary', 'users', 'rows'));
    }
}
