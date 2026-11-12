<?php

namespace App\Services\Reminders;

use App\Models\Child;
use App\Models\Goal;
use App\Models\Group;
use App\Models\User;
use App\Notifications\Reminder;
use App\Services\Plan\PlanService;
use App\Support\Ar;
use App\Support\GroupConfig;
use App\Support\GroupContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * UPDATE-03 W5 reminders: at the user's reminder time(s), outside quiet hours, at most N a day, ONE bundled reminder of
 * what is STILL undone (new memorising, review, tasmee, listening task, goal deadline, «طاعاتي», teacher messages).
 * Web push (browser + installed PWA) + the in-app bell. Every send logged (type, time, clicked) for the owner.
 */
class ReminderService
{
    public const TYPES = [
        'memorise' => 'الحفظ الجديد', 'review' => 'المراجعة', 'tasmee' => 'التسميع', 'listening' => 'ورد الاستماع',
        'goal' => 'ميعاد الهدف', 'deeds' => 'طاعاتي', 'messages' => 'رسائل المحفظ',
    ];

    public const TZ = 'Africa/Cairo';

    /** Effective settings: platform defaults ← group manager defaults ← the user's own choices. */
    public function prefs(User $u): array
    {
        $gid = GroupContext::groupsFor($u)[0] ?? null;
        $g = $gid ? Group::find($gid) : null;
        $base = ['on' => false, 'types' => array_fill_keys(array_keys(self::TYPES), true),
            'times' => [(string) ($g?->setting('reminder_time_default') ?? '17:00')],
            'quiet' => [(string) ($g?->setting('reminder_quiet_from') ?? '22:00'), (string) ($g?->setting('reminder_quiet_to') ?? '07:00')],
            'max' => (int) ($g?->setting('reminder_max_default') ?? 3), 'children' => []];
        $own = (array) ($u->pref('reminders') ?? []);

        return array_replace($base, $own, ['types' => array_replace($base['types'], (array) ($own['types'] ?? []))]);
    }

    public static function inQuiet(string $hm, array $quiet): bool
    {
        [$from, $to] = $quiet + ['22:00', '07:00'];

        return $from <= $to ? ($hm >= $from && $hm < $to) : ($hm >= $from || $hm < $to); // crosses midnight
    }

    public function isDue(User $u, Carbon $now, ?array $p = null): bool
    {
        $p ??= $this->prefs($u);
        $local = $now->copy()->setTimezone(self::TZ);
        $hm = $local->format('H:i');
        if (! $p['on'] || self::inQuiet($hm, $p['quiet'])) {
            return false;
        }
        $slot = collect($p['times'])->first(function ($t) use ($local) {
            $at = $local->copy()->setTimeFromTimeString((string) $t);

            return $local->gte($at) && $local->lt($at->copy()->addMinutes(5));
        });
        if (! $slot) {
            return false;
        }
        $startOfDay = $local->copy()->startOfDay()->setTimezone(config('app.timezone'));
        $today = DB::table('reminder_log')->where('user_id', $u->id)->where('sent_at', '>=', $startOfDay)->count();
        $recent = DB::table('reminder_log')->where('user_id', $u->id)->where('sent_at', '>=', $now->copy()->subMinutes(10))->exists();

        return $today < max(1, (int) $p['max']) && ! $recent;
    }

    /** Children this user is reminded about: his own record (individual) or his children (guardian), per-child opt-out. */
    private function children(User $u, array $p)
    {
        // the self record (individual learner or a member's «ملفي أنا») has a guardians row (relation self) → included here
        return Child::withoutGlobalScopes()->whereIn('id', DB::table('guardians')->where('user_id', $u->id)->select('child_id'))
            ->where('status', 'active')->whereNull('deleted_at')->get()
            ->filter(fn ($c) => ($p['children'][$c->id] ?? true) !== false)->values();
    }

