<?php

namespace App\Livewire\Admin;

use App\Models\Evaluation;
use App\Models\Halaqa;
use App\Services\Eval\EvaluationService;
use App\Support\Ar;
use App\Support\GroupConfig;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Admin evaluations: calculate, review, comment, lock, print. */
#[Layout('layouts.admin', ['title' => 'التقييمات الشهرية'])]
class Evaluations extends Component
{
    use WithPagination;

    #[Url]
    public string $period = '';

    #[Url(except: '')]
    public string $halaqa = '';

    public ?int $editing = null;

    public string $comment = '';

    public bool $showComment = false;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('evaluations.view_all'), 403);
        $this->period = $this->period ?: (Evaluation::max('period') ?? now()->subMonthNoOverflow()->format('Y-m'));
    }

    public function paginationView()
    {
        return 'vendor.pagination.khota';
    }

    public function calculate(EvaluationService $svc): void
    {
        abort_unless(auth()->user()->can('evaluations.manage'), 403);
        $n = $svc->calculateAll($this->period);
        $this->dispatch('toast', msg: 'اتحسب '.Ar::digits($n).' تقييم ✓ (المقفول متغيرش)');
    }

    public function editComment(int $id): void
    {
        $e = Evaluation::findOrFail($id);
        $this->editing = $id;
        $this->comment = (string) $e->teacher_comment;
        $this->showComment = true;
    }

    public function saveComment(): void
    {
        abort_unless(auth()->user()->can('evaluations.manage'), 403);
        $this->validate(['comment' => 'nullable|string|max:1000']);
        Evaluation::whereKey($this->editing)->update(['teacher_comment' => $this->comment ?: null]);
        $this->showComment = false;
    }

    public function toggleLock(int $id): void
    {
        abort_unless(auth()->user()->can('evaluations.manage'), 403);
        $e = Evaluation::findOrFail($id);
        if ($e->locked_at) {
            abort_unless(auth()->user()->isAdmin(), 403);
            $e->forceFill(['locked_at' => null, 'locked_by' => null])->save();
        } else {
            $e->forceFill(['locked_at' => now(), 'locked_by' => auth()->id()])->save();
        }
        activity('evaluations')->causedBy(auth()->user())->performedOn($e)->log($e->locked_at ? 'locked' : 'unlocked');
    }

    public function lockAll(): void
    {
        abort_unless(auth()->user()->can('evaluations.manage'), 403);
        Evaluation::where('period', $this->period)->whereNull('locked_at')->update(['locked_at' => now(), 'locked_by' => auth()->id()]);
        activity('evaluations')->causedBy(auth()->user())->withProperties(['period' => $this->period])->log('period locked');
    }

    public function render()
    {
        $q = Evaluation::where('period', $this->period)->with(['child.halaqa', 'band'])->orderByDesc('final_score');
        if ($this->halaqa === 'none') {
            $q->whereHas('child', fn ($c) => $c->whereNull('halaqa_id'));
        } elseif ($this->halaqa !== '') {
            $q->whereHas('child', fn ($c) => $c->where('halaqa_id', (int) $this->halaqa));
        }

        return view('livewire.admin.evaluations', [
            'rows' => $q->paginate(20),
            'periods' => Evaluation::distinct()->orderByDesc('period')->pluck('period'),
            'halaqat' => Halaqa::orderBy('name')->pluck('name', 'id'),
            'comps' => GroupConfig::table('eval_components')->orderBy('id')->pluck('name_ar', 'key'),
        ]);
    }
}
