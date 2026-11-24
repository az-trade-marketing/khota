<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\ErrorType;
use App\Models\GradeScale;
use App\Models\HomeRecording;
use App\Models\Recitation;
use App\Notifications\SimpleNotice;
use App\Services\Memory\RecitationService;
use App\Services\Memory\SegmentationService;
use App\Services\Memory\SegmentBuilder;
use App\Services\Plan\PlanService;
use App\Services\Quran\QuranRepo;
use App\Support\Ar;
use App\Support\Form;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** تسميع screen (prototype tab "تسميع"): Alpine client, JSON save (offline queue idempotent by offline_uuid). */
class TasmeeController extends Controller
{
    public const REASONS = ['أداء أحسن من الأخطاء المسجلة', 'تجويد ممتاز', 'تشجيع', 'أخطاء لم تُسجَّل', 'أخرى'];

    public function show(Request $request, Child $child, QuranRepo $quran, SegmentationService $seg, RecitationService $rec)
    {
        // UPDATE-04-ADD2: «سمّع» is in EVERY member's nav. A guardian who is not the child's teacher cannot mark a tasmee,
        // but may record one («سمّع بصوتك», evaluated automatically and reviewed by the teacher) → a guardian screen, never a 403.
        if (! $request->user()->can('teach', $child)) {
            return $this->guardianScreen($request, $child, $quran);
        }
        // UPDATE-01 W12: no range given → pre-fill from today's plan (new, then near, then far)
        $plan = app(PlanService::class)->today($child);
        $queue = array_values(array_filter(array_merge(
            $plan['new'] ? [$plan['new'] + ['kind' => 'new']] : [],
            array_map(fn ($x) => $x + ['kind' => 'near_review'], $plan['near']),
            array_map(fn ($x) => $x + ['kind' => 'far_review'], $plan['far']),
        )));
        $fromPlan = false;
        if (! $request->query('surah') && $queue) {
            $request->merge(['surah' => $queue[0]['surah'], 'from' => $queue[0]['from'], 'to' => $queue[0]['to'], 'kind' => $queue[0]['kind']]);
            $fromPlan = true;
        }
        $surah = max(1, min(114, (int) $request->query('surah', $request->input('surah', $request->user()->pref('tasmee_surah', 114)))));
        $segments = $seg->segments($child, $surah);
        $count = $quran->ayatCount($surah);
        $from = max(1, min($count, (int) $request->input('from', 0) ?: 1));
        $to = (int) $request->input('to', 0);
        if (! $to) {
            $s = $segments->first(fn ($x) => $x->ayah_from <= $from && $x->ayah_to >= $from);
            $to = $s ? $s->ayah_to : $count;
            if ($s && $s->ayah_from === $s->ayah_to) { // split ayah: take the whole ayah
                $to = $from;
            }
        }
        $to = max($from, min($count, $to));
        $request->user()->setPref('tasmee_surah', $surah);

        // UPDATE-04 W5: the session = one or more parts (plan items and/or a custom range, any surahs) — ?items=s:f-t:kind,…
        $parts = self::parseItems((string) $request->query('items', ''), $quran);
        if (! $parts) {
            $parts = [['s' => $surah, 'from' => $from, 'to' => $to, 'kind' => (string) $request->input('kind', 'new')]];
        }
        $blocks = [];
        foreach ($parts as $pi => $p) {
            foreach ($this->blocks($child, $p['s'], $p['from'], $p['to'], $seg) as $b) {
                $blocks[] = $b + ['pi' => $pi, 's' => $p['s']];
            }
            $parts[$pi]['name'] = $quran->name($p['s']);
        }
        $multi = count($parts) > 1;
        [$surah, $from, $to] = [$parts[0]['s'], $parts[0]['from'], $parts[0]['to']];
        $limit = $rec->limitFor($request->user());
        $recording = null;
        if ($rid = (int) $request->query('recording')) {
            $recording = HomeRecording::where('child_id', $child->id)->where('status', 'pending')->find($rid);
        }

        return view('app.tasmee', [
            'child' => $child, 'tab' => 'tasmee', 'title' => (int) $child->self_user_id === (int) $request->user()->id ? 'سمّع لنفسك' : 'تسميع', 'quranFont' => true,
            'selfMode' => (int) $child->self_user_id === (int) $request->user()->id,
            'surah' => $surah, 'from' => $from, 'to' => $to, 'count' => $quran->ayatCount($surah), 'name' => $quran->name($surah),
            'parts' => $parts, 'multi' => $multi, 'queue' => $queue,
            // UPDATE-04 W7 «سمّع بصوتك»: the same parts, recorded and evaluated automatically on our server
            'voice' => config('asr.enabled') && \App\Services\Asr\VoiceTasmeeService::canRecord($request->user(), $child) ? [
                'items' => collect($parts)->map(fn ($p) => $p['s'].':'.$p['from'].'-'.$p['to'].':'.$p['kind'])->implode(','),
                'startUrl' => route('app.voice.start', $child), 'chunkUrl' => url('/app/'.$child->id.'/voice/__ID__/chunk'),
                'finishUrl' => url('/app/'.$child->id.'/voice/__ID__/finish'), 'statusUrl' => url('/app/'.$child->id.'/voice/__ID__/status'),
                'consent' => \App\Services\Asr\VoiceTasmeeService::consented($child), 'guardian' => \App\Policies\ChildPolicy::guardianLink($request->user(), $child) !== null,
                'consentUrl' => route('app.voice.consent', $child),
            ] : null,
            'segments' => $segments->map(fn ($s) => ['from' => $s->ayah_from, 'to' => $s->ayah_to, 'wf' => $s->word_from, 'wt' => $s->word_to])->values(),
            'cfg' => [
                'self' => (int) $child->self_user_id === (int) $request->user()->id, // UPDATE-03 W7/W4: text hidden per ayah
                'child' => $child->id, 'surah' => $surah, 'from' => $from, 'to' => $to, 'name' => $quran->name($surah),
                'blocks' => $blocks, 'parts' => $parts, 'multi' => $multi,
                'types' => ErrorType::where('active', true)->orderBy('sort')->get(['id', 'name_ar', 'cost', 'color'])->map(fn ($t) => ['id' => $t->id, 'n' => $t->name_ar, 'c' => (float) $t->cost, 'col' => $t->color])->values(),
                'grades' => GradeScale::orderByDesc('min_score')->get(['name_ar', 'min_score'])->map(fn ($g) => [$g->name_ar, (float) $g->min_score])->values(),
                'limit' => $limit, 'reasons' => self::REASONS,
                'saveUrl' => route('app.tasmee.store', $child), 'adjustUrl' => url('/app/recitations/__ID__/adjust'),
                'kind' => $parts[0]['kind'] ?? $request->input('kind', 'new'),
                'recording' => $recording?->id,
                'prefilled' => (bool) ($fromPlan || $request->query('surah')),
                'kinds' => Recitation::KINDS,
            ],
            'recordingUrl' => $recording?->signedUrl(),
            'prefilled' => $fromPlan || $request->query('surah'),
            // «سمّع اللي بعده»: the next plan item after this range
            'nextUrl' => ($nx = collect($queue)->first(fn ($x) => ! ($x['surah'] === $surah && $x['from'] === $from))) ? route('app.tasmee', [$child, 'surah' => $nx['surah'], 'from' => $nx['from'], 'to' => $nx['to'], 'kind' => $nx['kind']]) : null,
            'surahs' => collect($quran->surahs())->map(fn ($s) => ['n' => (int) $s['id'], 'name' => $s['name_ar'], 'ayat' => (int) $s['ayat_count']])->values(),
        ]);
    }

