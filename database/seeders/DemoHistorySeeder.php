<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Child;
use App\Models\ErrorType;
use App\Models\Goal;
use App\Models\Recitation;
use App\Models\User;
use App\Services\Memory\RecitationService;
use App\Services\Memory\SegmentationService;
use App\Services\Memory\Strength;
use App\Services\Plan\Calendar;
use App\Services\Plan\GoalService;
use App\Services\Plan\QuranOrder;
use App\Support\Ar;
use Illuminate\Support\Carbon;

/**
 * Staging only: ~3 months of history per demo child through the REAL services (CLAUDE.md §11).
 * Idempotent: a child that already has recitations older than 14 days is skipped.
 */
class DemoHistorySeeder extends GuardedSeeder
{
    protected static bool $demoGroup = true;

    private array $types = [];

    public function run(): void
    {
        if (config('app.instance') === 'live' || app()->environment('production')) {
            return;
        }
        $this->types = ErrorType::where('active', true)->where('cost', '>', 0)->get(['id', 'cost'])->all();
        $rec = app(RecitationService::class);
        $seg = app(SegmentationService::class);
        $adjuster = User::where('mobile', '01099900002')->first(); // الأستاذة فاطمة adjusts more (shows in the inflation report)

        foreach (Child::with('halaqa.teacher', 'guardians')->orderBy('id')->get() as $child) {
            if (Recitation::where('child_id', $child->id)->where('recorded_at', '<', now()->subDays(14))->exists()) {
                continue;
            }
            mt_srand($child->id * 7919);
            $by = $child->halaqa?->teacher ?? $child->guardians->firstWhere('pivot.family_teacher', true) ?? $child->guardians->first();
            if (! $by) {
                continue;
            }
            $age = $child->ageAt() ?? 9;
            $ability = [0.55, 0.7, 0.85, 0.95][$child->id % 4];         // variety
            $prior = (int) round(max(1, ($age - 4) * 3 * $ability));      // segments memorised before the window

            $all = $seg->forSurahs($child, range(1, 114));
            $flat = [];
            foreach (QuranOrder::surahs($child) as $s) {
                foreach ($all[$s] ?? [] as $g) {
                    $flat[] = $g;
                }
            }
            $cursor = 0;
            // ---- prior memorisation (100–200 days ago), spread out
            for ($i = 0; $i < $prior && $cursor < count($flat); $i++, $cursor++) {
                $at = now()->subDays(200 - (int) (100 * $i / max(1, $prior)))->setTime(16, 30);
                $this->recite($rec, $child, $by, $flat[$cursor], 'new', $at, 0.6);
            }
            // ---- the last 90 days, working days only
            $memorised = array_slice($flat, 0, $cursor);
            for ($d = 90; $d >= 1; $d--) {
                $day = now()->subDays($d)->setTime(16, 0);
                if (! Calendar::isWorking($child, $day)) {
                    continue;
                }
                $absent = mt_rand(1, 100) <= (int) round(14 - 10 * $ability);
                if ($child->halaqa_id) {
                    $status = $absent ? (mt_rand(0, 2) === 0 ? 'excused' : 'absent') : (mt_rand(1, 100) <= 6 ? 'late' : 'present');
                    Attendance::updateOrCreate(['halaqa_id' => $child->halaqa_id, 'child_id' => $child->id, 'date' => $day->toDateString()], ['status' => $status, 'marked_by' => $by->id]);
                }
                if ($absent) {
                    continue;
                }
                $t = $day->copy()->addMinutes(mt_rand(0, 50));
                // new
                $news = mt_rand(1, 100) <= (int) (100 * $ability * min(1.0, 0.45 + $age / 25)) ? 1 : 0;
                if ($news && $cursor < count($flat)) {
                    $this->recite($rec, $child, $by, $flat[$cursor], 'new', $t, 1 - $ability);
                    $memorised[] = $flat[$cursor];
                    $cursor++;
                }
                // near review: one of the last 7 days
                $near = array_values(array_filter($memorised, fn ($g) => $g->fresh()->memorised_at?->gte($day->copy()->subDays(7))));
                if ($near && mt_rand(0, 1)) {
                    $this->recite($rec, $child, $by, $near[array_rand($near)], 'near_review', $t->copy()->addMinutes(5), 0.8 - $ability / 2);
                }
                // far review: 1–2 weakest
                $cands = array_map(fn ($g) => $g->fresh(), array_slice($memorised, 0, max(0, count($memorised) - 3)));
                usort($cands, fn ($a, $b) => (Strength::of($a, $day) ?? 0) <=> (Strength::of($b, $day) ?? 0));
                foreach (array_slice($cands, 0, mt_rand(1, 2)) as $g) {
                    $weak = 1 - (Strength::of($g, $day) ?? 0.5);
                    $r = $this->recite($rec, $child, $by, $g, 'far_review', $t->copy()->addMinutes(10), $weak * 1.4);
                    // a few manual adjustments
                    $p = $adjuster && $by->id === $adjuster->id ? 18 : 4;
                    if ($r && mt_rand(1, 100) <= $p && $r->auto_score < 9.5) {
                        $delta = [0.5, 0.75, 1.0, 1.5][mt_rand(0, 3)];
                        try {
                            $rec->adjust($r, min(10, $r->auto_score + $delta), $by, ['تشجيع', 'تجويد ممتاز', 'أداء أحسن من الأخطاء المسجلة'][mt_rand(0, 2)]);
                        } catch (\Throwable) {
                        }
                    }
                }
            }
            // a goal for most children: finish the current juz in ~2–4 months
            if ($child->id % 5 !== 0 && ! Goal::where('child_id', $child->id)->exists() && isset($flat[$cursor])) {
                $juz = (int) \DB::table('ayat')->where('surah_no', $flat[$cursor]->surah_no)->where('ayah_no', $flat[$cursor]->ayah_from)->value('juz');
                $g = Goal::create(['child_id' => $child->id, 'title' => 'ختم الجزء '.Ar::digits($juz), 'target_type' => 'juz', 'target' => ['juz' => $juz],
                    'start_date' => now()->subDays(60)->toDateString(), 'due_date' => now()->addDays(30 + 30 * ($child->id % 3))->toDateString(), 'status' => 'active', 'created_by' => $by->id]);
                app(GoalService::class)->refresh($g);
            }
            $this->command?->info("history: {$child->name} → ".Recitation::where('child_id', $child->id)->count().' recitations');
        }
    }

