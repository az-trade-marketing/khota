<?php

namespace App\Services\Memory;

use App\Events\RecitationChanged;
use App\Models\Child;
use App\Models\ErrorType;
use App\Models\GradeScale;
use App\Models\Recitation;
use App\Models\Segment;
use App\Models\SegmentReview;
use App\Models\User;
use App\Policies\ChildPolicy;
use App\Services\Quran\QuranRepo;
use App\Services\Settings;
use App\Support\Ar;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * تسميع (CLAUDE.md §5.2 + §5.6): scoring per segment, applying reviews, manual adjustment with replay.
 */
class RecitationService
{
    public function __construct(private SegmentationService $seg, private Settings $settings) {}

    // ------------------------------------------------------------------ pure scoring

    /**
     * @param  array  $segments  list of ['id','ayah_from','word_from','ayah_to','word_to']
     * @param  array  $errors  list of ['ayah','word'|null,'cost']
     * @return array{auto: float, segments: array<int,float>, owner: array<int,int>} owner = error index → segment id
     */
    public static function score(array $segments, array $errors): array
    {
        $segScores = [];
        foreach ($segments as $s) {
            $segScores[$s['id']] = 10.0;
        }
        $total = 0.0;
        $owner = [];
        foreach ($errors as $i => $e) {
            $total += (float) $e['cost'];
            $sid = self::segmentFor($segments, (int) $e['ayah'], $e['word'] ?? null);
            if ($sid !== null) {
                $segScores[$sid] -= (float) $e['cost'];
                $owner[$i] = $sid;
            }
        }
        foreach ($segScores as $k => $v) {
            $segScores[$k] = max(0.0, $v);
        }

        return ['auto' => max(0.0, 10.0 - $total), 'segments' => $segScores, 'owner' => $owner];
    }

    public static function segmentFor(array $segments, int $ayah, ?int $word): ?int
    {
        foreach ($segments as $s) {
            if ($ayah < $s['ayah_from'] || $ayah > $s['ayah_to']) {
                continue;
            }
            // whole-ayah error (word null) on an unsplit ayah, or the part that contains the word
            $w = $word ?? ($ayah === $s['ayah_from'] ? $s['word_from'] : 1);
            if ([$ayah, $w] >= [$s['ayah_from'], $s['word_from']] && [$ayah, $w] <= [$s['ayah_to'], $s['word_to']]) {
                return $s['id'];
            }
        }

        return null;
    }

    public static function shift(array $segScores, float $delta): array
    {
        return array_map(fn ($v) => max(0.0, min(10.0, $v + $delta)), $segScores);
    }

    public static function roundStep(float $v): float
    {
        return round($v * 4) / 4;
    }

    // ------------------------------------------------------------------ permissions / limits

    public function roleFor(User $u, Child $c): string
    {
        return SegmentationService::roleFor($u, $c);
    }

    /** Can $u change the score of $r? (CLAUDE.md §5.6 "Who") */
    public function canAdjust(User $u, Recitation $r): bool
    {
        $c = $r->child;
        if ($u->isAdmin() || $u->hasRole('supervisor')) {
            return true;
        }
        if (ChildPolicy::isHalaqaTeacher($u, $c)) {
            return true;
        }
        if ((int) $r->recorded_by === (int) $u->id) {
            return $u->can('teach', $c) || $r->source === 'home';
        }
        // UPDATE-05 W2: a guardian-teacher adjusts like a teacher (and the automatic «آلي» ones always) — but never a score
        // recorded by the child's halaqa teacher while a teacher exists (Nasser's rule stays)
        if (ChildPolicy::guardianTeaches($u, $c)) {
            return $r->source === 'auto' || ! ChildPolicy::hasTeacher($c) || ! \Illuminate\Support\Facades\DB::table('halaqat')->where('id', $c->halaqa_id)->where('teacher_id', $r->recorded_by)->exists();
        }

        return false;   // e.g. a parent can NOT change a score recorded by the halaqa teacher
    }

    /** Max allowed |final − auto| for $u (null = unlimited, 0 = disabled). */
    public function limitFor(User $u): ?float
    {
        if ($u->isAdmin() || $u->can('scores.adjust_unlimited')) {
            return null;
        }
        $l = $this->settings->get('max_manual_adjust', 2.0);

        return $l === null ? null : (float) $l;
    }

