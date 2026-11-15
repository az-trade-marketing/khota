<?php

namespace App\Services\Asr;

use App\Jobs\TranscribeVoice;
use App\Models\Child;
use App\Models\ErrorType;
use App\Models\GradeScale;
use App\Models\Group;
use App\Models\Recitation;
use App\Models\User;
use App\Models\VoiceTasmee;
use App\Policies\ChildPolicy;
use App\Services\Memory\RecitationService;
use App\Support\Ar;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * UPDATE-04 W7 «التسميع الآلي» — record → ASR (our server) → alignment → PROVISIONAL recitation per part → human review.
 * Same scoring as manual tasmee: a run of missed/wrong words = one «نسيان», a repeat / long pause = one «تردد».
 * Low confidence → «محتاج مراجعة» with NO score (never a random grade). Tajweed is left to the human.
 */
class VoiceTasmeeService
{
    public function __construct(private WhisperRunner $asr, private RecitationService $rec) {}

    /** Who may record a voice tasmee for this learner: the learner himself (adult own record), a guardian, the halaqa teacher. */
    public static function canRecord(User $u, Child $c): bool
    {
        if (! app(\App\Services\Settings::class)->get('voice_enabled', true)) { // UPDATE-07 W0: switched off for this group
            return false;
        }

        return (int) $c->self_user_id === (int) $u->id || ChildPolicy::guardianLink($u, $c) !== null || $u->can('teach', $c);
    }

    /** Who reviews: the halaqa teacher, a guardian, admin (Gate::before), the adult learner on his own record. */
    public static function canReview(User $u, Child $c): bool
    {
        return (int) $c->self_user_id === (int) $u->id || $u->can('teach', $c) || (ChildPolicy::guardianLink($u, $c) !== null && ChildPolicy::hasConsent($u, $c));
    }

    /** Children's voices need the guardian's consent (adults' own record: implied). */
    public static function consented(Child $c): bool
    {
        return (bool) $c->self_user_id || (bool) ($c->prefs['voice_consent'] ?? false);
    }

    public static function setting(?int $groupId, string $key, mixed $default): mixed
    {
        $g = $groupId ? Group::find($groupId) : null;

        return $g?->setting($key) ?? $default;
    }

    public function start(Child $c, User $u, array $items, string $mime): VoiceTasmee
    {
        abort_unless(config('asr.enabled') && self::canRecord($u, $c), 403);
        if (! self::consented($c)) {
            throw ValidationException::withMessages(['consent' => 'محتاج موافقة ولي الأمر على تسجيل الصوت الأول.']);
        }

        return VoiceTasmee::create(['child_id' => $c->id, 'user_id' => $u->id, 'items' => array_values($items), 'status' => 'uploading',
            'mime' => mb_substr($mime ?: 'audio/webm', 0, 40), 'audio_path' => 'voice/'.$c->id.'/'.bin2hex(random_bytes(8)).'.audio']);
    }

    /**
     * UPDATE-08 W4: the CHILD records by himself (child account). Filed under the responsible adult (the review flow needs
     * a user) with by_child = true; only parts of TODAY's plan (the child never picks / changes his plan); never scored
     * until an adult reviews it.
     */
    public function startForChild(Child $c, array $items, string $mime): VoiceTasmee
    {
        $gid = \App\Services\Kid\KidAccount::groupId($c);
        $on = GroupContext::run($gid, fn () => (bool) (new \App\Services\Settings)->get('voice_enabled', true));
        $adult = \App\Services\Kid\KidAccount::responsible($c);
        abort_unless(config('asr.enabled') && $on && $adult, 403);
        if (! self::consented($c)) {
            throw ValidationException::withMessages(['consent' => 'محتاج موافقة ولي الأمر على تسجيل الصوت الأول.']);
        }

        return GroupContext::run($gid, fn () => VoiceTasmee::create(['child_id' => $c->id, 'user_id' => $adult->id, 'by_child' => true, 'items' => array_values($items),
            'status' => 'uploading', 'mime' => mb_substr($mime ?: 'audio/webm', 0, 40), 'audio_path' => 'voice/'.$c->id.'/'.bin2hex(random_bytes(8)).'.audio']));
    }

