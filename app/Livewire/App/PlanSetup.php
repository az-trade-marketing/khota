<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Models\Goal;
use App\Notifications\SimpleNotice;
use App\Policies\ChildPolicy;
use App\Services\Plan\GoalService;
use App\Services\Plan\PlanService;
use App\Services\Plan\SplitDefaults;
use App\Services\Quran\QuranRepo;
use App\Support\Ar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * UPDATE-07 W3 «خطة الحفظ» (board Plan.dc.html) — ONE screen, three questions with big tiles, no jargon:
 *  1 «يحفظ إيه؟» جزء عمّ / جزء تبارك / سورة أو أكتر / القرآن كله (continues from his real position),
 *  2 «بسرعة قد إيه؟» هادي ٣ / متوسط ٥ / سريع ١٠ ayat per day — or «حدد تاريخ يخلص فيه» (computes the daily amount),
 *  3 «أيام الحفظ» 7 day chips (the other days = review only).
 * Live summary + «ابدأ الخطة». Everything else behind «إعدادات أكتر». Same screen for «عدّل الهدف» (pre-filled) and for a
 * teacher setting the same plan for several children at once. Replaces the old 3-step goal wizard.
 */
class PlanSetup extends Component
{
    public Child $child;

    public array $kids = [];          // selected learners (teacher: several)

    public string $what = 'juz30';    // juz30 | juz29 | surahs | quran

    public int $fromSurah = 78;

    public int $toSurah = 114;

    public int $pace = 5;             // ayat per memorisation day; 0 = by date

    public string $due = '';

    public array $days = [];          // Carbon dayOfWeek (0 = Sunday … 6 = Saturday)

    public bool $more = false;

    public string $direction = 'backward';

    public int $far = 3;

    public ?int $editId = null;

    public bool $confirmDelete = false;

    public const PACES = [3 => ['هادي', '🐢'], 5 => ['متوسط', '🚶'], 10 => ['سريع', '🏃']];

    public const DAYS = [6 => 'سبت', 0 => 'حد', 1 => 'اتنين', 2 => 'تلات', 3 => 'أربع', 4 => 'خميس', 5 => 'جمعة'];

    public function mount(Child $child): void
    {
        abort_unless(auth()->user()->can('setGoal', $child), 403);
        $this->child = $child;
        $this->kids = [$child->id];
        $this->days = \App\Services\Plan\Calendar::days($child);
        $this->direction = \App\Services\Plan\QuranOrder::direction($child);
        $this->far = (int) ($child->far_review_daily ?? app(\App\Services\Settings::class)->get('far_review_daily', 3));
        $this->due = now()->addMonths(3)->toDateString();
        if ($g = Goal::where('child_id', $child->id)->whereIn('status', ['active', 'paused'])->latest('id')->first()) {
            $this->editId = $g->id;
            $t = $g->target ?? [];
            [$this->what, $this->fromSurah, $this->toSurah] = match (true) {
                $g->target_type === 'juz' && (int) ($t['juz'] ?? 0) === 29 => ['juz29', 67, 77],
                $g->target_type === 'juz' && (int) ($t['juz'] ?? 0) === 30 => ['juz30', 78, 114],
                $g->target_type === 'whole_quran' => ['quran', 1, 114],
                $g->target_type === 'surah_range' => ['surahs', (int) ($t['from_surah'] ?? 78), (int) ($t['to_surah'] ?? 114)],
                default => ['juz30', 78, 114],
            };
            $this->pace = in_array((int) $g->daily_ayat, [3, 5, 10], true) ? (int) $g->daily_ayat : ($g->daily_ayat ? (int) $g->daily_ayat : 0);
            $this->due = $g->due_date->toDateString();
        } elseif ($this->memorisedIn(78, 114)['done'] === 37) {
            $this->what = 'juz29'; // جزء عمّ already done → the next obvious one
        }
    }

