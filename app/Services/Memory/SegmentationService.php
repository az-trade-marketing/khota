<?php

namespace App\Services\Memory;

use App\Models\AyahSplit;
use App\Models\Child;
use App\Models\Segment;
use App\Models\SegmentPlan;
use App\Models\User;
use App\Policies\ChildPolicy;
use App\Services\Quran\QuranRepo;
use App\Services\Settings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Per-child segmentation state (CLAUDE.md §5.1). Segments are materialised lazily per surah.
 * Re-segmenting: new segments inherit the WEAKEST strength among the old segments they overlap (never inflate);
 * old rows are soft-deleted (history kept).
 */
class SegmentationService
{
    public function __construct(private QuranRepo $quran, private Settings $settings) {}

    public function defaultSize(): int
    {
        return (int) $this->settings->get('default_segment_size', 10);
    }

    public function planFor(Child $child, int $surah): array
    {
        $p = SegmentPlan::where('child_id', $child->id)->where('surah_no', $surah)->first();

        return [
            'mode' => $p->mode ?? 'size',
            'size' => (int) ($p?->segment_size ?: $this->defaultSize()),
            'starts' => $p?->manual_starts ?? [],
            'row' => $p,
        ];
    }

    /** @return array<int,int[]> ayah => cuts */
    public function splitsFor(Child $child, int $surah): array
    {
        return AyahSplit::where('child_id', $child->id)->where('surah_no', $surah)->get()
            ->mapWithKeys(fn ($s) => [$s->ayah_no => array_map('intval', $s->split_after_words)])->all();
    }

    public function boundaries(Child $child, int $surah): array
    {
        $plan = $this->planFor($child, $surah);

        return SegmentBuilder::build(
            $this->quran->ayatCount($surah), $this->quran->wordCounts($surah), $plan['mode'], $plan['size'],
            (int) $this->settings->get('short_surah_extra', 4), $plan['starts'], $this->splitsFor($child, $surah)
        );
    }

    /** Active segments for one surah (materialised on first use). */
    public function segments(Child $child, int $surah): Collection
    {
        return $this->forSurahs($child, [$surah])->get($surah, collect());
    }

    /** @return Collection<int, Collection<Segment>> surah => segments (ordered) */
    public function forSurahs(Child $child, array $surahs): Collection
    {
        $rows = Segment::where('child_id', $child->id)->whereIn('surah_no', $surahs)->orderBy('surah_no')->orderBy('idx')->get()->groupBy('surah_no');
        $missing = array_values(array_diff($surahs, $rows->keys()->all()));
        if ($missing) {
            DB::transaction(function () use ($child, $missing) {
                $now = now();
                $insert = [];
                foreach ($missing as $s) {
                    // lock guard: another request may have created them meanwhile
                    if (Segment::where('child_id', $child->id)->where('surah_no', $s)->lockForUpdate()->exists()) {
                        continue;
                    }
                    foreach ($this->boundaries($child, $s) as $i => $b) {
                        $insert[] = $b + ['child_id' => $child->id, 'surah_no' => $s, 'idx' => $i + 1, 'status' => 'none', 'created_at' => $now, 'updated_at' => $now];
                    }
                }
                foreach (array_chunk($insert, 500) as $c) {
                    Segment::insert($c);
                }
            });
            $rows = Segment::where('child_id', $child->id)->whereIn('surah_no', $surahs)->orderBy('surah_no')->orderBy('idx')->get()->groupBy('surah_no');
        }

        return $rows;
    }

    public static function roleFor(User $u, Child $c): string
    {
        if ($u->isAdmin()) {
            return 'admin';
        }
        if (ChildPolicy::isHalaqaTeacher($u, $c)) {
            return 'teacher';
        }
        if ($u->hasRole('supervisor')) {
            return 'supervisor';
        }

        return 'parent';
    }

    /** «مين بيحدد» (prototype): teacher|parent. Default: teacher when the child has a halaqa, else parent. */
    public static function owner(Child $c): string
    {
        $o = ($c->prefs ?? [])['seg_owner'] ?? null;
        if ($o === 'parent' || $o === 'teacher') {
            return $o === 'teacher' && ! $c->halaqa_id ? 'parent' : $o;
        }

        return $c->halaqa_id ? 'teacher' : 'parent';
    }

    public function setOwner(Child $c, string $owner, User $by): void
    {
        if (! $by->can('teach', $c) || ! in_array($owner, ['teacher', 'parent'], true)) {
            throw new AuthorizationException('غير مسموح');
        }
        $prefs = $c->prefs ?? [];
        $old = self::owner($c);
        $prefs['seg_owner'] = $owner;
        $c->forceFill(['prefs' => $prefs])->save();
        activity('segmentation')->causedBy($by)->performedOn($c)->withProperties(['old' => $old, 'new' => $owner, 'role' => self::roleFor($by, $c)])->log('segmentation owner changed');
    }

    /** May this user edit plans/splits now? (teach permission + «مين بيحدد»; admin always). */
    public static function canEdit(User $u, Child $c): bool
    {
        if (! $u->can('teach', $c)) {
            return false;
        }
        $role = self::roleFor($u, $c);

        return $role === 'admin' || $role === self::owner($c);
    }