    /** Proposed score WITHOUT writing recitations (a child's recording waits for the adult): ayah-weighted 10 − Σ costs per part. */
    public static function proposedOnly(array $items, array $exp, array $words, array $hes): float
    {
        $per = self::partErrors($exp, $words, $hes);
        $costs = ErrorType::pluck('cost', 'id')->map(fn ($x) => (float) $x)->all();
        $sum = 0;
        $n = 0;
        foreach ($items as $pi => $p) {
            $k = $p['to'] - $p['from'] + 1;
            $sum += max(0, 10 - array_sum(array_map(fn ($e) => $costs[$e['type_id']] ?? 0, $per[$pi] ?? []))) * $k;
            $n += $k;
        }

        return round($sum / max(1, $n), 2);
    }

    /** Resumable chunk upload: the chunk must start exactly at the current size (else the client resumes from `size`). */
    public function append(VoiceTasmee $v, int $offset, string $bytes): int
    {
        abort_unless($v->status === 'uploading', 409);
        $disk = Storage::disk('local');
        $size = $disk->exists($v->audio_path) ? (int) $disk->size($v->audio_path) : 0;
        if ($offset !== $size) {
            return $size; // the client re-sends from here
        }
        if ($size + strlen($bytes) > (int) config('asr.max_bytes')) {
            throw ValidationException::withMessages(['audio' => 'التسجيل أطول من المسموح (١٠ دقايق).']);
        }
        // the web user writes, the «asr» worker (another user) reads → group-shared 0770 / 0660 (never the private 0700 default)
        foreach ([dirname($disk->path($v->audio_path), 2), dirname($disk->path($v->audio_path))] as $dir) {
            if (! is_dir($dir)) {
                @mkdir($dir, 0770, true);
            }
            @chmod($dir, 0770);
        }
        file_put_contents($disk->path($v->audio_path), $bytes, FILE_APPEND | LOCK_EX);
        @chmod($disk->path($v->audio_path), 0660);
        $v->forceFill(['bytes' => $size + strlen($bytes)])->save();

        return $size + strlen($bytes);
    }

    public function finish(VoiceTasmee $v): void
    {
        abort_unless($v->status === 'uploading' && $v->bytes > 0, 409);
        $limit = (int) self::setting($v->group_id, 'asr_daily_minutes', config('asr.daily_minutes')) * 60000;
        $used = (int) VoiceTasmee::where('group_id', $v->group_id)->whereDate('created_at', today())->where('id', '!=', $v->id)->sum('duration_ms');
        if ($limit > 0 && $used >= $limit) {
            $v->forceFill(['status' => 'failed', 'error' => 'quota'])->save();
            throw ValidationException::withMessages(['audio' => 'خلصت دقايق التصحيح الآلي للمجموعة النهارده — المحفظ يقدر يسمّع يدوي.']);
        }
        $v->forceFill(['status' => 'queued'])->save();
        TranscribeVoice::dispatch($v->id);
    }

    /** Expected words of all parts, in order: [['pi','a','w','text'], …]. */
    public static function expected(array $items): array
    {
        $out = [];
        foreach ($items as $pi => $p) {
            foreach (DB::table('ayah_words')->where('surah_no', $p['s'])->whereBetween('ayah_no', [$p['from'], $p['to']])->orderBy('ayah_no')->orderBy('word_no')->get(['ayah_no', 'word_no', 'text']) as $w) {
                $out[] = ['pi' => $pi, 'a' => (int) $w->ayah_no, 'w' => (int) $w->word_no, 'text' => $w->text];
            }
        }

        return $out;
    }

    /** Error type ids for the automatic events (by name, fallback by cost). */
    public static function typeIds(): array
    {
        $t = ErrorType::where('active', true)->get();

        return ['forget' => ($t->firstWhere('name_ar', 'نسيان') ?? $t->sortByDesc('cost')->first())?->id,
            'hesitate' => ($t->firstWhere('name_ar', 'تردد') ?? $t->sortBy('cost')->firstWhere('cost', '>', 0))?->id];
    }

