<?php

namespace App\Livewire\Admin;

use App\Models\Attendance;
use App\Models\Halaqa;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'الحضور'])]
class AttendanceIndex extends Component
{
    #[Url]
    public string $date = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('attendance.view_all'), 403);
        $this->date = $this->date ?: now()->toDateString();
    }

    public function render()
    {
        $hs = Halaqa::where('active', true)->with('teacher')->withCount(['children' => fn ($q) => $q->where('status', 'active')])->orderBy('name')->get();
        $stats = Attendance::whereDate('date', $this->date)->selectRaw('halaqa_id, status, COUNT(*) n')->groupBy('halaqa_id', 'status')->get()->groupBy('halaqa_id');

        return view('livewire.admin.attendance-index', compact('hs', 'stats'));
    }
}
