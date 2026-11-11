<?php

namespace App\Services\Memory;

use App\Models\Child;
use App\Models\PriorBalanceEntry;
use App\Models\Segment;
use App\Models\SegmentPlan;
use App\Models\User;
use App\Services\Quran\QuranRepo;
use App\Services\Settings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * UPDATE-02 W1 «حافظ إيه قبل كده؟» — the child's prior balance («رصيد سابق»).
 * Picked ranges become memorised segments with an initial memory state per level, flagged `prior_balance`.
 * They write NO segment_reviews ⇒ never counted as achievement / pace (those read first_memorised reviews) and never
 * trigger memorising badges; they DO count for retention (strength) and goal «remaining» (segment status).
 * Real history always wins: a segment memorised by a real recitation, or a prior segment that already got a real
 * review (e.g. «اختبار تحديد مستوى»), is never overwritten or reset.
 */
class PriorBalanceService
{
    /** level => [label, quality 0..1, stability days] */
    public const LEVELS = [
        'strong' => ['متين', 0.9, 30.0],
        'review' => ['محتاج مراجعة', 0.75, 7.0],
        'weak' => ['ضعيف', 0.6, 3.0],
    ];

    /** Quick picks (surah lists). */
    public const QUICK = ['amma' => ['جزء عمّ كله', 30], 'tabarak' => ['تبارك', 29], 'qadsami' => ['قد سمع', 28]];

    public function __construct(private SegmentationService $seg, private QuranRepo $quran, private Settings $settings) {}

    /** Surah ranges of one juz: [surah => [from, to]] (from the imported ayat table). */
    public function juzRanges(int $juz): array
    {
        static $cache = [];

        return $cache[$juz] ??= DB::table('ayat')->where('juz', $juz)->groupBy('surah_no')->orderBy('surah_no')
            ->selectRaw('surah_no, MIN(ayah_no) f, MAX(ayah_no) t')->get()
            ->mapWithKeys(fn ($r) => [(int) $r->surah_no => [(int) $r->f, (int) $r->t]])->all();
    }

    /** Current entries as UI picks: [surah => ['from' => , 'to' => , 'level' => ]]. */
    public function picks(Child $c): array
    {
        return PriorBalanceEntry::where('child_id', $c->id)->orderBy('surah_no')->get()
            ->mapWithKeys(fn ($e) => [$e->surah_no => ['from' => $e->ayah_from, 'to' => $e->ayah_to, 'level' => $e->level]])->all();
    }

    public static function canEdit(User $u, Child $c): bool
    {
        return $u->can('teach', $c);
    }

    /**
     * Replace the child's prior balance with $picks ([surah => ['from','to','level']]).
     *
     * @return array{segments:int, surahs:int}
     */
    public function save(Child $c, User $by, array $picks): array
    {
        if (! self::canEdit($by, $c)) {
            throw new AuthorizationException('غير مسموح');
        }
        $clean = [];
        foreach ($picks as $s => $p) {
            $s = (int) $s;
            if ($s < 1 || $s > 114 || ! isset(self::LEVELS[$p['level'] ?? ''])) {
                throw new InvalidArgumentException('invalid prior balance pick');
            }
            $n = $this->quran->ayatCount($s);
            $from = max(1, min($n, (int) ($p['from'] ?? 1)));
            $to = max($from, min($n, (int) ($p['to'] ?? $n)));
            $clean[$s] = ['from' => $from, 'to' => $to, 'level' => $p['level']];
        }
        $role = SegmentationService::roleFor($by, $c);
        $old = $this->picks($c);

        return DB::transaction(function () use ($c, $by, $clean, $role, $old) {
            $count = 0;
            $at = now();
            foreach ($clean as $s => $p) {
                $n = $this->quran->ayatCount($s);
                if ($p['from'] > 1) {
                    $this->ensureBoundary($c, $s, $p['from'], $by, $role);
                }
                if ($p['to'] < $n) {
                    $this->ensureBoundary($c, $s, $p['to'] + 1, $by, $role);
                }
                [, $q, $stab] = self::LEVELS[$p['level']];
                foreach ($this->seg->segments($c, $s) as $g) {
                    $inside = $g->ayah_from >= $p['from'] && $g->ayah_to <= $p['to'];
                    if ($inside && $this->writable($g)) {
                        $g->forceFill(['status' => 'memorised', 'prior_balance' => true, 'memorised_at' => $at, 'stability_days' => $stab,
                            'last_quality' => $q, 'last_reviewed_at' => $at])->save();
                        $count++;
                    } elseif (! $inside && $g->prior_balance && ! $this->hasReviews($g)) {
                        $this->reset($g);
                    }
                }
                PriorBalanceEntry::updateOrCreate(['child_id' => $c->id, 'surah_no' => $s],
                    ['ayah_from' => $p['from'], 'ayah_to' => $p['to'], 'level' => $p['level'], 'set_by_user_id' => $by->id, 'set_by_role' => $role]);
            }
            // surahs removed from the prior balance
            foreach (array_diff(array_keys($old), array_keys($clean)) as $s) {
                Segment::where('child_id', $c->id)->where('surah_no', $s)->where('prior_balance', true)->get()
                    ->each(fn ($g) => $this->hasReviews($g) ? null : $this->reset($g));
                PriorBalanceEntry::where('child_id', $c->id)->where('surah_no', $s)->delete();
            }
            activity('prior_balance')->causedBy($by)->performedOn($c)->withProperties(['role' => $role, 'old' => $old, 'new' => $clean, 'segments' => $count])
                ->log('prior balance saved');

            return ['segments' => $count, 'surahs' => count($clean)];
        });
    }