    public function checkLimit(User $u, float $auto, float $final): void
    {
        if ($final < 0 || $final > 10 || abs(self::roundStep($final) - $final) > 1e-9) {
            throw ValidationException::withMessages(['final_score' => 'الدرجة لازم تكون من ٠ لـ ١٠ بخطوات ربع درجة.']);
        }
        $limit = $this->limitFor($u);
        $delta = abs($final - $auto);
        if ($delta < 1e-9 || $limit === null) {
            return;
        }
        if ($limit <= 0) {
            throw ValidationException::withMessages(['final_score' => 'تعديل الدرجة مقفول من إدارة الدار.']);
        }
        if ($delta > $limit + 1e-9) {
            throw ValidationException::withMessages(['final_score' => 'أقصى تعديل مسموح '.Ar::num($limit).' درجة.']);
        }
    }

    public function evaluationLocked(Child $c, Carbon $at): bool
    {
        if (! Schema::hasTable('evaluations')) {
            return false;
        }

        return DB::table('evaluations')->where('child_id', $c->id)->where('period', $at->format('Y-m'))->whereNotNull('locked_at')->exists();
    }

    // ------------------------------------------------------------------ record

    /**
     * $data: kind, surah, ayah_from, word_from?, ayah_to, word_to?, errors[{ayah,word?,type_id,note?}], final_score?, adjust_reason?,
     *        adjust_note?, notes?, source?, recorded_at?, offline_uuid?, duration_sec?
     */
    public function record(Child $child, User $by, array $data): Recitation
    {
        if (! empty($data['offline_uuid']) && ($existing = Recitation::where('offline_uuid', $data['offline_uuid'])->first())) {
            return $existing; // idempotent PWA sync
        }
        $source = $data['source'] ?? 'halaqa';
        // UPDATE-04 W7: a provisional «آلي» entry is written by the system for the learner's own recording (reviewed later)
        $system = $source === 'auto' && ! empty($data['system']);
        if (! $system && ! $by->can('teach', $child) && ! ($source === 'audio_review' && $by->can('recordings.review_all'))) {
            throw new AuthorizationException('مش مسموح تسجّل تسميع للطفل ده.');
        }
        $surah = (int) $data['surah'];
        $from = (int) $data['ayah_from'];
        $to = (int) $data['ayah_to'];
        $count = app(QuranRepo::class)->ayatCount($surah);
        if ($surah < 1 || $surah > 114 || $from < 1 || $to < $from || $to > $count) {
            throw ValidationException::withMessages(['range' => 'المدى مش صحيح.']);
        }
        if (! in_array($data['kind'] ?? '', array_keys(Recitation::KINDS), true)) {
            throw ValidationException::withMessages(['kind' => 'نوع التسميع مش صحيح.']);
        }
        $wc = app(QuranRepo::class)->wordCounts($surah);
        $wf = (int) ($data['word_from'] ?? 1);
        $wt = (int) ($data['word_to'] ?? ($wc[$to] ?? 1));
        $at = isset($data['recorded_at']) ? Carbon::parse($data['recorded_at']) : now();
        if ($at->isFuture()) {
            $at = now();
        }

        return DB::transaction(function () use ($child, $by, $data, $surah, $from, $to, $wf, $wt, $at, $source) {
            $segments = $this->seg->segments($child, $surah)
                ->filter(fn ($s) => ! ([$s->ayah_to, $s->word_to] < [$from, $wf] || [$to, $wt] < [$s->ayah_from, $s->word_from]))->values();
            $types = ErrorType::whereIn('id', collect($data['errors'] ?? [])->pluck('type_id'))->get()->keyBy('id');
            $errors = [];
            foreach ($data['errors'] ?? [] as $e) {
                $t = $types->get((int) $e['type_id']);
                $ayah = (int) $e['ayah'];
                if (! $t || $ayah < $from || $ayah > $to) {
                    continue;
                }
                $errors[] = ['ayah' => $ayah, 'word' => isset($e['word']) && $e['word'] ? (int) $e['word'] : null, 'type_id' => $t->id, 'cost' => (float) $t->cost, 'note' => $e['note'] ?? null];
            }
            $segArr = $segments->map(fn ($s) => $s->only(['id', 'ayah_from', 'word_from', 'ayah_to', 'word_to']))->all();
            $sc = self::score($segArr, $errors);
            $auto = $sc['auto'];
            $final = array_key_exists('final_score', $data) && $data['final_score'] !== null ? (float) $data['final_score'] : $auto;
            // UPDATE-09 W2: the guardian's ONE answer «إيه رأيك في حفظه؟» = a quality band on the same score (config v2.bands)
            $rating = in_array($data['rating'] ?? null, ['excellent', 'good', 'again'], true) ? $data['rating'] : null;
            if ($rating) {
                [$lo, $hi] = config('v2.bands.'.$rating);
                $final = self::roundStep(min($hi, max($lo, $auto)));
                $data['adjust_reason'] ??= 'تقييم الجلسة: '.['excellent' => 'ممتاز', 'good' => 'كويس', 'again' => 'يعيده بكرة'][$rating];
            }
            if (! $rating && ! in_array($data['source'] ?? '', ['self', 'auto'], true)) { // «سمّع لنفسك» / «آلي»: the self-adjust limit does not apply
                $this->checkLimit($by, $auto, $final);
            }
            $role = $this->roleFor($by, $child);

            $r = Recitation::create([
                'child_id' => $child->id, 'recorded_by' => $by->id, 'role_context' => $role === 'parent' ? 'parent' : ($role === 'admin' ? 'admin' : 'teacher'),
                'kind' => $data['kind'], 'surah_no' => $surah, 'ayah_from' => $from, 'word_from' => $wf, 'ayah_to' => $to, 'word_to' => $wt,
                'segment_ids' => array_column($segArr, 'id'), 'segment_scores' => $sc['segments'],
                'auto_score' => $auto, 'final_score' => $final, 'grade' => GradeScale::gradeFor($final),
                'adjusted_by' => abs($final - $auto) > 1e-9 ? $by->id : null, 'adjusted_role' => abs($final - $auto) > 1e-9 ? $role : null,
                'adjust_reason' => abs($final - $auto) > 1e-9 ? ($data['adjust_reason'] ?? null) : null,
                'adjust_note' => abs($final - $auto) > 1e-9 ? ($data['adjust_note'] ?? null) : null,
                'adjusted_at' => abs($final - $auto) > 1e-9 ? now() : null,
                'duration_sec' => $data['duration_sec'] ?? null, 'notes' => $data['notes'] ?? null, 'source' => $source,
                'recorded_at' => $at, 'offline_uuid' => $data['offline_uuid'] ?? null,
            ]);
            foreach ($errors as $e) {
                $r->errors()->create(['ayah_no' => $e['ayah'], 'word_no' => $e['word'], 'error_type_id' => $e['type_id'], 'cost' => $e['cost'], 'note' => $e['note']]);
            }
            $shifted = self::shift($sc['segments'], $final - $auto);
            foreach ($segments as $s) {
                $this->applyReview($s, $r, $shifted[$s->id], $at);
            }
            activity('recitations')->causedBy($by)->performedOn($r)->withProperties([
                'child_id' => $child->id, 'surah' => $surah, 'range' => "$from-$to", 'auto' => $auto, 'final' => $final, 'role' => $role,
            ])->log('recitation recorded');
            RecitationChanged::dispatch($r->id);
            try {
                \App\Services\Plan\PlanMarks::fromRecitation($r); // UPDATE-05 W1: a tasmee covering a plan item marks it done
            } catch (\Throwable $e) {
                report($e); // never block saving a tasmee
            }

            return $r;
        });
    }

