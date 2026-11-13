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
            // UPDATE-06 W6: ONE builder per child at a time — parallel first views (e.g. the offline warm-up) used to deadlock on the
            // gap locks of lockForUpdate() on rows that did not exist yet → 500. Cache lock + plain existence check + retry.
            \Illuminate\Support\Facades\Cache::lock('segments-build:'.$child->id, 30)->block(20, fn () => DB::transaction(function () use ($child, $missing) {
                $now = now();
                $insert = [];
                foreach ($missing as $s) {
                    // lock guard: another request may have created them meanwhile
                    if (Segment::where('child_id', $child->id)->where('surah_no', $s)->exists()) {
                        continue;
                    }
                    // UPDATE-04 W6: a new learner's default split follows his age band — under 8 → 5 ayat (سهل), written as an
                    // explicit «auto» plan the first time the surah is segmented, so later changes compare against it
                    if ($child->birth_date && $child->birth_date->age < 8 && ! SegmentPlan::where('child_id', $child->id)->where('surah_no', $s)->exists()) {
                        SegmentPlan::create(['child_id' => $child->id, 'surah_no' => $s, 'mode' => 'size', 'segment_size' => min(5, $this->defaultSize()), 'set_by_role' => 'auto']);
                    }
                    foreach ($this->boundaries($child, $s) as $i => $b) {
                        $insert[] = $b + ['child_id' => $child->id, 'surah_no' => $s, 'idx' => $i + 1, 'status' => 'none', 'created_at' => $now, 'updated_at' => $now];
                    }
                }
                foreach (array_chunk($insert, 500) as $c) {
                    Segment::insert($c);
                }
            }, 3));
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
            return $o === 'teacher' && (! $c->halaqa_id || ! ChildPolicy::hasTeacher($c)) ? 'parent' : $o;
        }

        return $c->halaqa_id && ChildPolicy::hasTeacher($c) ? 'teacher' : 'parent'; // UPDATE-05 W2: no teacher → the guardian decides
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

        // UPDATE-05 W2: a guardian-teacher (switch on, or no teacher) also edits — both have rights, the audit shows who
        return $role === 'admin' || $role === self::owner($c) || ChildPolicy::guardianTeaches($u, $c);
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
        // UPDATE-04 W6: a segment whose boundaries did not change is KEPT as the same row (id, strength, review history untouched)
        $byKey = $old->keyBy(fn ($s) => implode(':', [$s->ayah_from, $s->word_from, $s->ayah_to, $s->word_to]));
        $kept = [];
        foreach ($new as $i => $b) {
            $key = implode(':', array_values($b));
            if (($same = $byKey->get($key)) && ! isset($kept[$same->id])) {
                $kept[$same->id] = true;
                if ((int) $same->idx !== $i + 1) {
                    $same->forceFill(['idx' => $i + 1])->saveQuietly();
                }

                continue;
            }
            $inherit = self::weakestOverlap($old, $b, $now);
            Segment::create($b + ['child_id' => $child->id, 'surah_no' => $surah, 'idx' => $i + 1] + $inherit);
        }
        Segment::whereIn('id', $old->pluck('id')->reject(fn ($id) => isset($kept[$id]))->values())->delete(); // soft delete
    }

    public const PRESETS = ['easy' => ['ayat', 5, 'سهل'], 'medium' => ['ayat', 10, 'متوسط'], 'intense' => ['page', 1, 'مكثّف']];

    /**
     * UPDATE-04 W6 «أعد التقسيم»: re-split ONLY the not-yet-memorised part of a surah for THIS learner.
     * $method: ayat (N ayat) | lines (≈ N Madani lines, by words) | half_page | page. Segments already memorised / being learnt
     * keep their exact boundaries, rows and strength; a new boundary never cuts them (the new split starts after them).
     * Split ayat (word level) stay as they are. Saved as this learner's manual plan (audited like any plan change).
     */
    public function resplitRemaining(Child $child, int $surah, string $method, int $n, User $by): array
    {
        $this->authorize($by, $child);
        $r = $this->remainingStarts($child, $surah, $method, $n);
        [$list, $keep] = [$r['starts'], $r['kept']];
        $this->setPlan($child, $surah, 'manual', null, $list, $by);
        activity('segmentation')->causedBy($by)->performedOn($child)->withProperties(['surah' => $surah, 'method' => $method, 'n' => $n,
            'kept_segments' => $keep])->log('re-split (not memorised part only)');

        return $list;
    }

    /** UPDATE-07 W4 «قسّم بإيدك»: the user's own cuts (segment starts) — only inside the not-memorised runs; kept parts never move. */
    public function cutRemaining(Child $child, int $surah, array $cuts, User $by): array
    {
        $this->authorize($by, $child);
        $r = $this->remainingStarts($child, $surah, 'cuts', 0, array_map('intval', $cuts));
        $this->setPlan($child, $surah, 'manual', null, $r['starts'], $by);
        activity('segmentation')->causedBy($by)->performedOn($child)->withProperties(['surah' => $surah, 'cuts' => $r['starts'], 'kept_segments' => $r['kept']])
            ->log('manual cuts (not memorised part only)');

        return $r['starts'];
    }

    /**
     * UPDATE-07 W4: the same computation WITHOUT saving (live preview). Returns the segment starts (kept boundaries +
     * the new split of the free runs), the free runs, and how many segments are kept. $method 'none' = kept boundaries only;
     * 'cuts' = $extra are the user's own cut starts (only inside free runs).
     */
    public function remainingStarts(Child $child, int $surah, string $method, int $n, array $extra = []): array
    {
        $count = $this->quran->ayatCount($surah);
        $segs = $this->segments($child, $surah);
        $splits = $this->splitsFor($child, $surah);
        $keep = $segs->filter(fn ($s) => $s->status !== 'none');
        $locked = []; // ayah → true when inside a kept whole-ayah segment
        $starts = [1 => true];
        foreach ($keep as $s) {
            if ($s->ayah_from === $s->ayah_to && isset($splits[$s->ayah_from])) {
                continue; // a part of a split ayah: the split itself is untouched
            }
            for ($a = $s->ayah_from; $a <= $s->ayah_to; $a++) {
                $locked[$a] = true;
            }
            $starts[$s->ayah_from] = true;
            if ($s->ayah_to < $count) {
                $starts[$s->ayah_to + 1] = true;
            }
        }
        // free runs = consecutive ayat that are neither locked nor split
        $runs = [];
        $cur = null;
        for ($a = 1; $a <= $count + 1; $a++) {
            $free = $a <= $count && ! isset($locked[$a]) && ! isset($splits[$a]);
            if ($free && $cur === null) {
                $cur = $a;
            } elseif (! $free && $cur !== null) {
                $runs[] = [$cur, $a - 1];
                $cur = null;
            }
            if ($a <= $count && isset($splits[$a])) {
                $starts[$a] = true;
                if ($a < $count) {
                    $starts[$a + 1] = true;
                }
            }
        }
        $wc = $this->quran->wordCounts($surah);
        $pages = DB::table('ayat')->where('surah_no', $surah)->pluck('page', 'ayah_no')->map(fn ($p) => (int) $p)->all();
        foreach ($runs as [$x, $y]) {
            if ($method === 'cuts') {
                $starts[$x] = true;
                foreach ($extra as $st) {
                    if ((int) $st > $x && (int) $st <= $y) {
                        $starts[(int) $st] = true;
                    }
                }
            } elseif ($method !== 'none') {
                foreach (self::runStarts($x, $y, $method, max(1, $n), $wc, $pages) as $st) {
                    $starts[$st] = true;
                }
            }
        }
        $list = array_keys($starts);
        sort($list);

        return ['starts' => array_values(array_filter($list, fn ($a) => $a >= 1 && $a <= $count)), 'runs' => $runs, 'kept' => $keep->count(),
            'locked' => array_keys($locked), 'count' => $count];
    }

    /** Segment starts inside one free run [x..y] by the chosen daily amount. Pure (unit-tested). */
    public static function runStarts(int $x, int $y, string $method, int $n, array $wc, array $pages): array
    {
        $out = [$x];
        if ($method === 'ayat') {
            $a = $x;
            foreach (SegmentBuilder::evenSplit($y - $x + 1, $n, 0) as $len) {
                $out[] = $a;
                $a += $len;
            }
        } elseif ($method === 'page' || $method === 'half_page') {
            $groups = [];
            for ($a = $x; $a <= $y; $a++) {
                $groups[$pages[$a] ?? 0][] = $a;
            }
            foreach ($groups as $ayat) {
                $out[] = $ayat[0];
                if ($method === 'half_page' && count($ayat) > 1) {
                    $total = array_sum(array_map(fn ($a) => (int) ($wc[$a] ?? 1), $ayat));
                    $acc = 0;
                    foreach ($ayat as $i => $a) {
                        $acc += (int) ($wc[$a] ?? 1);
                        if ($acc * 2 >= $total && isset($ayat[$i + 1])) {
                            $out[] = $ayat[$i + 1];
                            break;
                        }
                    }
                }
            }
        } elseif ($method === 'weighted') {
            // UPDATE-07 W4 «يحفظ كام آية في اليوم؟»: a day = up to N ayat, closed early when it gets as long as N AVERAGE ayat
            // (77 430 words / 6 236 ayat ≈ 12.4 words) — so a day can be one long ayah; never less than one ayah
            $budget = $n * 12.4;
            [$acc, $cnt] = [0, 0];
            for ($a = $x; $a <= $y; $a++) {
                $w = (int) ($wc[$a] ?? 1);
                if ($cnt > 0 && ($cnt >= $n || $acc + $w > $budget * 1.15)) {
                    $out[] = $a;
                    [$acc, $cnt] = [0, 0];
                }
                $acc += $w;
                $cnt++;
            }
        } else { // lines: ≈ 8.5 words per Madani line (77 430 words / 604 pages / 15 lines)
            $target = $n * 8.5;
            $acc = 0;
            for ($a = $x; $a <= $y; $a++) {
                if ($acc >= $target) {
                    $out[] = $a;
                    $acc = 0;
                }
                $acc += (int) ($wc[$a] ?? 1);
            }
        }
        $out = array_values(array_unique($out));
        sort($out);

        return $out;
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