    private function authorize(User $u, Child $c): string
    {
        if (! self::canEdit($u, $c)) {
            throw new AuthorizationException('غير مسموح');
        }

        return self::roleFor($u, $c);
    }

    public function setPlan(Child $child, int $surah, string $mode, ?int $size, array $starts, User $by): void
    {
        $role = $this->authorize($by, $child);
        $n = $this->quran->ayatCount($surah);
        if ($mode === 'manual') {
            $starts = array_values(array_map('intval', $starts));
            SegmentBuilder::validateManual($starts, $n);
        } elseif ($mode !== 'size' || ! $size || $size < 1 || $size > 60) {
            throw new InvalidArgumentException('invalid plan');
        }
        $old = $this->planFor($child, $surah);
        DB::transaction(function () use ($child, $surah, $mode, $size, $starts, $by, $role, $old) {
            SegmentPlan::updateOrCreate(['child_id' => $child->id, 'surah_no' => $surah], [
                'mode' => $mode, 'segment_size' => $mode === 'size' ? $size : null, 'manual_starts' => $mode === 'manual' ? $starts : null,
                'set_by_user_id' => $by->id, 'set_by_role' => $role,
            ]);
            activity('segmentation')->causedBy($by)->performedOn($child)->withProperties([
                'surah' => $surah, 'role' => $role,
                'old' => ['mode' => $old['mode'], 'size' => $old['size'], 'starts' => $old['starts']],
                'new' => ['mode' => $mode, 'size' => $size, 'starts' => $starts],
            ])->log('segment plan changed');
            $this->resegment($child, $surah);
        });
    }

    public function setSplit(Child $child, int $surah, int $ayah, array $cuts, User $by): void
    {
        $role = $this->authorize($by, $child);
        $words = $this->quran->wordCount($surah, $ayah);
        $cuts = array_values(array_unique(array_map('intval', $cuts)));
        sort($cuts);
        if ($cuts) {
            SegmentBuilder::parts($words, $cuts, (int) $this->settings->get('min_part_words', 3)); // throws if invalid
        }
        $old = AyahSplit::where(['child_id' => $child->id, 'surah_no' => $surah, 'ayah_no' => $ayah])->first();
        DB::transaction(function () use ($child, $surah, $ayah, $cuts, $by, $role, $old) {
            if ($cuts) {
                AyahSplit::updateOrCreate(['child_id' => $child->id, 'surah_no' => $surah, 'ayah_no' => $ayah], [
                    'split_after_words' => $cuts, 'set_by_user_id' => $by->id, 'set_by_role' => $role,
                ]);
            } else {
                $old?->delete();
            }
            activity('segmentation')->causedBy($by)->performedOn($child)->withProperties([
                'surah' => $surah, 'ayah' => $ayah, 'role' => $role, 'old' => $old?->split_after_words ?? [], 'new' => $cuts,
            ])->log('ayah split changed');
            $this->resegment($child, $surah);
        });
    }

    /** Rebuild the surah's segments from the current plan + splits (inherit-weakest). */
    public function resegment(Child $child, int $surah): void
    {
        $old = Segment::where('child_id', $child->id)->where('surah_no', $surah)->orderBy('idx')->lockForUpdate()->get();
        $new = $this->boundaries($child, $surah);
        $same = $old->count() === count($new) && $old->every(fn ($s, $i) => [$s->ayah_from, $s->word_from, $s->ayah_to, $s->word_to] === array_values($new[$i]));
        if ($old->isEmpty() || $same) {
            if ($old->isEmpty()) {
                $this->forSurahs($child, [$surah]);
            }

            return;
        }
        $now = now();
        foreach ($new as $i => $b) {
            $inherit = self::weakestOverlap($old, $b, $now);
            Segment::create($b + ['child_id' => $child->id, 'surah_no' => $surah, 'idx' => $i + 1] + $inherit);
        }
        Segment::whereIn('id', $old->pluck('id'))->delete(); // soft delete
    }

    /** State to inherit for boundary $b from overlapping old segments (weakest wins; any unmemorised → none). */
    public static function weakestOverlap(Collection $old, array $b, $now): array
    {
        $from = [$b['ayah_from'], $b['word_from']];
        $to = [$b['ayah_to'], $b['word_to']];
        $ov = $old->filter(fn ($s) => ! ([$s->ayah_to, $s->word_to] < $from || $to < [$s->ayah_from, $s->word_from]));
        $none = ['status' => 'none', 'memorised_at' => null, 'stability_days' => null, 'last_quality' => null, 'last_reviewed_at' => null, 'prior_balance' => false];
        if ($ov->isEmpty()) {
            return $none;
        }
        $weakest = null;
        $ws = INF;
        foreach ($ov as $s) {
            $st = Strength::of($s, $now);
            if ($st === null) {
                return $none;
            }
            if ($st < $ws) {
                $ws = $st;
                $weakest = $s;
            }
        }

        return [
            'status' => $weakest->status, 'memorised_at' => $weakest->memorised_at, 'stability_days' => $weakest->stability_days,
            'last_quality' => $weakest->last_quality, 'last_reviewed_at' => $weakest->last_reviewed_at,
            'prior_balance' => (bool) $ov->contains(fn ($s) => $s->prior_balance), // UPDATE-02: «رصيد سابق» origin survives resegmenting
        ];
    }
}