    /** Apply one review to a segment; if it is older than the segment's last review, replay the whole history in order. */
    private function applyReview(Segment $s, Recitation $r, float $q, Carbon $at): void
    {
        $outOfOrder = $s->last_reviewed_at && $at->lt($s->last_reviewed_at);
        $before = $s->stability_days;
        $statusBefore = $s->status;
        $first = $statusBefore !== 'memorised';
        [$status, $after, $isFirstMem] = self::transition($statusBefore, $before, $q);
        SegmentReview::create([
            'segment_id' => $s->id, 'recitation_id' => $r->id, 'score_used' => $q, 'stability_before' => $first ? null : $before,
            'stability_after' => $after, 'first_memorised' => $isFirstMem, 'status_before' => $statusBefore, 'reviewed_at' => $at,
        ]);
        if ($outOfOrder) {
            // a late (offline) review: it takes over the "before" state of the review it now precedes, then replay
            $new = SegmentReview::where('segment_id', $s->id)->where('recitation_id', $r->id)->latest('id')->first();
            $next = SegmentReview::where('segment_id', $s->id)->where('id', '!=', $new->id)->where('reviewed_at', '>', $at)->orderBy('reviewed_at')->orderBy('id')->first();
            if ($next) {
                $new->forceFill(['status_before' => $next->status_before, 'stability_before' => $next->stability_before])->save();
            }
            $this->replay($s->fresh(), $new);

            return;
        }
        $s->forceFill([
            'status' => $status, 'stability_days' => $after, 'last_quality' => $q / 10, 'last_reviewed_at' => $at,
            'memorised_at' => $isFirstMem ? $at : $s->memorised_at,
        ])->save();
    }

