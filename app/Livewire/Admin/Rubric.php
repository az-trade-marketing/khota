<?php

namespace App\Livewire\Admin;

use App\Jobs\RecalcUnlocked;
use App\Support\Form;
use App\Support\GroupConfig;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** لائحة التقييم (CLAUDE.md §5.5): age bands, component weights (−/+ here only), levels. Save → unlocked evaluations recalc. */
#[Layout('layouts.admin', ['title' => 'لائحة التقييم'])]
class Rubric extends Component
{
    public array $bands = [];

    public array $comps = [];

    public array $levels = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->can('rubric.manage'), 403);
        $this->load();
    }

    private function load(): void
    {
        $this->bands = GroupConfig::table('age_bands')->orderBy('min_age')->get(['id', 'name', 'min_age', 'max_age', 'expected_pages_month', 'expected_new_segments_month'])->map(fn ($r) => (array) $r)->all();
        $this->comps = GroupConfig::table('eval_components')->orderBy('id')->get(['id', 'key', 'name_ar', 'weight', 'active'])->map(fn ($r) => (array) $r + ['active' => (bool) $r->active])->all();
        $this->levels = GroupConfig::table('eval_levels')->orderByDesc('min_score')->get(['id', 'name_ar', 'min_score', 'color'])->map(fn ($r) => (array) $r)->all();
    }

    public function step(int $i, int $d): void
    {
        $this->comps[$i]['weight'] = max(0, min(100, (int) $this->comps[$i]['weight'] + $d));
    }

    public function addBand(): void
    {
        $this->bands[] = ['id' => null, 'name' => '', 'min_age' => 0, 'max_age' => null, 'expected_pages_month' => 4, 'expected_new_segments_month' => null];
    }

    public function removeBand(int $i): void
    {
        unset($this->bands[$i]);
        $this->bands = array_values($this->bands);
    }

    public function addLevel(): void
    {
        $this->levels[] = ['id' => null, 'name_ar' => '', 'min_score' => 0, 'color' => '#8A5A0B'];
    }

    public function removeLevel(int $i): void
    {
        unset($this->levels[$i]);
        $this->levels = array_values($this->levels);
    }

    public function save(): void
    {
        $this->bands = array_map(fn ($b) => Form::normalize($b, [], ['name']), $this->bands);
        $this->comps = array_map(fn ($c) => Form::normalize($c, ['active'], ['name_ar', 'key']), $this->comps);
        $this->levels = array_map(fn ($l) => Form::normalize($l, [], ['name_ar', 'color']), $this->levels);
        $this->validate([
            'bands.*.name' => 'required|string|max:40', 'bands.*.min_age' => 'required|integer|min:3|max:30', 'bands.*.max_age' => 'nullable|integer|gte:bands.*.min_age|max:40',
            'bands.*.expected_pages_month' => 'required|numeric|min:0.25|max:100', 'bands.*.expected_new_segments_month' => 'nullable|integer|min:0|max:500',
            'comps.*.weight' => 'required|integer|min:0|max:100', 'comps.*.name_ar' => 'required|string|max:40',
            'levels.*.name_ar' => 'required|string|max:30', 'levels.*.min_score' => 'required|integer|min:0|max:100', 'levels.*.color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);
        if (collect($this->comps)->where('active', true)->sum('weight') <= 0) {
            $this->addError('comps', 'لازم مكوّن واحد على الأقل وزنه أكبر من صفر.');

            return;
        }
        $old = ['weights' => GroupConfig::table('eval_components')->pluck('weight', 'key')->all()];
        DB::transaction(function () {
            $now = now();
            // UPDATE-02 W2: a group edits its OWN rubric (copy of the defaults on first save); no group → platform defaults (owner)
            $gid = GroupContext::id();
            $scope = fn (string $t) => $gid ? DB::table($t)->where('group_id', $gid) : DB::table($t)->whereNull('group_id');
            if ($gid) {
                $maps = [];
                foreach (GroupConfig::RUBRIC as $t) {
                    $maps[$t] = GroupConfig::ensureOwn($t, $gid);
                }
                foreach (['bands' => 'age_bands', 'comps' => 'eval_components', 'levels' => 'eval_levels'] as $prop => $t) {
                    $this->{$prop} = array_map(fn ($r) => array_merge($r, ['id' => $r['id'] ? ($maps[$t][$r['id']] ?? $r['id']) : null]), $this->{$prop});
                }
            }
            $extra = $gid ? ['group_id' => $gid] : [];
            $keep = [];
            foreach ($this->bands as $b) {
                $data = ['name' => $b['name'], 'min_age' => $b['min_age'], 'max_age' => $b['max_age'], 'expected_pages_month' => $b['expected_pages_month'], 'expected_new_segments_month' => $b['expected_new_segments_month'], 'updated_at' => $now];
                $keep[] = $b['id'] ? tap($b['id'], fn () => $scope('age_bands')->where('id', $b['id'])->update($data)) : DB::table('age_bands')->insertGetId($data + $extra + ['created_at' => $now]);
            }
            $scope('age_bands')->whereNotIn('id', $keep)->whereNotIn('id', DB::table('evaluations')->whereNotNull('age_band_id')->select('age_band_id'))->delete();
            foreach ($this->comps as $c) {
                $scope('eval_components')->where('id', $c['id'])->update(['name_ar' => $c['name_ar'], 'weight' => $c['weight'], 'active' => (bool) $c['active'], 'updated_at' => $now]);
            }
            $keepL = [];
            foreach ($this->levels as $l) {
                $data = ['name_ar' => $l['name_ar'], 'min_score' => $l['min_score'], 'color' => strtoupper($l['color']), 'updated_at' => $now];
                $keepL[] = $l['id'] ? tap($l['id'], fn () => $scope('eval_levels')->where('id', $l['id'])->update($data)) : DB::table('eval_levels')->insertGetId($data + $extra + ['created_at' => $now]);
            }
            $scope('eval_levels')->whereNotIn('id', $keepL)->delete();
        });
        activity('rubric')->causedBy(auth()->user())->withProperties($old + ['new' => ['weights' => GroupConfig::table('eval_components')->pluck('weight', 'key')->all()]])->log('rubric changed');
        RecalcUnlocked::dispatch();
        $this->load();
        $this->dispatch('toast', msg: 'اتحفظت اللائحة ✓ — التقييمات غير المقفولة بتتحسب من جديد');
    }

    public function render()
    {
        $total = collect($this->comps)->where('active', true)->sum('weight');

        return view('livewire.admin.rubric', ['total' => $total]);
    }
}
