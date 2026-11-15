<?php

namespace App\Services\Plan;

use App\Models\Child;
use App\Models\Recitation;
use App\Models\User;
use App\Support\GroupContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * UPDATE-05 W1: plan items are completed ONLY by the user — «علّمت إنها خلصت ✓» (learner / guardian / teacher) or a saved
 * tasmee that COVERS the item (same surah, its range inside the recitation). Listening, time spent or page visits never
 * complete anything. Undo («رجّع») the same day. Every mark/undo logged (who, when, how).
 */
class PlanMarks
{
    public const KINDS = ['new' => 'new', 'near' => 'near_review', 'far' => 'far_review'];

    public static function key(array $it): string
    {
        return $it['surah'].':'.$it['from'].'-'.$it['to'];
    }

    /** Items of today's plan per kind: ['new' => [...], 'near_review' => [...], 'far_review' => [...]] */
    public static function items(array $plan): array
    {
        return ['new' => $plan['new'] ? [$plan['new']] : [], 'near_review' => $plan['near'] ?? [], 'far_review' => $plan['far'] ?? []];
    }

    /** Active (not undone) marks of the day keyed "kind|item". */
    public static function active(Child $c, ?Carbon $day = null): array
    {
        $day = ($day ?? today())->toDateString();

        return DB::table('plan_marks')->where('child_id', $c->id)->where('day', $day)->whereNull('undone_at')->orderBy('id')->get()
            ->keyBy(fn ($m) => $m->kind.'|'.$m->item)->all();
    }

    /**
     * Per kind: ['done' => bool, 'pending' => bool, 'mark' => last mark row|null] — a card is done when ALL its items are
     * marked. UPDATE-08 W4: a mark the CHILD made stays «مستني تأكيد» (pending, not done) until an adult confirms it,
     * when the group setting kid_marks_need_confirm is on (default).
     */
    public static function state(Child $c, array $plan): array
    {
        $marks = self::active($c);
        $confirm = collect($marks)->contains(fn ($m) => $m->marked_role === 'child' && ! $m->confirmed_at) && \App\Services\Kid\KidAccount::needsConfirm($c);
        $out = [];
        foreach (self::items($plan) as $kind => $items) {
            $rows = array_map(fn ($it) => $marks[$kind.'|'.self::key($it)] ?? null, $items);
            $all = $items && ! in_array(null, $rows, true);
            $pending = $all && $confirm && collect($rows)->contains(fn ($m) => $m->marked_role === 'child' && ! $m->confirmed_at);
            $out[$kind] = ['done' => $all && ! $pending, 'pending' => $pending, 'mark' => collect($rows)->filter()->sortByDesc('id')->first()];
        }

        return $out;
    }

    /** UPDATE-08 W4 «أكّد ✓»: an adult confirms the child's own marks of the day (audited). */
    public static function confirm(Child $c, string $kind, User $by, ?Carbon $day = null): int
    {
        $n = DB::table('plan_marks')->where('child_id', $c->id)->where('day', ($day ?? today())->toDateString())->where('kind', $kind)
            ->whereNull('undone_at')->where('marked_role', 'child')->whereNull('confirmed_at')
            ->update(['confirmed_at' => now(), 'confirmed_by' => $by->id, 'updated_at' => now()]);
        if ($n) {
            activity('plan')->causedBy($by)->performedOn($c)->withProperties(['kind' => $kind])->log('child plan mark confirmed');
        }

        return $n;
    }

    public static function mark(Child $c, string $kind, array $items, ?User $by, string $how = 'button', ?int $recitationId = null, ?string $role = null, ?Carbon $day = null): int
    {
        $n = 0;
        $day ??= today();
        $active = self::active($c, $day);
        foreach ($items as $it) {
            if (isset($active[$kind.'|'.self::key($it)])) {
                continue;
            }
            DB::table('plan_marks')->insert(['child_id' => $c->id, 'group_id' => GroupContext::id() ?? \App\Services\Kid\KidAccount::groupId($c), 'day' => $day->toDateString(), 'kind' => $kind,
                'item' => self::key($it), 'how' => $how, 'recitation_id' => $recitationId, 'marked_by' => $by?->id, 'marked_role' => $role,
                'created_at' => now(), 'updated_at' => now()]);
            $n++;
        }
        if ($n) {
            activity('plan')->causedBy($by)->performedOn($c)->withProperties(['kind' => $kind, 'items' => array_map([self::class, 'key'], $items), 'how' => $how, 'recitation' => $recitationId])->log('plan item marked done');
            if ($role === 'child') { // UPDATE-08 W4: the child's own mark goes to the responsible adults
                $label = ['new' => 'الحفظ الجديد', 'near_review' => 'مراجعة القريب', 'far_review' => 'مراجعة القديم'][$kind] ?? $kind;
                $confirm = \App\Services\Kid\KidAccount::needsConfirm($c);
                try {
                    \App\Services\Kid\KidAccount::notifyAdults($c, $confirm ? 'محتاج تأكيدك' : 'علّم خطوة ✓', explode(' ', $c->name)[0].' علّم «'.$label.'» إنه خلص'.($confirm ? ' — أكّدها لو سمّعها فعلًا' : ''), route('app.plan', $c));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        return $n;
    }

    public static function undo(Child $c, string $kind, ?User $by, ?Carbon $day = null): int
    {
        $n = DB::table('plan_marks')->where('child_id', $c->id)->where('day', ($day ?? today())->toDateString())->where('kind', $kind)->whereNull('undone_at')
            ->update(['undone_at' => now(), 'undone_by' => $by?->id, 'updated_at' => now()]);
        if ($n) {
            activity('plan')->causedBy($by)->performedOn($c)->withProperties(['kind' => $kind])->log('plan item mark undone');
        }

        return $n;
    }

    /** A saved tasmee (manual / self / automatic, provisional or reviewed) marks every item of TODAY's plan it covers. */
    public static function fromRecitation(Recitation $r): void
    {
        if (! $r->recorded_at || ! $r->recorded_at->isToday()) {
            return;
        }
        $c = $r->child;
        $plan = app(PlanService::class)->today($c);
        foreach (self::items($plan) as $kind => $items) {
            $covered = array_values(array_filter($items, fn ($it) => (int) $it['surah'] === (int) $r->surah_no && $r->ayah_from <= $it['from'] && $r->ayah_to >= $it['to']));
            if ($covered) {
                self::mark($c, $kind, $covered, $r->recorder ?? User::find($r->recorded_by), 'tasmee', $r->id, $r->source);
            }
        }
    }
}