    /** learners this user may plan for together (his sub-groups' children), the current one first */
    private function choices()
    {
        $u = auth()->user();
        $ids = ChildPolicy::responsibleHalaqaIds($u);
        if (! $ids) {
            return collect([$this->child]);
        }
        $list = Child::whereIn('id', DB::table('child_group')->whereIn('halaqa_id', $ids)->select('child_id'))->where('status', 'active')->orderBy('name')->get();

        return collect([$this->child])->merge($list->reject(fn ($c) => $c->id === $this->child->id))->filter(fn ($c) => $u->can('setGoal', $c))->values();
    }

    public function toggleKid(int $id): void
    {
        abort_unless($this->choices()->contains('id', $id), 403);
        $this->kids = in_array($id, $this->kids, true) ? array_values(array_diff($this->kids, [$id])) : array_merge($this->kids, [$id]);
        if (! $this->kids) {
            $this->kids = [$this->child->id];
        }
    }

    public function toggleDay(int $d): void
    {
        abort_unless(array_key_exists($d, self::DAYS), 422);
        $this->days = in_array($d, $this->days, true) ? array_values(array_diff($this->days, [$d])) : array_merge($this->days, [$d]);
        if (! $this->days) {
            $this->days = [$d]; // at least one memorisation day
        }
    }

    /** surahs fully memorised in [from, to] */
    private function memorisedIn(int $from, int $to, ?Child $c = null): array
    {
        $c ??= $this->child;
        $rows = DB::table('segments')->where('child_id', $c->id)->whereNull('deleted_at')->whereBetween('surah_no', [$from, $to])
            ->selectRaw("surah_no, SUM(CASE WHEN status = 'memorised' THEN 1 ELSE 0 END) m, COUNT(*) n")->groupBy('surah_no')->get();

        return ['done' => $rows->filter(fn ($r) => (int) $r->m === (int) $r->n && $r->n > 0)->count(), 'of' => $to - $from + 1];
    }

    /** [type, payload, title] */
    private function target(): array
    {
        $q = app(QuranRepo::class);
        [$f, $t] = [min($this->fromSurah, $this->toSurah), max($this->fromSurah, $this->toSurah)];

        return match ($this->what) {
            'juz29' => ['juz', ['juz' => 29], 'ختم جزء تبارك'],
            'quran' => ['whole_quran', [], 'ختم القرآن كله'],
            'surahs' => ['surah_range', ['from_surah' => $f, 'to_surah' => $t], $f === $t ? 'سورة '.$q->name($f) : 'من سورة '.$q->name($f).' لسورة '.$q->name($t)],
            default => ['juz', ['juz' => 30], 'ختم جزء عمّ'],
        };
    }

    /** the date the n-th memorisation day falls on, using the CHOSEN days */
    public static function finish(array $days, float $n, ?Carbon $from = null): Carbon
    {
        $d = ($from ?? now())->copy()->startOfDay();
        $left = (int) ceil($n);
        if ($left <= 0 || ! $days) {
            return $d;
        }
        for ($i = 0; $i < 4000; $i++, $d->addDay()) {
            if (in_array($d->dayOfWeek, $days, true) && --$left === 0) {
                return $d;
            }
        }

        return $d;
    }

    private function draft(Child $c): Goal
    {
        [$type, $payload, $title] = $this->target();
        $g = new Goal(['child_id' => $c->id, 'title' => $title, 'target_type' => $type, 'target' => $payload, 'start_date' => now()->toDateString(),
            'due_date' => now()->addYear()->toDateString(), 'days_per_week' => null, 'daily_ayat' => $this->pace > 0 ? $this->pace : null, 'status' => 'active']);
        $g->setRelation('child', $c);
        $rem = app(GoalService::class)->remaining($g, $c)['ayat'];
        $g->due_date = $this->pace > 0 ? self::finish($this->days, $rem / $this->pace)->toDateString() : Carbon::parse($this->due ?: now()->addMonths(3))->toDateString();

        return $g;
    }