    /**
     * State machine per review. none/learning: q ≥ 6 → memorised (stability 3, first time, no multiplier); q < 6 → learning (2).
     * memorised: §5.2 multipliers.
     *
     * @return array{0:string,1:float,2:bool} [status, stability_after, first_memorised]
     */
    public static function transition(string $status, ?float $before, float $q): array
    {
        if ($status !== 'memorised') {
            return $q >= 6 ? ['memorised', Strength::FIRST_STABILITY, true] : ['learning', Strength::MIN_STABILITY, false];
        }

        return ['memorised', Strength::nextStability($before, $q, false), false];
    }

    /**
     * REPLAY (§5.6): from review $fromReview (or the first one) re-apply every review of the segment in order,
     * starting from that review's stability_before / status_before.
     */
    public function replay(Segment $s, ?SegmentReview $fromReview): void
    {
        $reviews = SegmentReview::where('segment_id', $s->id)->orderBy('reviewed_at')->orderBy('id')->get();
        if ($reviews->isEmpty()) {
            return;
        }
        $start = $fromReview ? $reviews->search(fn ($x) => $x->id === $fromReview->id) : 0;
        $start = $start === false ? 0 : $start;
        $head = $reviews[$start];
        // state just before the head review is stored on the review itself
        $status = $head->status_before ?? 'none';
        $stab = $status === 'memorised' ? $head->stability_before : null;
        $memAt = $status === 'memorised' ? $s->memorised_at : null;
        $last = null;
        foreach ($reviews->slice($start) as $rv) {
            $q = (float) $rv->score_used;
            $first = $status !== 'memorised';
            [$ns, $after, $isFirst] = self::transition($status, $stab, $q);
            $rv->forceFill(['stability_before' => $first ? null : $stab, 'stability_after' => $after, 'first_memorised' => $isFirst, 'status_before' => $status])->save();
            if ($isFirst) {
                $memAt = $rv->reviewed_at;
            }
            $status = $ns;
            $stab = $after;
            $last = $rv;
        }
        $s->forceFill([
            'status' => $status, 'stability_days' => $stab, 'last_quality' => (float) $last->score_used / 10,
            'last_reviewed_at' => $last->reviewed_at, 'memorised_at' => $memAt,
        ])->save();
    }

    // ------------------------------------------------------------------ adjust (§5.6)

    public function adjust(Recitation $r, float $newFinal, User $by, ?string $reason = null, ?string $note = null): Recitation
    {
        if (! $this->canAdjust($by, $r)) {
            throw new AuthorizationException('مش مسموح تعدّل الدرجة دي.');
        }
        if ($this->evaluationLocked($r->child, $r->recorded_at)) {
            throw ValidationException::withMessages(['final_score' => 'تقييم الشهر ده اتقفل — مينفعش تعديل الدرجة.']);
        }
        if (! ($r->source === 'self' && (int) $r->recorded_by === (int) $by->id)) {
            $this->checkLimit($by, (float) $r->auto_score, $newFinal);
        }
        $old = (float) $r->final_score;

        return DB::transaction(function () use ($r, $newFinal, $by, $reason, $note, $old) {
            $delta = $newFinal - (float) $r->auto_score;
            $adjusted = abs($delta) > 1e-9;
            $role = $this->roleFor($by, $r->child);
            $r->forceFill([
                'final_score' => $newFinal, 'grade' => GradeScale::gradeFor($newFinal),
                'adjusted_by' => $adjusted ? $by->id : null, 'adjusted_role' => $adjusted ? $role : null,
                'adjust_reason' => $adjusted ? $reason : null, 'adjust_note' => $adjusted ? $note : null, 'adjusted_at' => $adjusted ? now() : null,
            ])->save();
            $shifted = self::shift(array_map('floatval', $r->segment_scores ?? []), $delta);
            foreach (SegmentReview::where('recitation_id', $r->id)->get() as $rv) {
                $seg = Segment::withTrashed()->find($rv->segment_id);
                if (! $seg || ! isset($shifted[$rv->segment_id])) {
                    continue;
                }
                $rv->forceFill(['score_used' => $shifted[$rv->segment_id]])->save();
                if (! $seg->trashed()) {
                    $this->replay($seg, $rv);
                }
            }
            activity('recitations')->causedBy($by)->performedOn($r)->withProperties([
                'old' => $old, 'new' => $newFinal, 'auto' => (float) $r->auto_score, 'role' => $role, 'reason' => $reason, 'note' => $note,
            ])->log('score adjusted');
            RecitationChanged::dispatch($r->id);

            return $r->fresh();
        });
    }

