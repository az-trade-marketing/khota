<?php

namespace App\Livewire\Admin;

use App\Imports\ChildrenImport;
use App\Livewire\Concerns\WithListing;
use App\Models\Child;
use App\Models\Halaqa;
use App\Support\Form;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('layouts.admin', ['title' => 'الأطفال'])]
class Children extends Component
{
    use WithFileUploads, WithListing;

    #[Url(except: '')]
    public string $halaqa = '';

    #[Url(except: 'active')]
    public string $status = 'active';

    public bool $showForm = false;

    public bool $showImport = false;

    public array $f = [];

    public $file;

    public array $importReport = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->can('children.view_all'), 403);
    }

    public function create(): void
    {
        abort_unless(auth()->user()->can('children.manage'), 403);
        $this->f = ['name' => '', 'birth_date' => null, 'gender' => 'boy', 'halaqa_id' => $this->halaqa !== '' && $this->halaqa !== 'none' ? (int) $this->halaqa : null, 'joined_at' => now()->toDateString()];
        $this->resetErrorBag();
        $this->showForm = true;
    }

    public function save()
    {
        abort_unless(auth()->user()->can('children.manage'), 403);
        $d = Form::normalize($this->f, [], ['name', 'birth_date', 'joined_at']);
        $this->f = $d;
        $this->validate([
            'f.name' => 'required|string|max:80', 'f.birth_date' => 'nullable|date|before:today', 'f.gender' => 'required|in:boy,girl',
            'f.halaqa_id' => 'nullable|integer|exists:halaqat,id', 'f.joined_at' => 'nullable|date',
        ], [], ['f.name' => 'اسم الطفل', 'f.birth_date' => 'تاريخ الميلاد']);
        $c = Child::create($d + ['status' => 'active']);

        return redirect()->route('admin.children.show', $c)->with('status', 'اتضاف '.$c->name.' ✓ — اربط ولي الأمر تحت.');
    }

    public function import(): void
    {
        abort_unless(auth()->user()->can('children.manage'), 403);
        $this->validate(['file' => 'required|file|mimes:xlsx,xls|max:4096']);
        $imp = new ChildrenImport(auth()->user());
        Excel::import($imp, $this->file->getRealPath(), null, \Maatwebsite\Excel\Excel::XLSX);
        $this->importReport = $imp->report;
        $this->file = null;
    }

    public function render()
    {
        $q = Child::query()->with(['halaqa.teacher', 'guardians']);
        if ($n = $this->needle()) {
            $q->where(fn ($w) => $w->where('name_normalized', 'like', "%$n%")->orWhere('code', 'like', '%'.strtoupper($this->search).'%'));
        }
        if ($this->halaqa === 'none') {
            $q->whereNull('halaqa_id');
        } elseif ($this->halaqa !== '') {
            $q->where('halaqa_id', (int) $this->halaqa);
        }
        if ($this->status !== 'all') {
            $q->where('status', $this->status);
        }

        return view('livewire.admin.children', [
            'rows' => $this->applySort($q, ['name', 'code', 'birth_date'], 'name')->paginate(20),
            'halaqat' => Halaqa::orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }
}