    public function save(GoalService $gs, PlanService $ps)
    {
        $u = auth()->user();
        if ($this->pace === 0 && (! $this->due || Carbon::parse($this->due)->lte(now()->startOfDay()))) {
            $this->addError('due', 'اختار تاريخ بعد النهارده.');

            return null;
        }
        $choices = $this->choices();
        $kids = $choices->whereIn('id', $this->kids)->values();
        abort_if($kids->isEmpty(), 403);
        foreach ($kids as $c) {
            abort_unless($u->can('setGoal', $c), 403);
            // the learner's days + options (prefs / columns) — audited with the goal
            $c->forceFill(['prefs' => array_merge($c->prefs ?? [], ['plan_days' => array_values($this->days)])])->save();
            if ($this->more) {
                $c->forceFill(['plan_direction' => in_array($this->direction, ['backward', 'forward'], true) ? $this->direction : null,
                    'far_review_daily' => max(0, min(20, $this->far))])->save();
            }
            $c->refresh();
            $d = $this->draft($c);
            $existing = Goal::where('child_id', $c->id)->whereIn('status', ['active', 'paused'])->latest('id')->first();
            if ($existing && $c->id === $this->child->id && $this->editId === $existing->id) {
                self::applyEditFor($existing, $c, ['title' => $d->title, 'target_type' => $d->target_type, 'target' => $d->target,
                    'due_date' => $d->due_date->toDateString(), 'days_per_week' => null, 'daily_ayat' => $d->daily_ayat, 'status' => 'active', 'paused_at' => null], 'scope');
                $g = $existing->fresh();
            } else {
                $existing?->update(['status' => 'replaced']);
                $role = $u->isAdmin() ? 'admin' : (ChildPolicy::isHalaqaTeacher($u, $c) ? 'teacher' : ((int) $c->self_user_id === (int) $u->id ? 'self' : 'parent'));
                $g = $d;
                $g->setRelations([]);
                $g->forceFill(['created_by' => $u->id, 'created_role' => $role])->save();
                $gs->refresh($g);
                $to = ($role === 'parent' || $role === 'self' ? collect([$c->halaqa?->teacher]) : collect())->merge($c->guardians)->filter(fn ($x) => $x && $x->id !== $u->id)->unique('id');
                foreach ($to as $x) {
                    $x->notify(new SimpleNotice($u->name.' حدد خطة لـ'.$c->name.': '.$g->title.' — '.Ar::digits($g->daily_ayat ?: 0).' آيات في اليوم', route('app.plan', $c)));
                }
                activity('goals')->causedBy($u)->performedOn($c)->withProperties(['goal' => $g->title, 'due' => $g->due_date->toDateString(), 'daily' => $g->daily_ayat,
                    'days' => $this->days, 'role' => $role, 'replaced' => $existing?->id, 'screen' => 'plan-setup'])->log('goal set');
            }
            // the split of the surahs still to memorise follows the daily amount (W4); memorised parts never change
            if ($g->daily_ayat) {
                app(SplitDefaults::class)->apply($c, $g, (int) $g->daily_ayat, $u);
            }
            $ps->build($c, now());
        }
        session()->flash('status', $kids->count() > 1 ? 'اتحفظت الخطة لـ'.Ar::digits($kids->count()).' أطفال ✓' : 'اتحفظت الخطة ✓ — خطة النهارده اتحسبت');

        return redirect()->route('app.today', $this->child); // UPDATE-09 W4: the plan lands on «النهارده»
    }

    public function pause()
    {
        $g = Goal::where('child_id', $this->child->id)->whereKey($this->editId)->whereIn('status', ['active', 'paused'])->firstOrFail();
        $paused = $g->status === 'paused';
        self::applyEditFor($g, $this->child, $paused ? ['status' => 'active', 'paused_at' => null] : ['status' => 'paused', 'paused_at' => now()], $paused ? 'resume' : 'pause');
        session()->flash('status', $paused ? 'الهدف رجع يشتغل ✓' : 'الهدف متوقف مؤقتًا — الخطة بقت بالمعدل العادي');

        return redirect()->route('app.today', $this->child); // UPDATE-09 W4: the plan lands on «النهارده»
    }

