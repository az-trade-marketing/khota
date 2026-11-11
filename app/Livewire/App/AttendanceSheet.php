<?php

namespace App\Livewire\App;

use App\Models\Attendance;
use App\Models\Halaqa;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Attendance per halaqa session (T5): one tap per child, «الكل حاضر», instant save. */
class AttendanceSheet extends Component
{
    public Halaqa $halaqa;

    #[Url]
    public string $date = '';

    public function mount(Halaqa $halaqa): void
    {
        $u = auth()->user();
        abort_unless((int) $halaqa->teacher_id === (int) $u->id || $u->can('attendance.view_all'), 403);
        $this->halaqa = $halaqa;
        $this->date = $this->date ?: now()->toDateString();
    }

    private function canMark(): bool
    {
        $u = auth()->user();

        return (int) $this->halaqa->teacher_id === (int) $u->id || $u->isAdmin();
    }

    public function mark(int $childId, string $status): void
    {
        abort_unless($this->canMark() && isset(Attendance::STATUSES[$status]), 403);
        abort_unless($this->halaqa->children()->where('children.id', $childId)->exists(), 404);
        $a = Attendance::updateOrCreate(['halaqa_id' => $this->halaqa->id, 'child_id' => $childId, 'date' => $this->date], ['status' => $status, 'marked_by' => auth()->id()]);
        activity('attendance')->causedBy(auth()->user())->performedOn($a)->withProperties(['child_id' => $childId, 'date' => $this->date, 'status' => $status])->log('attendance marked');
    }

    public function allPresent(): void
    {
        abort_unless($this->canMark(), 403);
        $now = now();
        foreach ($this->halaqa->children()->where('children.status', 'active')->pluck('children.id') as $id) {
            $exists = Attendance::where(['halaqa_id' => $this->halaqa->id, 'child_id' => $id, 'date' => $this->date])->exists();
            if (! $exists) {
                Attendance::create(['halaqa_id' => $this->halaqa->id, 'child_id' => $id, 'date' => $this->date, 'status' => 'present', 'marked_by' => auth()->id()]);
            }
        }
        activity('attendance')->causedBy(auth()->user())->performedOn($this->halaqa)->withProperties(['date' => $this->date])->log('all present');
    }

    public function render()
    {
        $children = $this->halaqa->children()->where('children.status', 'active')->orderBy('children.name')->get(['children.id', 'children.name']);
        $marks = Attendance::where('halaqa_id', $this->halaqa->id)->whereDate('date', $this->date)->pluck('status', 'child_id')->all();

        return view('livewire.app.attendance', ['children' => $children, 'marks' => $marks, 'canMark' => $this->canMark(),
            'isDay' => in_array(Carbon::parse($this->date)->dayOfWeek, $this->halaqa->scheduleDays(), true)])
            ->layout('layouts.app', ['title' => 'الحضور · '.$this->halaqa->name]);
    }
}