    private function guardianScreen(Request $request, Child $child, QuranRepo $quran)
    {
        $plan = app(PlanService::class)->today($child);
        $queue = array_values(array_filter(array_merge(
            $plan['new'] ? [$plan['new'] + ['kind' => 'new']] : [],
            array_map(fn ($x) => $x + ['kind' => 'near_review'], $plan['near']),
            array_map(fn ($x) => $x + ['kind' => 'far_review'], $plan['far']),
        )));
        $parts = self::parseItems((string) $request->query('items', ''), $quran)
            ?: ($queue ? [['s' => $queue[0]['surah'], 'from' => $queue[0]['from'], 'to' => $queue[0]['to'], 'kind' => $queue[0]['kind']]] : []);
        $canRecord = config('asr.enabled') && \App\Services\Asr\VoiceTasmeeService::canRecord($request->user(), $child);

        return view('app.tasmee-guardian', [
            'child' => $child, 'tab' => 'tasmee', 'title' => 'تسميع', 'queue' => $queue,
            'parts' => array_map(fn ($p) => $p + ['name' => $quran->name($p['s'])], $parts),
            'voice' => $canRecord && $parts ? [
                'items' => collect($parts)->map(fn ($p) => $p['s'].':'.$p['from'].'-'.$p['to'].':'.$p['kind'])->implode(','),
                'startUrl' => route('app.voice.start', $child), 'chunkUrl' => url('/app/'.$child->id.'/voice/__ID__/chunk'),
                'finishUrl' => url('/app/'.$child->id.'/voice/__ID__/finish'), 'statusUrl' => url('/app/'.$child->id.'/voice/__ID__/status'),
                'consent' => \App\Services\Asr\VoiceTasmeeService::consented($child), 'guardian' => \App\Policies\ChildPolicy::guardianLink($request->user(), $child) !== null,
                'consentUrl' => route('app.voice.consent', $child),
            ] : null,
            'canHome' => \App\Policies\ChildPolicy::guardianLink($request->user(), $child) !== null && \Illuminate\Support\Facades\Route::has('app.record'),
        ]);
    }

