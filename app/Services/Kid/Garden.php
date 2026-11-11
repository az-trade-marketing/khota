<?php

namespace App\Services\Kid;

use App\Models\Child;
use App\Services\Deeds\DeedService;
use App\Services\Eval\EvaluationService;
use App\Services\Memory\MapData;
use App\Services\Plan\Calendar;
use App\Services\Quran\QuranRepo;
use App\Support\GroupConfig;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Garden data (child view): trees per surah, streak, self-comparison, badges. Never peers. */
class Garden
{
    public function __construct(private MapData $map, private QuranRepo $quran) {}

    /** Consecutive working days (back from today; today not yet done does not break it) with a recitation or listening. */
    public function streak(Child $c, ?Carbon $today = null): int
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $days = DB::table('recitations')->where('child_id', $c->id)->where('recorded_at', '>=', $today->copy()->subDays(120))->selectRaw('DATE(recorded_at) d')->distinct()->pluck('d')
            ->merge(DB::table('listening_log')->where('child_id', $c->id)->where('day', '>=', $today->copy()->subDays(120)->toDateString())->where('repeats_completed', '>', 0)->pluck('day'))
            ->map(fn ($d) => substr((string) $d, 0, 10))->flip();
        $n = 0;
        $d = $today->copy();
        if (! isset($days[$d->toDateString()])) {
            $d->subDay();
        }
        for ($i = 0; $i < 120; $i++, $d->subDay()) {
            if (! Calendar::isWorking($c, $d)) {
                continue;
            }
            if (! isset($days[$d->toDateString()])) {
                break;
            }
            $n++;
        }

        return $n;
    }

    public function trees(Child $c): array
    {
        $out = [];
        foreach ($this->map->all($c) as $s => $segs) {
            $mem = array_filter($segs, fn ($g) => $g['status'] !== 'none');
            if (! $mem) {
                continue;
            }
            $avg = array_sum(array_map(fn ($g) => $g['s'] ?? 0, $segs)) / count($segs);
            $out[] = ['n' => $s, 'name' => $this->quran->name($s), 's' => $avg, 'done' => count($mem) === count($segs)];
        }
        usort($out, fn ($a, $b) => $b['n'] <=> $a['n']);

        return $out;
    }

    public function pagesBetween(Child $c, Carbon $from, Carbon $to): float
    {
        return app(EvaluationService::class)->pagesMemorised($c, $from, $to);
    }

    public function awardBadges(Child $c): array
    {
        $earned = DB::table('child_badges')->where('child_id', $c->id)->pluck('badge_id')->flip();
        $all = $this->map->all($c);
        // UPDATE-02: prior balance («رصيد سابق») never earns a memorising badge — only segments memorised in Khota count
        $earnedSeg = fn ($g) => $g['status'] === 'memorised' && empty($g['prior']);
        $complete = fn (array $surahs) => $surahs && collect($surahs)->every(fn ($s) => ! empty($all[$s]) && collect($all[$s])->every($earnedSeg));
        $done = collect($all)->filter(fn ($segs) => $segs && collect($segs)->every($earnedSeg))->count();
        $streak = null;
        $new = [];
        foreach (DB::table('badges')->where('active', true)->get() as $b) {
            if (isset($earned[$b->id])) {
                continue;
            }
            $ok = match ($b->rule) {
                'first_surah' => $done >= 1,
                'surah' => $complete([(int) $b->value]),
                'juz' => $complete($this->quran->surahsInJuz((int) $b->value)),
                'streak' => ($streak ??= $this->streak($c)) >= (int) $b->value,
                'recitations' => DB::table('recitations')->where('child_id', $c->id)->count() >= (int) $b->value,
                'deeds_week' => ($ds = app(DeedService::class))->summary($c, $ds->weekStart(now())->subWeek(), $ds->weekStart(now())->subDay()->endOfDay())['percent'] >= (int) $b->value
                    || $ds->summary($c, $ds->weekStart(now()), now())['percent'] >= (int) $b->value && now()->dayOfWeek === Carbon::FRIDAY,
                'prayer_streak' => ($pids = GroupConfig::deedItems()->where('kind', 'prayer')->where('active', true)->pluck('id'))->isNotEmpty() && $pids
                    ->every(fn ($id) => app(DeedService::class)->streak($c, $id) >= (int) $b->value),
                default => false,
            };
            if ($ok) {
                DB::table('child_badges')->insert(['child_id' => $c->id, 'badge_id' => $b->id, 'awarded_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
                $new[] = $b->name_ar;
            }
        }

        return $new;
    }
}
