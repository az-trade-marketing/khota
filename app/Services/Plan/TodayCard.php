<?php

namespace App\Services\Plan;

use App\Models\Child;
use App\Models\Goal;
use App\Services\Quran\QuranRepo;
use App\Support\Ar;
use Illuminate\Support\Facades\DB;

/**
 * UPDATE-09 W1 «النهارده»: everything the hero card needs for ONE learner, in plain words.
 *   state: plan (no plan yet → «نعمل خطة؟») · new (today's new part waiting) · review (a review-only day / new done, review waiting)
 *          · done (all done → «خلّص النهارده ✓ — بكرة: …») · off («إجازة»)
 */
class TodayCard
{
    public function __construct(private PlanService $plans, private ScheduleService $schedule, private QuranRepo $quran) {}

    public function for(Child $c, bool $tomorrow = true): array
    {
        $first = explode(' ', trim($c->name))[0];
        $hasGoal = Goal::where('child_id', $c->id)->where('status', 'active')->exists();
        $plan = $this->plans->today($c);
        $st = PlanMarks::state($c, $plan);
        $reviewItems = array_merge($plan['near'] ?? [], $plan['far'] ?? []);
        $newDone = ! ($plan['new'] ?? null) || ($st['new']['done'] ?? false) || ($st['new']['pending'] ?? false);
        // the first review item not covered yet today (one at a time; each «راجع» = one item)
        $marks = PlanMarks::active($c);
        $review = null;
        foreach (['near_review' => $plan['near'] ?? [], 'far_review' => $plan['far'] ?? []] as $kind => $items) {
            foreach ($items as $it) {
                if (! isset($marks[$kind.'|'.PlanMarks::key($it)])) {
                    $review = $it + ['kind' => $kind];
                    break 2;
                }
            }
        }
        $tomorrow = $tomorrow ? $this->schedule->day($c, today()->addDay()) : ['label_new' => null, 'label_review' => null, 'kind' => null];
        $state = ! $hasGoal && ! DB::table('segments')->where('child_id', $c->id)->where('status', 'memorised')->exists() ? 'plan'
            : (($plan['off'] ?? false) ? 'off' : (! $newDone ? 'new' : ($review ? 'review' : 'done')));
        $y = DB::table('recitations')->where('child_id', $c->id)->whereDate('recorded_at', today()->subDay())
            ->orderByRaw("kind = 'new' desc")->orderByDesc('recorded_at')->first(['surah_no', 'ayah_from', 'ayah_to', 'final_score']);

        return [
            'child' => $c, 'first' => $first, 'state' => $state, 'goal' => $hasGoal,
            'new' => $plan['new'] ?? null, 'new_done' => $newDone && ($plan['new'] ?? null), 'review' => $review, 'review_count' => count($reviewItems),
            'review_only' => (bool) ($plan['review_only'] ?? false),
            'yesterday' => $y ? $this->quran->name((int) $y->surah_no).' '.Ar::num((int) $y->ayah_from).($y->ayah_to > $y->ayah_from ? ' – '.Ar::num((int) $y->ayah_to) : '').' · '.ScheduleService::word((float) $y->final_score) : null,
            'tomorrow' => $tomorrow['label_new'] ? 'حفظ '.$tomorrow['label_new'] : ($tomorrow['label_review'] ? 'مراجعة '.$tomorrow['label_review'] : ($tomorrow['kind'] === 'off' ? 'إجازة' : null)),
            'pending' => (bool) ($st['new']['pending'] ?? false),
        ];
    }

    /** «من آية ١ لآية ٣» / «آية ٢٨٢ — جزء ٢» */
    public static function range(array $it): string
    {
        if (($it['wf'] ?? 1) > 1 && $it['from'] === $it['to']) {
            return 'آية '.Ar::num($it['from']).' — جزء منها';
        }

        return $it['from'] === $it['to'] ? 'آية '.Ar::num($it['from']) : 'من آية '.Ar::num($it['from']).' لآية '.Ar::num($it['to']);
    }
}
