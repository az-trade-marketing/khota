<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Models\ListeningTask;
use App\Models\Reciter;
use App\Policies\ChildPolicy;
use App\Services\Quran\QuranRepo;
use App\Support\Form;
use Livewire\Component;

/** «ورد استماع» (AUDIO.md §6): teacher/parent sets a listening task; completion comes from real completed repeats. */
class ListeningTasks extends Component
{
    public Child $child;

    public bool $showForm = false;

    public array $f = [];

    public function canSet(): bool
    {
        $u = auth()->user();

        return $u->can('teach', $this->child) || (bool) ChildPolicy::guardianLink($u, $this->child);
    }

    public function create(int $surah = 114, int $from = 1, int $to = 0): void
    {
        abort_unless($this->canSet(), 403);
        $this->f = ['surah' => $surah, 'from' => $from, 'to' => $to ?: app(QuranRepo::class)->ayatCount($surah), 'each' => 3, 'range' => 3, 'due' => now()->addDays(3)->toDateString(), 'reciter' => ''];
        $this->showForm = true;
    }

    public function save(): void
    {
        abort_unless($this->canSet(), 403);
        $d = Form::normalize($this->f, [], ['due', 'reciter']);
        $n = app(QuranRepo::class)->ayatCount((int) ($d['surah'] ?? 1));
        $this->f = $d;
        $this->validate(['f.surah' => 'required|integer|min:1|max:114', 'f.from' => "required|integer|min:1|max:$n", 'f.to' => "required|integer|gte:f.from|max:$n",
            'f.each' => 'required|integer|min:1|max:20', 'f.range' => 'required|integer|min:1|max:20', 'f.due' => 'nullable|date', 'f.reciter' => 'nullable|string']);
        ListeningTask::create(['child_id' => $this->child->id, 'set_by' => auth()->id(), 'surah_no' => $d['surah'], 'ayah_from' => $d['from'], 'ayah_to' => $d['to'],
            'repeat_each' => $d['each'], 'repeat_range' => $d['range'], 'due_date' => $d['due'],
            'reciter_id' => $d['reciter'] ? Reciter::where('slug', $d['reciter'])->value('id') : null]);
        $this->showForm = false;
        $this->dispatch('toast', msg: 'اتحدد ورد الاستماع ✓');
    }

    public function render(QuranRepo $q)
    {
        return view('livewire.app.listening-tasks', [
            'tasks' => ListeningTask::where('child_id', $this->child->id)->with('reciter')->latest('id')->limit(6)->get(),
            'reciters' => Reciter::where('active', true)->orderBy('sort')->pluck('name_ar', 'slug'),
            'surahs' => collect($q->surahs())->map(fn ($s) => $s['name_ar'])->all(), 'q' => $q,
        ]);
    }
}