    /** Per-part error lists from (possibly reviewer-edited) verdicts + hesitations + tajweed marks. */
    public static function partErrors(array $expected, array $words, array $hes, array $tajweed = []): array
    {
        $types = self::typeIds();
        $per = [];
        foreach (Aligner::events($words, $hes) as $ev) {
            $e = $expected[$ev['i']];
            $per[$e['pi']][] = ['ayah' => $e['a'], 'word' => $e['w'], 'type_id' => $types[$ev['type']]];
        }
        foreach ($tajweed as $tj) {
            if (isset($expected[$tj['i']])) {
                $e = $expected[$tj['i']];
                $per[$e['pi']][] = ['ayah' => $e['a'], 'word' => $e['w'], 'type_id' => (int) $tj['type_id']];
            }
        }

        return $per;
    }

    /** The «asr» queue job: transcribe, align, write provisional recitations (or «محتاج مراجعة»), notify the reviewer. */
    public function process(VoiceTasmee $v): void
    {
        if (! in_array($v->status, ['queued', 'processing'], true)) {
            return;
        }
        $v->forceFill(['status' => 'processing'])->save();
        $res = $this->asr->transcribe(Storage::disk('local')->path($v->audio_path));
        $exp = self::expected($v->items);
        $al = Aligner::align($exp, $res['words'], (int) config('asr.pause_ms', 3000));
        $low = $res['duration_ms'] < 2000 || $al['confidence'] < (float) config('asr.min_confidence', 0.55) || $al['heard'] < 0.3 * max(1, $al['expected']);
        $v->forceFill(['transcript' => $res['words'], 'duration_ms' => $res['duration_ms'], 'confidence' => $al['confidence'],
            'rtf' => $res['duration_ms'] ? round($res['seconds'] / ($res['duration_ms'] / 1000), 2) : null,
            'alignment' => ['words' => $al['words'], 'extra' => $al['extra'], 'hes' => $al['hesitations'], 'tajweed' => []]])->save();
        if ($low) {
            $v->forceFill(['status' => 'needs_review', 'proposed_score' => null])->save();
        } elseif ($v->by_child) { // UPDATE-08 W4: nothing counts until the adult listens and approves
            $v->forceFill(['status' => 'needs_review', 'proposed_score' => self::proposedOnly($v->items, $exp, $al['words'], $al['hesitations'])])->save();
        } else {
            [$ids, $combined] = $this->writeRecitations($v, $exp, $al['words'], $al['hesitations'], [], null, $v->user, true);
            $v->forceFill(['status' => 'done', 'recitation_ids' => $ids, 'proposed_score' => $combined])->save();
        }
        $this->notifyReviewers($v);
    }

    /** One recitation per part (W5 rule), provisional «آلي»; combined = ayah-weighted. Returns [ids, combined]. */
    private function writeRecitations(VoiceTasmee $v, array $exp, array $words, array $hes, array $tajweed, ?float $final, User $by, bool $system): array
    {
        $per = self::partErrors($exp, $words, $hes, $tajweed);
        $c = $v->child;
        $ids = [];
        $sum = 0;
        $n = 0;
        GroupContext::run($v->group_id ?? GroupContext::id(), function () use ($v, $per, $c, $by, $system, $final, &$ids, &$sum, &$n) {
            foreach ($v->items as $pi => $p) {
                $r = $this->rec->record($c, $by, ['kind' => $p['kind'] ?? 'new', 'surah' => $p['s'], 'ayah_from' => $p['from'], 'ayah_to' => $p['to'],
                    'errors' => $per[$pi] ?? [], 'source' => 'auto', 'system' => $system, 'final_score' => $final,
                    'notes' => 'تسميع آلي'.($v->confidence !== null ? ' · ثقة '.Ar::digits((int) round($v->confidence * 100)).'٪' : ''),
                    'recorded_at' => $v->created_at, 'duration_sec' => $v->duration_ms ? (int) round($v->duration_ms / 1000) : null,
                    'offline_uuid' => self::uuid($v->id, $pi)]);
                $ids[] = $r->id;
                $k = $p['to'] - $p['from'] + 1;
                $sum += (float) $r->final_score * $k;
                $n += $k;
            }
        });

        return [$ids, $n ? round($sum / $n, 2) : null];
    }

    public static function uuid(int $voiceId, int $pi): string
    {
        $h = md5('voice#'.$voiceId.'#'.$pi);

        return substr($h, 0, 8).'-'.substr($h, 8, 4).'-4'.substr($h, 13, 3).'-8'.substr($h, 17, 3).'-'.substr($h, 20, 12);
    }

