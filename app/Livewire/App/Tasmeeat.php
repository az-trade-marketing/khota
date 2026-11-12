<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Models\Recitation;
use App\Models\VoiceTasmee;
use App\Policies\ChildPolicy;
use App\Services\Asr\VoiceTasmeeService;
use App\Services\Quran\QuranRepo;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * UPDATE-05 W3 «التسميعات»: every session of a learner (automatic / manual / self) with its status, and — without a child —
 * the reviewer inbox «محتاج مراجعة» across the learners this user may review. Tap → the result / review screen.
 */
class Tasmeeat extends Component
{
    public ?Child $child = null;

    #[Url(as: 'f', except: 'all')]
    public string $filter = 'all';   // all | review

    public function mount(?Child $child = null): void
    {
        $this->child = $child;
        if (! $child) {
            $this->filter = request()->query('f', 'review');
        }
    }

    public function retry(int $id, VoiceTasmeeService $svc): void
    {
        $v = VoiceTasmee::findOrFail($id);
        abort_unless(VoiceTasmeeService::canRecord(auth()->user(), $v->child) || VoiceTasmeeService::canReview(auth()->user(), $v->child), 403);
        $svc->retry($v);
        $this->dispatch('toast', msg: 'بيتحلل تاني…');
    }

    /** children whose sessions this user may see here */
    public static function reviewableIds(\App\Models\User $u): array
    {
        $ids = ChildPolicy::visibleQuery($u)->pluck('id');
        if ($self = \App\Services\Individual\IndividualAccount::selfChild($u)) {
            $ids->push($self->id);
        }

        return $ids->unique()->values()->all();
    }

    /** «محتاج مراجعة» badge — cheap: count first, check review rights only when something is pending; the global one cached 30 s. */
    public static function pendingCount(\App\Models\User $u, ?Child $c = null): int
    {
        if ($c) {
            $n = VoiceTasmee::where('child_id', $c->id)->whereIn('status', ['done', 'needs_review'])->count();

            return $n && VoiceTasmeeService::canReview($u, $c) ? $n : 0;
        }

        return (int) \Illuminate\Support\Facades\Cache::remember('khota:pending-voice:'.$u->id.':'.(\App\Support\GroupContext::id() ?? 0), 30, function () use ($u) {
            $rows = VoiceTasmee::whereIn('status', ['done', 'needs_review'])->whereIn('child_id', self::reviewableIds($u))->pluck('child_id');
            if ($rows->isEmpty()) {
                return 0;
            }
            $ok = $rows->unique()->filter(fn ($id) => VoiceTasmeeService::canReview($u, Child::withoutGlobalScopes()->find($id)))->flip();

            return $rows->filter(fn ($id) => $ok->has($id))->count();
        });
    }

    public function render(QuranRepo $quran)
    {
        $u = auth()->user();
        $ids = $this->child ? [$this->child->id] : self::reviewableIds($u);
        $voices = VoiceTasmee::whereIn('child_id', $ids)->when($this->filter === 'review', fn ($q) => $q->whereIn('status', ['done', 'needs_review']))
            ->latest('id')->limit(60)->get()->filter(fn ($v) => $this->child || VoiceTasmeeService::canReview($u, Child::withoutGlobalScopes()->find($v->child_id)));
        $autoIds = $voices->pluck('recitation_ids')->flatten()->filter()->all();
        $manual = $this->filter === 'review' ? collect() : Recitation::whereIn('child_id', $ids)->where('source', '!=', 'auto')->whereNotIn('id', $autoIds ?: [0])
            ->latest('recorded_at')->limit(60)->with('recorder')->get();
        $names = Child::withoutGlobalScopes()->whereIn('id', $voices->pluck('child_id')->merge($manual->pluck('child_id'))->unique())->pluck('name', 'id');
        $rows = $voices->map(fn ($v) => ['t' => $v->created_at, 'auto' => true, 'v' => $v, 'child' => $v->child_id,
            'parts' => collect($v->items)->map(fn ($p) => $quran->name($p['s']).' '.\App\Support\Ar::digits($p['from']).'–'.\App\Support\Ar::digits($p['to']))->implode(' + '),
            'score' => $v->recitation_ids ? round((float) Recitation::whereIn('id', $v->recitation_ids)->avg('final_score'), 2) : null])
            ->concat($manual->map(fn ($r) => ['t' => $r->recorded_at, 'auto' => false, 'r' => $r, 'child' => $r->child_id,
                'parts' => $quran->name($r->surah_no).' '.\App\Support\Ar::digits($r->ayah_from).'–'.\App\Support\Ar::digits($r->ayah_to), 'score' => (float) $r->final_score]))
            ->sortByDesc('t')->values()->take(60);

        return view('livewire.app.tasmeeat', ['rows' => $rows, 'names' => $names, 'pending' => $this->child ? self::pendingCount($u, $this->child) : null])
            ->layout('layouts.app', ['child' => $this->child, 'tab' => 'tasmee', 'title' => 'التسميعات']);
    }
}