    /** ?items=114:1-6:new,67:1-5:near_review → validated parts (max 6; unknown kind → new). */
    public static function parseItems(string $q, QuranRepo $quran): array
    {
        $out = [];
        foreach (array_slice(array_filter(explode(',', $q)), 0, 6) as $it) {
            if (! preg_match('/^(\d{1,3}):(\d{1,3})-(\d{1,3})(?::([a-z_]+))?$/', trim($it), $m)) {
                continue;
            }
            [$s, $f, $t] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            if ($s < 1 || $s > 114 || $f < 1 || $t < $f || $t > $quran->ayatCount($s)) {
                continue;
            }
            $out[] = ['s' => $s, 'from' => $f, 'to' => $t, 'kind' => array_key_exists($m[4] ?? '', Recitation::KINDS) ? $m[4] : 'new'];
        }

        return $out;
    }

    /** The ayah blocks of one range (a split ayah = one block per part). */
    private function blocks(Child $child, int $surah, int $from, int $to, SegmentationService $seg): array
    {
        $ayat = DB::table('ayat')->where('surah_no', $surah)->whereBetween('ayah_no', [$from, $to])->orderBy('ayah_no')->get(['ayah_no', 'text_uthmani', 'text_offset']);
        $words = DB::table('ayah_words')->where('surah_no', $surah)->whereBetween('ayah_no', [$from, $to])->orderBy('ayah_no')->orderBy('word_no')->get(['ayah_no', 'word_no', 'text'])->groupBy('ayah_no');
        $splits = $seg->splitsFor($child, $surah);
        $blocks = [];
        foreach ($ayat as $a) {
            $text = $a->text_offset ? mb_substr($a->text_uthmani, $a->text_offset) : $a->text_uthmani;
            $w = ($words[$a->ayah_no] ?? collect())->pluck('text')->all();
            if (isset($splits[$a->ayah_no])) {
                $parts = SegmentBuilder::parts(count($w), $splits[$a->ayah_no]);
                foreach ($parts as $i => [$wf, $wt]) {
                    $blocks[] = ['a' => $a->ayah_no, 'wf' => $wf, 'wt' => $wt, 'part' => $i + 1, 'parts' => count($parts),
                        't' => implode(' ', array_slice($w, $wf - 1, $wt - $wf + 1)), 'w' => array_slice($w, $wf - 1, $wt - $wf + 1)];
                }
            } else {
                $blocks[] = ['a' => $a->ayah_no, 'wf' => 1, 'wt' => count($w), 'part' => 0, 'parts' => 0, 't' => $text, 'w' => $w];
            }
        }

        return $blocks;
    }

    /** A deterministic per-part UUID from the session UUID (idempotent offline replay of a combined session). */
    public static function partUuid(string $session, int $i): string
    {
        $h = md5($session.'#'.$i);

        return substr($h, 0, 8).'-'.substr($h, 8, 4).'-4'.substr($h, 13, 3).'-8'.substr($h, 17, 3).'-'.substr($h, 20, 12);
    }

    public function store(Request $request, Child $child, RecitationService $rec)
    {
        // UPDATE-04 W5: a combined session → one recitation per part (own kind, errors, score, segment strength), one response
        if (is_array($request->input('parts'))) {
            return $this->storeParts($request, $child, $rec);
        }
        $d = Form::normalize($request->all(), [], ['offline_uuid', 'notes', 'adjust_reason', 'adjust_note', 'recorded_at', 'kind']);
        $request->merge($d);
        $request->validate([
            'kind' => 'required|in:new,near_review,far_review,test', 'surah' => 'required|integer|min:1|max:114',
            'ayah_from' => 'required|integer|min:1', 'ayah_to' => 'required|integer|min:1', 'errors' => 'array|max:300',
            'errors.*.ayah' => 'required|integer', 'errors.*.word' => 'nullable|integer', 'errors.*.type_id' => 'required|integer',
            'final_score' => 'nullable|numeric|min:0|max:10', 'offline_uuid' => 'nullable|uuid', 'notes' => 'nullable|string|max:1000',
            'recorded_at' => 'nullable|date', 'adjust_reason' => 'nullable|string|max:60', 'adjust_note' => 'nullable|string|max:255',
            'recording_id' => 'nullable|integer', 'rating' => 'nullable|in:excellent,good,again',
        ]);
        $recording = $request->input('recording_id') ? HomeRecording::where('child_id', $child->id)->find($request->input('recording_id')) : null;
        $r = DB::transaction(function () use ($rec, $child, $request, $recording) {
            $r = $rec->record($child, $request->user(), $request->only(['kind', 'surah', 'ayah_from', 'word_from', 'ayah_to', 'word_to', 'errors', 'final_score',
                'adjust_reason', 'adjust_note', 'notes', 'recorded_at', 'offline_uuid', 'duration_sec', 'rating']) + ['source' => $recording ? 'audio_review' : ((int) $child->self_user_id === (int) $request->user()->id ? 'self' : 'halaqa')]);
            if ($recording && $recording->status === 'pending') {
                $recording->forceFill(['status' => 'reviewed', 'reviewed_recitation_id' => $r->id, 'reviewed_at' => now()])->save();
                foreach ($child->guardians as $g) {
                    $g->notify(new SimpleNotice('المحفظ راجع تسجيل '.$child->name.': '.Ar::num($r->final_score).' — '.$r->grade, route('app.map', $child)));
                }
            }

            return $r;
        });

        return response()->json(['id' => $r->id, 'auto' => $r->auto_score, 'final' => $r->final_score, 'grade' => $r->grade]);
    }

