<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Models\Evaluation;
use App\Support\GroupConfig;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/** التقييم الشهري (prototype tab "التقييم"). Weights read-only here; peers shown to staff + own guardians only (never children). */
class EvaluationTab extends Component
{
    public Child $child;

    #[Url]
    public string $period = '';

    #[Url]
    public string $group = 'age';

    public function mount(Child $child): void
    {
        $this->child = $child;
        if (! $this->period) {
            $this->period = Evaluation::where('child_id', $child->id)->orderByDesc('period')->value('period') ?? now()->format('Y-m');
        }
    }

    public function render()
    {
        $e = Evaluation::where('child_id', $this->child->id)->where('period', $this->period)->first();
        $periods = Evaluation::where('child_id', $this->child->id)->orderByDesc('period')->pluck('period');
        $peers = collect();
        $groupSize = 0;
        if ($e) {
            $q = Evaluation::where('period', $this->period)->where('child_id', '!=', $this->child->id);
            if ($this->group === 'age') {
                $q->where('age_band_id', $e->age_band_id);
            } elseif ($this->group === 'halaqa') {
                $q->whereIn('child_id', DB::table('children')->where('halaqa_id', $this->child->halaqa_id ?: -1)->select('id'));
            }
            $peers = $q->pluck('final_score')->map(fn ($v) => (int) $v);   // values only — no names
            $groupSize = $peers->count() + 1;
        }

        return view('livewire.app.evaluation', [
            'e' => $e, 'periods' => $periods, 'peers' => $peers, 'groupSize' => $groupSize,
            'comps' => GroupConfig::table('eval_components')->orderBy('id')->get()->keyBy('key'),
            'bands' => GroupConfig::table('age_bands')->orderBy('min_age')->get(),
        ])->layout('layouts.app', ['child' => $this->child, 'tab' => 'eval', 'title' => 'التقييم']);
    }
}