    /** @return array{title:string, body:string, url:string, types:array}|null  null = nothing left to do today */
    public function bundle(User $u, Carbon $now, ?array $p = null): ?array
    {
        $p ??= $this->prefs($u);
        $on = fn ($t) => ! empty($p['types'][$t]);
        $parts = [];
        $types = [];
        $url = null;
        $day = $now->copy()->setTimezone(self::TZ)->startOfDay()->setTimezone(config('app.timezone'));
        foreach ($this->children($u, $p) as $c) {
            $gid = GroupContext::groupsOfChild($c->id)[0] ?? null;
            $items = GroupContext::run($gid, function () use ($c, $on, $day, &$types) {
                $out = [];
                $plan = app(PlanService::class)->today($c);
                $rec = DB::table('recitations')->where('child_id', $c->id)->where('recorded_at', '>=', $day)->pluck('kind');
                $st = \App\Services\Plan\PlanMarks::state($c, $plan); // UPDATE-05 W1: done = marked by the user (or a covering tasmee)
                if ($on('memorise') && $plan['new'] && ! ($st['new']['done'] ?? false)) {
                    $out[] = 'حفظ جديد ('.$plan['new']['name'].' '.Ar::digits($plan['new']['from']).'–'.Ar::digits($plan['new']['to']).')';
                    $types[] = 'memorise';
                }
                $rev = count($plan['near'] ?? []) + count($plan['far'] ?? []);
                if ($on('review') && $rev && ! ((($st['near_review']['done'] ?? false) || ! count($plan['near'] ?? [])) && (($st['far_review']['done'] ?? false) || ! count($plan['far'] ?? [])))) {
                    $out[] = 'مراجعة '.Ar::digits($rev);
                    $types[] = 'review';
                }
                if ($on('tasmee') && ! $out && $rec->isEmpty() && ($plan['new'] || $rev)) {
                    $out[] = 'تسميع النهارده';
                    $types[] = 'tasmee';
                }
                if ($on('listening') && DB::table('listening_tasks')->where('child_id', $c->id)->whereNull('completed_at')
                    ->where(fn ($q) => $q->whereNull('due_date')->orWhereDate('due_date', '>=', $day->toDateString()))
                    ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('listening_log')->whereColumn('listening_log.task_id', 'listening_tasks.id')->where('listening_log.day', $day->toDateString()))->exists()) {
                    $out[] = 'ورد الاستماع';
                    $types[] = 'listening';
                }
                $goal = Goal::where('child_id', $c->id)->where('status', 'active')->whereDate('due_date', '<=', $day->copy()->addDays(3))->first();
                if ($on('goal') && $goal) {
                    $out[] = 'الهدف «'.$goal->title.'» ميعاده قرّب';
                    $types[] = 'goal';
                }
                if ($on('deeds') && GroupConfig::deedItems()->where('active', true)->exists()
                    && ! DB::table('deed_logs')->where('child_id', $c->id)->where('day', $day->toDateString())->exists()) {
                    $out[] = 'طاعاتي';
                    $types[] = 'deeds';
                }

                return $out;
            });
            if ($items) {
                $parts[] = ((int) $c->self_user_id === (int) $u->id ? ($u->pref('individual') ? '' : 'أنا: ') : explode(' ', $c->name)[0].': ').implode(' + ', $items);
                $url ??= route('app.plan', $c); // tap → the exact screen: the plan lists every open item with «سمّع» / «اسمع»
            }
        }
        if ($on('messages')) {
            $unread = $u->unreadNotifications()->where('data', 'not like', '%"kind":"reminder"%')->count();
            if ($unread) {
                $parts[] = 'عندك '.Ar::digits($unread).' رسالة جديدة';
                $types[] = 'messages';
                $url ??= route('notifications');
            }
        }
        if (! $parts) {
            return null;
        }

        return ['title' => 'خُطا — تذكير', 'body' => mb_substr(implode(' · ', $parts), 0, 180), 'url' => $url ?? route('home'), 'types' => array_values(array_unique($types))];
    }

    public function send(User $u, array $b): int
    {
        $id = DB::table('reminder_log')->insertGetId(['user_id' => $u->id, 'types' => implode(',', $b['types']), 'url' => mb_substr($b['url'], 0, 255),
            'pushed' => $u->pushSubscriptions()->count(), 'sent_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $u->notify(new Reminder($b['title'], $b['body'], route('reminder.open', $id)));

        return $id;
    }

    /** Scheduler (every 5 min): everyone whose reminder is due now gets ONE bundle of what is still undone. */
    public function sendDue(?Carbon $now = null): int
    {
        $now ??= now();
        $n = 0;
        User::withoutGlobalScopes()->where('is_active', true)->where('prefs', 'like', '%"reminders"%')->chunkById(200, function ($users) use ($now, &$n) {
            foreach ($users as $u) {
                $p = $this->prefs($u);
                if (! $this->isDue($u, $now, $p)) {
                    continue;
                }
                if ($b = $this->bundle($u, $now, $p)) {
                    $this->send($u, $b);
                    $n++;
                }
            }
        });

        return $n;
    }
}