    private function storeParts(Request $request, Child $child, RecitationService $rec)
    {
        $request->merge(Form::normalize($request->all(), [], ['offline_uuid', 'notes', 'adjust_reason', 'adjust_note', 'recorded_at']));
        $request->validate([
            'parts' => 'required|array|min:1|max:6', 'parts.*.kind' => 'required|in:new,near_review,far_review,test',
            'parts.*.surah' => 'required|integer|min:1|max:114', 'parts.*.ayah_from' => 'required|integer|min:1', 'parts.*.ayah_to' => 'required|integer|min:1',
            'parts.*.word_from' => 'nullable|integer|min:1', 'parts.*.word_to' => 'nullable|integer|min:1',
            'parts.*.errors' => 'array|max:300', 'parts.*.errors.*.ayah' => 'required|integer', 'parts.*.errors.*.word' => 'nullable|integer',
            'parts.*.errors.*.type_id' => 'required|integer', 'parts.*.final_score' => 'nullable|numeric|min:0|max:10',
            'offline_uuid' => 'required|uuid', 'notes' => 'nullable|string|max:1000', 'recorded_at' => 'nullable|date',
            'adjust_reason' => 'nullable|string|max:60', 'adjust_note' => 'nullable|string|max:255', 'duration_sec' => 'nullable|integer|min:0',
        ]);
        $source = (int) $child->self_user_id === (int) $request->user()->id ? 'self' : 'halaqa';
        $items = DB::transaction(function () use ($request, $child, $rec, $source) {
            $out = [];
            foreach (array_values($request->input('parts')) as $i => $p) {
                $r = $rec->record($child, $request->user(), [
                    'kind' => $p['kind'], 'surah' => $p['surah'], 'ayah_from' => $p['ayah_from'], 'word_from' => $p['word_from'] ?? null,
                    'ayah_to' => $p['ayah_to'], 'word_to' => $p['word_to'] ?? null, 'errors' => $p['errors'] ?? [], 'final_score' => $p['final_score'] ?? null,
                    'adjust_reason' => $request->input('adjust_reason'), 'adjust_note' => $request->input('adjust_note'),
                    'notes' => trim(($request->input('notes') ?? '').' [تسميع مجمّع '.Ar::digits($i + 1).'/'.Ar::digits(count($request->input('parts'))).']'),
                    'recorded_at' => $request->input('recorded_at'), 'offline_uuid' => self::partUuid($request->input('offline_uuid'), $i), 'source' => $source,
                ]);
                $out[] = ['id' => $r->id, 'kind' => $r->kind, 'surah' => $r->surah_no, 'from' => $r->ayah_from, 'to' => $r->ayah_to,
                    'auto' => $r->auto_score, 'final' => $r->final_score, 'grade' => $r->grade, 'n' => $r->ayah_to - $r->ayah_from + 1];
            }

            return $out;
        });
        $n = array_sum(array_column($items, 'n')) ?: 1;
        $combined = round(array_sum(array_map(fn ($x) => $x['final'] * $x['n'], $items)) / $n, 2);

        return response()->json(['session' => true, 'items' => $items, 'combined' => $combined, 'grade' => GradeScale::gradeFor($combined)]);
    }

    public function adjust(Request $request, Recitation $recitation, RecitationService $rec)
    {
        $request->merge(Form::normalize($request->all(), [], ['reason', 'note']));
        $request->validate(['final_score' => 'required|numeric|min:0|max:10', 'reason' => 'nullable|string|max:60', 'note' => 'nullable|string|max:255']);
        $r = $rec->adjust($recitation, (float) $request->input('final_score'), $request->user(), $request->input('reason'), $request->input('note'));

        return response()->json(['id' => $r->id, 'auto' => $r->auto_score, 'final' => $r->final_score, 'grade' => $r->grade]);
    }
}
