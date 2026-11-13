<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithListing;
use App\Models\Halaqa;
use App\Models\User;
use App\Support\Form;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'المجموعات الفرعية'])]
class Halaqat extends Component
{
    use WithListing;

    public ?int $editing = null;

    public bool $showForm = false;

    public array $f = [];

    public const DAYS = [6 => 'السبت', 0 => 'الأحد', 1 => 'الاثنين', 2 => 'الثلاثاء', 3 => 'الأربعاء', 4 => 'الخميس', 5 => 'الجمعة'];

    public function mount(): void
    {
        abort_unless(auth()->user()->can('halaqat.view_all'), 403);
    }

    public function create(): void
    {
        $this->authorizeManage();
        $this->editing = null;
        $this->f = ['name' => '', 'teacher_id' => null, 'gender' => 'mixed', 'days' => [], 'time' => '16:00', 'duration' => 90, 'active' => true, 'resp' => []];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeManage();
        $h = Halaqa::findOrFail($id);
        $this->editing = $h->id;
        $this->f = ['name' => $h->name, 'teacher_id' => $h->teacher_id, 'gender' => $h->gender, 'days' => array_map('strval', $h->scheduleDays()),
            'time' => $h->schedule['time'] ?? '16:00', 'duration' => $h->schedule['duration'] ?? 90, 'active' => $h->active,
            'resp' => $h->responsibles()->pluck('users.id')->map(fn ($i) => (string) $i)->all()];
        $this->showForm = true;
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->can('halaqat.manage'), 403);
    }

    public function save(): void
    {
        $this->authorizeManage();
        $d = Form::normalize($this->f, ['active'], ['time', 'name']);
        $this->f = $d + ['days' => []];
        $this->validate([
            'f.name' => 'required|string|max:80',
            'f.teacher_id' => 'nullable|integer|exists:users,id',
            'f.gender' => 'required|in:boys,girls,mixed',
            'f.days' => 'array',
            'f.time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'f.duration' => 'nullable|integer|min:15|max:300',
            'f.resp' => 'array',
        ], [], ['f.name' => 'اسم المجموعة الفرعية']);
        // UPDATE-02 W2: teacher + responsible people must be members of this group
        $members = User::query()->pluck('id')->map(fn ($i) => (int) $i)->all();
        $resp = array_values(array_intersect(array_map('intval', $d['resp'] ?? []), $members));
        abort_if($d['teacher_id'] && ! in_array((int) $d['teacher_id'], $members, true), 422);
        $data = [
            'name' => $d['name'], 'teacher_id' => $d['teacher_id'], 'gender' => $d['gender'], 'active' => $d['active'],
            'schedule' => ['days' => array_values(array_map('intval', $d['days'] ?? [])), 'time' => $d['time'], 'duration' => $d['duration']],
        ];
        $h = $this->editing ? tap(Halaqa::findOrFail($this->editing))->update($data) : Halaqa::create($data);
        $sync = [];
        foreach (array_unique(array_filter([...$resp, (int) $d['teacher_id']])) as $uid) {
            $sync[$uid] = ['kind' => User::find($uid)?->hasRole('teacher') ? 'teacher' : 'guardian'];
        }
        $old = $h->responsibles()->pluck('users.id')->all();
        $h->responsibles()->sync($sync);
        activity('groups')->causedBy(auth()->user())->performedOn($h)->withProperties(['old' => $old, 'new' => array_keys($sync)])->log('sub-group responsibles changed');
        $this->showForm = false;
        $this->dispatch('toast', msg: 'اتحفظت المجموعة الفرعية ✓');
    }

    public function render()
    {
        $q = Halaqa::query()->with('teacher')->withCount(['children' => fn ($c) => $c->where('status', 'active')]);
        if ($n = $this->needle()) {
            $q->where('name', 'like', "%{$this->search}%");
        }

        return view('livewire.admin.halaqat', [
            'rows' => $this->applySort($q, ['name', 'children_count'], 'name')->paginate(20),
            'teachers' => User::role('teacher')->orderBy('name')->pluck('name', 'id')->all(),
            'members' => User::query()->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }
}