    public function deleteGoal()
    {
        $g = Goal::where('child_id', $this->child->id)->whereKey($this->editId)->whereIn('status', ['active', 'paused'])->firstOrFail();
        if (! $this->confirmDelete) {
            $this->confirmDelete = true;

            return null;
        }
        self::applyEditFor($g, $this->child, ['status' => 'deleted'], 'delete');
        session()->flash('status', 'اتمسح الهدف — الحفظ نفسه زي ما هو');

        return redirect()->route('app.today', $this->child); // UPDATE-09 W4: the plan lands on «النهارده»
    }

    public function render(QuranRepo $q, GoalService $gs)
    {
        $d = $this->draft($this->child);
        $rem = $gs->remaining($d, $this->child);
        $perDay = $this->pace > 0 ? $this->pace : ($rem['ayat'] > 0 ? (int) ceil($rem['ayat'] / max(1, $this->countDays(Carbon::parse($this->due ?: now()->addMonths(3))))) : 0);
        $j30 = $this->memorisedIn(78, 114);
        $j29 = $this->memorisedIn(67, 77);

        return view('livewire.app.plan-setup', [
            'first' => explode(' ', $this->child->name)[0], 'goal' => $d, 'rem' => $rem, 'perDay' => $perDay,
            'tiles' => [
                'juz30' => ['جزء عمّ', $j30['done'] ? 'حافظ '.Ar::digits($j30['done']).' من '.Ar::digits(37).' سورة' : Ar::digits(37).' سورة · '.Ar::digits(564).' آية'],
                'juz29' => ['جزء تبارك', $j29['done'] ? 'حافظ '.Ar::digits($j29['done']).' من '.Ar::digits(11).' سورة' : Ar::digits(11).' سورة · '.Ar::digits(431).' آية'],
                'surahs' => ['سورة أو أكتر', 'اختار من القايمة'],
                'quran' => ['القرآن كله', 'يكمّل من مكانه'],
            ],
            'surahs' => collect($q->surahs())->mapWithKeys(fn ($s) => [(int) $s['id'] => $s['name_ar']])->all(),
            'choices' => $this->choices(), 'existing' => $this->editId ? Goal::find($this->editId) : null,
        ])->layout('layouts.app', ['child' => $this->child, 'title' => 'خطة الحفظ', 'tab' => 'plan']);
    }

    /** Apply + audit (old → new, who, role) + recompute the forecast and the plan from the REAL position + tell the other side. */
    public static function applyEditFor(Goal $g, Child $c, array $new, string $what): void
    {
        $u = auth()->user();
        $old = collect($new)->mapWithKeys(fn ($v, $k) => [$k => $g->getOriginal($k) instanceof \DateTimeInterface ? $g->getOriginal($k)->format('Y-m-d') : $g->getOriginal($k)])->all();
        $g->fill($new)->save();
        app(GoalService::class)->refresh($g);
        app(PlanService::class)->build($c, now());
        $role = $u->isAdmin() ? 'admin' : (ChildPolicy::isHalaqaTeacher($u, $c) ? 'teacher' : ((int) $c->self_user_id === (int) $u->id ? 'self' : 'parent'));
        activity('goals')->causedBy($u)->performedOn($c)->withProperties(['goal' => $g->id, 'what' => $what, 'role' => $role, 'old' => $old, 'new' => $new])->log('goal edited');
        // tell the other side (teacher ↔ parents), never the editor himself
        $to = ($role === 'parent' || $role === 'self' ? collect([$c->halaqa?->teacher]) : collect())->merge($c->guardians)->filter(fn ($x) => $x && $x->id !== $u->id)->unique('id');
        $label = ['settings' => 'عدّل', 'scope' => 'غيّر', 'pause' => 'وقّف مؤقتًا', 'resume' => 'رجّع', 'delete' => 'مسح'][$what] ?? 'عدّل';
        foreach ($to as $x) {
            $x->notify(new SimpleNotice($u->name.' '.$label.' هدف '.$c->name.': '.$g->title, route('app.plan', $c)));
        }
    }

    private function countDays(Carbon $to): int
    {
        $n = 0;
        for ($d = now()->startOfDay(); $d->lte($to); $d->addDay()) {
            $n += in_array($d->dayOfWeek, $this->days, true) ? 1 : 0;
        }

        return $n;
    }
}