    /**
     * Human review: verdict overrides per expected word (ok|missed|wrong|hesitate), tajweed marks, free final score.
     * Corrects the provisional recitations (REPLAY of the memory model) or writes them now when there were none.
     */
    public function review(VoiceTasmee $v, User $by, array $verdicts, array $tajweed, ?float $final): VoiceTasmee
    {
        abort_unless(self::canReview($by, $v->child), 403);
        $days = (int) self::setting($v->group_id, 'auto_review_days', config('asr.review_days'));
        if ($v->status !== 'needs_review' && $v->created_at->lt(now()->subDays($days))) { // an unscored one stays reviewable
            throw ValidationException::withMessages(['final' => 'فات وقت المراجعة ('.Ar::digits($days).' أيام).']);
        }
        $exp = self::expected($v->items);
        $al = $v->alignment ?? ['words' => [], 'hes' => [], 'extra' => []];
        $words = $al['words'];
        $hes = $al['hes'] ?? [];
        foreach ($verdicts as $i => $verdict) {
            $i = (int) $i;
            if (! isset($words[$i]) || ! in_array($verdict, ['ok', 'missed', 'wrong', 'hesitate'], true)) {
                continue;
            }
            unset($hes[$i]);
            if ($verdict === 'hesitate') {
                $words[$i]['v'] = 'ok';
                $hes[$i] = 'review';
            } else {
                $words[$i]['v'] = $verdict;
            }
            $words[$i]['by'] = 'human';
        }
        foreach ($words as $i => $w) { // anything still «unsure» counts as correct once a human has looked at it
            if ($w['v'] === 'unsure') {
                $words[$i]['v'] = 'ok';
            }
        }
        $tajweed = array_values(array_filter($tajweed, fn ($t) => isset($exp[(int) ($t['i'] ?? -1)]) && ErrorType::whereKey((int) ($t['type_id'] ?? 0))->exists()));
        $per = self::partErrors($exp, $words, $hes, $tajweed);
        $ids = $v->recitation_ids ?? [];
        DB::transaction(function () use ($v, $by, $exp, $words, $hes, $tajweed, $per, $final, &$ids) {
            if ($ids) {
                // same delta on every part when a final (combined) score is set
                $recs = Recitation::whereIn('id', $ids)->orderBy('id')->get();
                $autos = [];
                foreach ($recs as $pi => $r) {
                    $r = $this->rec->reviseErrors($r, $per[$pi] ?? [], null, $by);
                    $autos[$pi] = $r;
                }
                if ($final !== null) {
                    $n = 0;
                    $s = 0;
                    foreach ($autos as $r) {
                        $k = $r->ayah_to - $r->ayah_from + 1;
                        $n += $k;
                        $s += (float) $r->auto_score * $k;
                    }
                    $delta = $final - ($n ? $s / $n : 0);
                    foreach ($autos as $pi => $r) {
                        $this->rec->reviseErrors($r, $per[$pi] ?? [], max(0, min(10, (float) $r->auto_score + $delta)), $by, 'مراجعة التسميع الآلي');
                    }
                }
            } else {
                [$ids] = $this->writeRecitations($v, $exp, $words, $hes, $tajweed, null, $by, true);
                if ($final !== null) {
                    foreach (Recitation::whereIn('id', $ids)->get() as $r) {
                        $this->rec->reviseErrors($r, $per[array_search($r->id, $ids, true)] ?? [], $final, $by, 'مراجعة التسميع الآلي');
                    }
                }
            }
        });
        $recs = Recitation::whereIn('id', $ids)->get();
        $n = $recs->sum(fn ($r) => $r->ayah_to - $r->ayah_from + 1) ?: 1;
        $v->forceFill(['alignment' => ['words' => $words, 'extra' => $al['extra'] ?? [], 'hes' => $hes, 'tajweed' => $tajweed], 'recitation_ids' => $ids,
            'status' => 'reviewed', 'reviewed_by' => $by->id, 'reviewed_at' => now()])->save();
        activity('voice')->causedBy($by)->performedOn($v->child)->withProperties(['voice' => $v->id, 'auto' => $v->proposed_score,
            'final' => round($recs->sum(fn ($r) => (float) $r->final_score * ($r->ayah_to - $r->ayah_from + 1)) / $n, 2)])->log('automatic tasmee reviewed');
        // UPDATE-08 W2 optional notice outside the app (e-mail when the recorder has one) — never to the reviewer himself
        if ($v->user_id && (int) $v->user_id !== (int) $by->id && ($rec = User::withoutGlobalScopes()->find($v->user_id))) {
            try {
                app(\App\Services\Notify\Notifier::class)->notice($rec, 'التسميع اتراجع — خُطى', 'تسميع '.explode(' ', (string) $v->child?->name)[0].' اتراجع ✓ وبقت الدرجة نهائية.', route('app.voice.show', [$v->child_id, $v->id]));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $v->fresh();
    }

    /**
     * UPDATE-05 W3: the RECORDER gets «نتيجة التسميع جاهزة» (deep link to the result), every reviewer (teacher(s) AND
     * guardian(s) — Nasser's rule: either may correct; the adult learner himself) gets «تسميع محتاج مراجعة». Bell + push.
     */
    private function notifyReviewers(VoiceTasmee $v): void
    {
        $c = $v->child()->withoutGlobalScopes()->first();
        if (! $c) { // the learner was removed while the recording was being analysed — nobody to notify
            return;
        }
        $url = route('app.voice.show', [$c, $v]);
        $score = $v->status === 'needs_review' ? 'محتاج مراجعة (الصوت مش واضح كفاية)' : Ar::num((float) $v->proposed_score).' — '.GradeScale::gradeFor((float) $v->proposed_score);
        $first = explode(' ', $c->name)[0];
        if ($v->by_child) { // UPDATE-08 W4: the child recorded by himself → every responsible adult reviews it
            $score = 'سمّع بصوته لوحده — '.($v->proposed_score !== null ? 'مقترح '.Ar::num((float) $v->proposed_score).' — اسمعه وأكّد الدرجة' : 'اسمعه وحط الدرجة');
            \App\Services\Kid\KidAccount::notifyAdults($c, 'تسميع محتاج مراجعة', $first.': '.$score, $url);

            return;
        }
        $recorder = User::find($v->user_id);
        $recorder?->notify(new \App\Notifications\TasmeeReady('نتيجة التسميع جاهزة', ($c->self_user_id ? '' : $first.': ').$score, $url));
        if ($c->self_user_id) {
            return;
        }
        $teachers = \Illuminate\Support\Facades\DB::table('halaqat')->where('id', $c->halaqa_id)->pluck('teacher_id')
            ->merge(\Illuminate\Support\Facades\DB::table('halaqa_responsibles')->where('halaqa_id', $c->halaqa_id)->where('kind', 'teacher')->pluck('user_id'));
        $to = User::withoutGlobalScopes()->whereIn('id', $teachers->merge($c->guardians->pluck('id'))->filter()->unique())->get();
        foreach ($to as $u) {
            if ((int) $u->id !== (int) $v->user_id && self::canReview($u, $c)) {
                $u->notify(new \App\Notifications\TasmeeReady('تسميع محتاج مراجعة', $first.': '.$score, $url));
            }
        }
    }

    /** «حاول تاني» for a failed analysis (audio still kept). */
    public function retry(VoiceTasmee $v): void
    {
        abort_unless($v->status === 'failed' && $v->audio_path && ! $v->audio_deleted_at && $v->bytes > 0, 409);
        $v->forceFill(['status' => 'queued', 'error' => null])->save();
        \App\Jobs\TranscribeVoice::dispatch($v->id);
    }

    /** Retention: delete audio after N days (group setting voice_retention_days); transcript + verdicts are kept. */
    public static function prune(): int
    {
        $n = 0;
        VoiceTasmee::whereNull('audio_deleted_at')->whereNotNull('audio_path')->chunkById(200, function ($rows) use (&$n) {
            foreach ($rows as $v) {
                $days = (int) self::setting($v->group_id, 'voice_retention_days', config('asr.retention_days'));
                if ($v->created_at->lt(now()->subDays($days)) || ($v->status === 'uploading' && $v->created_at->lt(now()->subDay()))) {
                    Storage::disk('local')->delete($v->audio_path);
                    $v->forceFill(['audio_deleted_at' => now()])->save();
                    $n++;
                }
            }
        });

        return $n;
    }
}
