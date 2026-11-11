<?php

namespace App\Services\Deeds;

use App\Models\Child;
use App\Models\User;
use App\Support\GroupConfig;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * «طاعاتي» (UPDATE-01 W7). Child ticks → parent confirms. Confirmed = full points, unconfirmed = half until confirmed.
 * Prayer: on time = full, late = half, missed = 0. A missed day never removes earned points. Week = Sat → Fri, closes Friday night.
 */
class DeedService
{
    public function weekStart(Carbon $d): Carbon
    {
        $d = $d->copy()->startOfDay();
        while ($d->dayOfWeek !== Carbon::SATURDAY) {
            $d->subDay();
        }

        return $d;
    }

    public function isOpen(Carbon $day): bool
    {
        return $day->copy()->startOfDay()->gte($this->weekStart(now())) && $day->lte(now()->endOfDay());
    }

    public function items(Child $c, Carbon $day): Collection
    {
        $age = $c->ageAt($day);
        $off = DB::table('child_deed_prefs')->where('child_id', $c->id)->where('enabled', false)->pluck('item_id')->flip();

        return GroupConfig::deedItems()->where('active', true)->orderBy('sort')->get()->filter(function ($i) use ($age, $day, $off) {
            $days = $i->days ? json_decode($i->days, true) : null;

            return ! isset($off[$i->id]) && ($i->min_age === null || ($age !== null && $age >= $i->min_age)) && (! $days || in_array($day->dayOfWeek, $days, true));
        })->values();
    }

    /** Credit 0..1 of one log entry. */
    public static function credit(object $log): float
    {
        $c = match ($log->status) {
            'done' => 1.0, 'late' => 0.5, default => 0.0
        };

        return $log->confirmed_at ? $c : $c / 2;
    }

    public function record(Child $c, int $itemId, Carbon $day, string $status, string $role, ?User $by): void
    {
        if (! in_array($status, ['done', 'late', 'missed', 'clear'], true) || ! $this->isOpen($day)) {
            throw new \InvalidArgumentException('closed');
        }
        $key = ['child_id' => $c->id, 'item_id' => $itemId, 'day' => $day->toDateString()];
        if ($status === 'clear') {
            DB::table('deed_logs')->where($key)->whereNull('confirmed_at')->delete();

            return;
        }
        $confirmed = in_array($role, ['parent', 'admin'], true);
        DB::table('deed_logs')->updateOrInsert($key, ['status' => $status, 'recorded_by_role' => $role, 'recorded_by' => $by?->id,
            'confirmed_at' => $confirmed ? now() : null, 'confirmed_by' => $confirmed ? $by?->id : null, 'updated_at' => now(), 'created_at' => now()]);
    }

    public function confirm(Child $c, User $by, ?Carbon $day = null): int
    {
        $q = DB::table('deed_logs')->where('child_id', $c->id)->whereNull('confirmed_at')->where('day', '>=', $this->weekStart(now())->toDateString());
        if ($day) {
            $q->where('day', $day->toDateString());
        }

        return $q->update(['confirmed_at' => now(), 'confirmed_by' => $by->id, 'updated_at' => now()]);
    }

    /** Quran wird is linked to the daily plan: done automatically when the child recited or listened that day. */
    public function autoQuran(Child $c, Carbon $day): void
    {
        $item = GroupConfig::deedItems()->where('active', true)->where('linked_plan', true)->first();
        if (! $item) {
            return;
        }
        $did = DB::table('recitations')->where('child_id', $c->id)->whereDate('recorded_at', $day)->exists()
            || DB::table('listening_log')->where('child_id', $c->id)->where('day', $day->toDateString())->where('repeats_completed', '>', 0)->exists();
        if ($did) {
            DB::table('deed_logs')->updateOrInsert(['child_id' => $c->id, 'item_id' => $item->id, 'day' => $day->toDateString()],
                ['status' => 'done', 'recorded_by_role' => 'auto', 'confirmed_at' => now(), 'updated_at' => now(), 'created_at' => now()]);
        }
    }

    /** Applicable item-days vs credit in [from, to] → percent, points, per-item streaks. */
    public function summary(Child $c, Carbon $from, Carbon $to): array
    {
        $to = $to->copy()->min(now()->endOfDay());
        $logs = DB::table('deed_logs')->where('child_id', $c->id)->whereBetween('day', [$from->toDateString(), $to->toDateString()])->get()
            ->groupBy(fn ($l) => $l->item_id.'|'.$l->day);
        $points = GroupConfig::deedItems()->pluck('points', 'id');
        $applicable = 0;
        $credit = 0.0;
        $pts = 0.0;
        for ($d = $from->copy()->startOfDay(); $d->lte($to); $d->addDay()) {
            foreach ($this->items($c, $d) as $i) {
                $applicable++;
                $l = ($logs[$i->id.'|'.$d->toDateString()] ?? collect())->first();
                if ($l) {
                    $cr = self::credit($l);
                    $credit += $cr;
                    $pts += $cr * (int) ($points[$i->id] ?? 0);
                }
            }
        }

        return ['applicable' => $applicable, 'credit' => $credit, 'percent' => $applicable ? (int) round($credit / $applicable * 100) : 0, 'points' => (int) round($pts)];
    }

    /** Consecutive days (back from today/yesterday) the item was done (on time for prayers). */
    public function streak(Child $c, int $itemId): int
    {
        $days = DB::table('deed_logs')->where('child_id', $c->id)->where('item_id', $itemId)->where('status', 'done')->where('day', '>=', now()->subDays(120)->toDateString())
            ->pluck('day')->map(fn ($d) => substr((string) $d, 0, 10))->flip();
        $n = 0;
        $d = now()->startOfDay();
        if (! isset($days[$d->toDateString()])) {
            $d->subDay();
        }
        while (isset($days[$d->toDateString()])) {
            $n++;
            $d->subDay();
        }

        return $n;
    }

    /** Self-comparison line (never peers, never shaming). */
    public function encouragement(Child $c): string
    {
        $ws = $this->weekStart(now());
        $this_ = $this->summary($c, $ws, now());
        $last = $this->summary($c, $ws->copy()->subWeek(), $ws->copy()->subDay()->endOfDay());
        if ($this_['percent'] > $last['percent'] && $last['applicable']) {
            return 'أحسن من الأسبوع اللي فات! كمّل كده.';
        }

        return $this_['credit'] > 0 ? 'برافو عليك — كل طاعة بتسقي بستانك.' : 'يلا نبدأ طاعات النهارده — كل علامة بتسقي شجرة.';
    }
}