    /** One recitation of a segment with a random number of errors (badness 0..1+). */
    private function recite(RecitationService $rec, Child $child, User $by, $g, string $kind, Carbon $at, float $badness): ?Recitation
    {
        $n = 0;
        $lambda = max(0.05, $badness) * 3;
        while (mt_rand() / mt_getrandmax() < $lambda / ($n + 1.5) && $n < 6) {
            $n++;
        }
        $errors = [];
        for ($i = 0; $i < $n; $i++) {
            $t = $this->types[mt_rand(0, count($this->types) - 1)];
            $ayah = mt_rand($g->ayah_from, $g->ayah_to);
            $errors[] = ['ayah' => $ayah, 'word' => $g->ayah_from === $g->ayah_to && $g->word_from > 1 ? $g->word_from : null, 'type_id' => $t->id];
        }
        try {
            return $rec->record($child, $by, ['kind' => $kind, 'surah' => $g->surah_no, 'ayah_from' => $g->ayah_from, 'word_from' => $g->word_from,
                'ayah_to' => $g->ayah_to, 'word_to' => $g->word_to, 'errors' => $errors, 'recorded_at' => $at->toDateTimeString(),
                'source' => $child->halaqa_id ? 'halaqa' : 'home']);
        } catch (\Throwable $e) {
            $this->command?->warn($e->getMessage());

            return null;
        }
    }
}
