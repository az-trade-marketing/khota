<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Policies\ChildPolicy;
use App\Services\Deeds\DeedService;
use App\Services\Plan\PlanMarks;
use App\Services\Plan\PlanService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * UPDATE-06 W3 — the OUTBOX endpoint: a batch of offline writes (plan marks, worship log), each processed ONCE by uuid
 * (sync_events) — replays return the stored result. Append-only events → no conflicts. The client never waits for this.
 */
class SyncController extends Controller
{
    public const TYPES = ['mark', 'unmark', 'deed', 'feedback', 'hl_save', 'hl_del', 'sched'];

    public function push(Request $r)
    {
        $d = $r->validate(['device' => 'nullable|string|max:40', 'items' => 'required|array|max:100', 'items.*.uuid' => 'required|uuid',
            'items.*.type' => 'required|in:'.implode(',', self::TYPES), 'items.*.body' => 'required|array', 'items.*.at' => 'nullable|date']);
        $out = [];
        foreach ($d['items'] as $it) {
            $done = DB::table('sync_events')->where('uuid', $it['uuid'])->first();
            if ($done) {
                $out[] = ['uuid' => $it['uuid'], 'status' => $done->status, 'message' => $done->message];

                continue;
            }
            [$status, $msg, $childId] = $this->apply($r, $it['type'], $it['body'], isset($it['at']) ? Carbon::parse($it['at']) : now());
            DB::table('sync_events')->insertOrIgnore(['uuid' => $it['uuid'], 'user_id' => $r->user()?->id, 'child_id' => $childId, 'type' => $it['type'],
                'device' => $d['device'] ?? null, 'status' => $status, 'message' => $msg, 'client_at' => $it['at'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
            $out[] = ['uuid' => $it['uuid'], 'status' => $status, 'message' => $msg];
        }

        return response()->json(['items' => $out, 'token' => now()->timestamp]);
    }

    /** @return array{0:string,1:?string,2:?int} */
    private function apply(Request $r, string $type, array $b, Carbon $at): array
    {
        $u = $r->user();
        if ($type === 'feedback') { // UPDATE-08 W5: written offline, sent when the internet is back (guests too; never from a kid session)
            if (! $u && $r->session()->get('kid_child_id')) {
                return ['rejected', 'not from the child view', null];
            }
            $key = 'feedback:'.($u?->id ?? $r->ip());
            if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key, 10)) {
                return ['rejected', 'too many', null];
            }
            \Illuminate\Support\Facades\RateLimiter::hit($key, 3600);
            try {
                $id = app(\App\Services\Feedback\FeedbackService::class)->create(['type' => $b['type'] ?? '', 'message' => $b['message'] ?? '', 'name' => $b['name'] ?? null,
                    'contact' => $b['contact'] ?? null, 'uuid' => $b['uuid'] ?? null, 'meta' => (array) ($b['meta'] ?? []) + ['offline' => true]],
                    $u, \App\Services\Feedback\FeedbackService::fromDataUrl($b['image'] ?? null), $r->ip());

                return ['ok', 'feedback '.$id, null];
            } catch (\Illuminate\Validation\ValidationException $e) {
                return ['rejected', collect($e->errors())->flatten()->first(), null];
            }
        }
        if ($type === 'hl_save' || $type === 'hl_del') { // UPDATE-08 W7 «علّم ولوّن» (members only)
            if (! $u) {
                return ['rejected', 'sign in', null];
            }
            try {
                $svc = app(\App\Services\Quran\HighlightService::class);
                $type === 'hl_save' ? $svc->save($u, $b) : $svc->delete($u, (string) ($b['u'] ?? ''));

                return ['ok', null, null];
            } catch (\Illuminate\Validation\ValidationException $e) {
                return ['rejected', collect($e->errors())->flatten()->first(), null];
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                return ['rejected', 'forbidden', null];
            }
        }
        $kidId = (int) $r->session()->get('kid_child_id');
        $c = Child::withoutGlobalScopes()->find((int) ($b['child'] ?? 0));
        if (! $c) {
            return ['rejected', 'learner not found', null];
        }
        $asKid = ! $u && $kidId === $c->id;
        if ($type === 'sched') { // UPDATE-09 W3: a schedule edit made offline (today or a future day)
            if (! $u) {
                return ['rejected', 'sign in', $c->id];
            }
            try {
                return \App\Support\GroupContext::run(GroupContextFor::child($u, $c), function () use ($u, $c, $b) {
                    $d = ['day' => (string) ($b['day'] ?? ''), 'action' => (string) ($b['action'] ?? ''), 'to_ayah' => $b['to_ayah'] ?? null, 'surah' => $b['surah'] ?? null,
                        'before' => is_array($b['before'] ?? null) ? $b['before'] : null, 'group' => ! empty($b['group'])];
                    if (! in_array($d['action'], ['custom', 'off', 'review', 'postpone', 'surah', 'clear', 'restore'], true) || ! strtotime($d['day'])) {
                        return ['rejected', 'bad edit', $c->id];
                    }
                    if (Carbon::parse($d['day'])->lt(today())) {
                        return ['rejected', 'day passed', $c->id];
                    }
                    \App\Http\Controllers\V2Controller::applyEdit($u, $c, $d, app(\App\Services\Plan\ScheduleService::class));

                    return ['ok', null, $c->id];
                });
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                return ['rejected', 'not allowed', $c->id];
            }
        }
        $day = Carbon::parse($b['day'] ?? $at->toDateString())->startOfDay();
        if ($day->gt(today()) || $day->lt(today()->subDays(7))) {
            return ['rejected', 'day out of range', $c->id];
        }
        try {
            return \App\Support\GroupContext::run(GroupContextFor::child($u, $c), function () use ($type, $b, $u, $c, $asKid, $day) {
                if ($type === 'mark' || $type === 'unmark') {
                    $may = $asKid || ($u && ((int) $c->self_user_id === (int) $u->id || $u->can('teach', $c) || ChildPolicy::guardianLink($u, $c) !== null));
                    if (! $may || ! in_array($b['kind'] ?? '', PlanMarks::KINDS, true)) {
                        return ['rejected', 'not allowed', $c->id];
                    }
                    if ($type === 'unmark') {
                        PlanMarks::undo($c, $b['kind'], $u, $day);

                        return ['ok', null, $c->id];
                    }
                    $plan = $day->isToday() ? app(PlanService::class)->today($c) : null;
                    $items = $plan ? (PlanMarks::items($plan)[$b['kind']] ?? []) : array_map(fn ($k) => self::itemFromKey($k), (array) ($b['items'] ?? []));
                    $role = $asKid ? 'child' : ((int) $c->self_user_id === (int) $u->id ? 'self' : ($u->can('teach', $c) ? 'teacher' : 'parent'));
                    PlanMarks::mark($c, $b['kind'], array_values(array_filter($items)), $u, 'button', null, $role, $day);
                    try { // UPDATE-07 W5: a streak medal may be earned by marking the plan
                        app(\App\Services\Kid\MedalService::class)->check($c);
                    } catch (\Throwable $x) {
                        report($x);
                    }

                    return ['ok', null, $c->id];
                }
                // deed: the worship log (same rules as the checklist component)
                $may = $asKid || ($u && ($u->can('recordDeeds', $c) || $u->isAdmin()));
                if (! $may || ! in_array($b['status'] ?? '', ['done', 'late', 'missed', 'clear'], true)) {
                    return ['rejected', 'not allowed', $c->id];
                }
                app(DeedService::class)->record($c, (int) $b['item'], $day, $b['status'], $asKid ? 'child' : ($u->can('recordDeeds', $c) ? 'parent' : 'admin'), $u);
                if ($asKid) {
                    app(\App\Services\Kid\Garden::class)->awardBadges($c); // same as the checklist did in kid mode
                }

                return ['ok', null, $c->id];
            });
        } catch (\Throwable $e) {
            report($e);

            return ['rejected', mb_substr($e->getMessage(), 0, 200), $c->id];
        }
    }

    public static function itemFromKey(string $k): ?array
    {
        return preg_match('/^(\d+):(\d+)-(\d+)$/', $k, $m) ? ['surah' => (int) $m[1], 'from' => (int) $m[2], 'to' => (int) $m[3]] : null;
    }
}

/** the group to act in for this learner: the active one if the learner is in it, else the learner's own (personal / first) group */
final class GroupContextFor
{
    public static function child($u, Child $c): ?int
    {
        $of = \App\Support\GroupContext::groupsOfChild($c->id);
        $cur = \App\Support\GroupContext::id();
        if ($u && (int) $c->self_user_id === (int) $u->id && ($pg = \App\Services\Individual\IndividualAccount::personalGroupId($u))) {
            return $pg;
        }

        return in_array($cur, $of, true) ? $cur : ($of[0] ?? $cur);
    }
}