    /** May the prior balance (re)write this segment? Not when real memorisation history exists. */
    private function writable(Segment $g): bool
    {
        if ($g->prior_balance) {
            return ! $this->hasReviews($g);
        }

        return $g->status !== 'memorised' && ! $this->hasReviews($g);
    }

    private function hasReviews(Segment $g): bool
    {
        return DB::table('segment_reviews')->where('segment_id', $g->id)->exists();
    }

    private function reset(Segment $g): void
    {
        $g->forceFill(['status' => 'none', 'prior_balance' => false, 'memorised_at' => null, 'stability_days' => null,
            'last_quality' => null, 'last_reviewed_at' => null])->save();
    }

    /**
     * Make sure a segment starts at ayah $a (whole ayah) so a partial range («لحد آية …») maps onto whole segments.
     * Size mode → manual starts = even split of the run before $a + even split of the run from $a (same size rule);
     * manual mode → add $a. Audited; resegment keeps every existing state (inherit-weakest).
     */
    public function ensureBoundary(Child $c, int $s, int $a, User $by, string $role): void
    {
        foreach ($this->seg->boundaries($c, $s) as $b) {
            if ($b['ayah_from'] === $a && $b['word_from'] === 1) {
                return;
            }
        }
        $plan = $this->seg->planFor($c, $s);
        $n = $this->quran->ayatCount($s);
        if ($plan['mode'] === 'manual') {
            $starts = array_values(array_unique(array_merge(array_map('intval', $plan['starts']), [$a])));
            sort($starts);
        } else {
            $extra = (int) $this->settings->get('short_surah_extra', 4);
            $starts = [];
            foreach ([[1, $a - 1], [$a, $n]] as [$f, $t]) {
                $pos = $f;
                foreach (SegmentBuilder::evenSplit($t - $f + 1, $plan['size'], $extra) as $len) {
                    $starts[] = $pos;
                    $pos += $len;
                }
            }
        }
        SegmentBuilder::validateManual($starts, $n);
        SegmentPlan::updateOrCreate(['child_id' => $c->id, 'surah_no' => $s], [
            'mode' => 'manual', 'segment_size' => null, 'manual_starts' => $starts, 'set_by_user_id' => $by->id, 'set_by_role' => $role,
        ]);
        activity('segmentation')->causedBy($by)->performedOn($c)->withProperties([
            'surah' => $s, 'role' => $role, 'reason' => 'prior balance boundary at ayah '.$a,
            'old' => ['mode' => $plan['mode'], 'size' => $plan['size'], 'starts' => $plan['starts']], 'new' => ['mode' => 'manual', 'starts' => $starts],
        ])->log('segment plan changed');
        $this->seg->resegment($c, $s);
    }
}