    /**
     * UPDATE-04 W7: the reviewer corrects an automatic tasmee — replace its errors (verdict toggles + tajweed), recompute
     * auto/segment scores, optionally set the final score freely, and REPLAY every affected segment from the corrected score.
     * Audited (old/new auto, final, who, role). Not limited by max_manual_adjust (this IS the human correction).
     */
    public function reviseErrors(Recitation $r, array $errors, ?float $final, User $by, ?string $note = null): Recitation
    {
        if ($this->evaluationLocked($r->child, $r->recorded_at)) {
            throw ValidationException::withMessages(['final_score' => 'تقييم الشهر ده اتقفل — مينفعش تعديل.']);
        }

        return DB::transaction(function () use ($r, $errors, $final, $by, $note) {
            $segments = Segment::withTrashed()->whereIn('id', $r->segment_ids ?? [])->get();
            $types = ErrorType::whereIn('id', collect($errors)->pluck('type_id'))->get()->keyBy('id');
            $clean = [];
            foreach ($errors as $e) {
                $t = $types->get((int) $e['type_id']);
                if ($t && (int) $e['ayah'] >= $r->ayah_from && (int) $e['ayah'] <= $r->ayah_to) {
                    $clean[] = ['ayah' => (int) $e['ayah'], 'word' => ! empty($e['word']) ? (int) $e['word'] : null, 'type_id' => $t->id, 'cost' => (float) $t->cost, 'note' => $e['note'] ?? null];
                }
            }
            $sc = self::score($segments->map(fn ($s) => $s->only(['id', 'ayah_from', 'word_from', 'ayah_to', 'word_to']))->all(), $clean);
            $old = ['auto' => (float) $r->auto_score, 'final' => (float) $r->final_score, 'errors' => $r->errors()->count()];
            $final = $final === null ? $sc['auto'] : max(0, min(10, $final));
            $role = $this->roleFor($by, $r->child);
            $adj = abs($final - $sc['auto']) > 1e-9;
            $r->errors()->delete();
            foreach ($clean as $e) {
                $r->errors()->create(['ayah_no' => $e['ayah'], 'word_no' => $e['word'], 'error_type_id' => $e['type_id'], 'cost' => $e['cost'], 'note' => $e['note']]);
            }
            $r->forceFill(['auto_score' => $sc['auto'], 'final_score' => $final, 'grade' => GradeScale::gradeFor($final), 'segment_scores' => $sc['segments'],
                'adjusted_by' => $adj ? $by->id : null, 'adjusted_role' => $adj ? $role : null, 'adjusted_at' => $adj ? now() : null,
                'adjust_reason' => $adj ? 'مراجعة التسميع الآلي' : null, 'adjust_note' => $adj ? $note : null])->save();
            $shifted = self::shift($sc['segments'], $final - $sc['auto']);
            foreach (SegmentReview::where('recitation_id', $r->id)->get() as $rv) {
                $seg = $segments->firstWhere('id', $rv->segment_id);
                if (! $seg || ! isset($shifted[$rv->segment_id])) {
                    continue;
                }
                $rv->forceFill(['score_used' => $shifted[$rv->segment_id]])->save();
                if (! $seg->trashed()) {
                    $this->replay($seg, $rv);
                }
            }
            activity('recitations')->causedBy($by)->performedOn($r)->withProperties(['old' => $old, 'new' => ['auto' => $sc['auto'], 'final' => $final, 'errors' => count($clean)], 'role' => $role])
                ->log('automatic tasmee reviewed');
            RecitationChanged::dispatch($r->id);

            return $r->fresh();
        });
    }

    public static function newUuid(): string
    {
        return (string) Str::uuid();
    }
}
