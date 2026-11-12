<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\ErrorType;
use App\Models\GradeScale;
use App\Models\Recitation;
use App\Models\VoiceTasmee;
use App\Policies\ChildPolicy;
use App\Services\Asr\VoiceTasmeeService;
use App\Services\Quran\QuranRepo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** UPDATE-04 W7 «سمّع بصوتك»: resumable upload → «asr» queue → review screen (play, tap a word = jump, toggle, tajweed, score). */
class VoiceController extends Controller
{
    private function own(Child $child, VoiceTasmee $voice): VoiceTasmee
    {
        abort_unless((int) $voice->child_id === (int) $child->id, 404);

        return $voice;
    }

    public function start(Request $r, Child $child, VoiceTasmeeService $svc, QuranRepo $quran)
    {
        $items = TasmeeController::parseItems((string) $r->input('items', ''), $quran);
        abort_if(! $items, 422, 'المدى مش صحيح');
        $v = $svc->start($child, $r->user(), $items, (string) $r->input('mime', 'audio/webm'));

        return response()->json(['id' => $v->id, 'size' => 0]);
    }

    public function chunk(Request $r, Child $child, VoiceTasmee $voice, VoiceTasmeeService $svc)
    {
        $this->own($child, $voice);
        abort_unless((int) $voice->user_id === (int) $r->user()->id, 403);
        $size = $svc->append($voice, (int) $r->header('X-Offset', '0'), (string) $r->getContent());

        return response()->json(['size' => $size]);
    }

    public function finish(Request $r, Child $child, VoiceTasmee $voice, VoiceTasmeeService $svc)
    {
        $this->own($child, $voice);
        abort_unless((int) $voice->user_id === (int) $r->user()->id, 403);
        $svc->finish($voice);

        return response()->json(['status' => $voice->fresh()->status, 'url' => route('app.voice.show', [$child, $voice])]);
    }

    public function status(Child $child, VoiceTasmee $voice)
    {
        $v = $this->own($child, $voice);

        return response()->json(['status' => $v->status, 'label' => VoiceTasmee::STATUS[$v->status] ?? $v->status, 'proposed' => $v->proposed_score,
            'confidence' => $v->confidence, 'url' => route('app.voice.show', [$child, $v]),
            'ahead' => in_array($v->status, ['queued'], true) ? VoiceTasmee::where('status', 'queued')->where('id', '<', $v->id)->count() : 0]);
    }

    public function show(Request $r, Child $child, VoiceTasmee $voice, QuranRepo $quran)
    {
        $v = $this->own($child, $voice);
        abort_unless(VoiceTasmeeService::canReview($r->user(), $child) || (int) $v->user_id === (int) $r->user()->id, 403);
        $exp = VoiceTasmeeService::expected($v->items);
        $words = $v->alignment['words'] ?? [];
        $recs = Recitation::whereIn('id', $v->recitation_ids ?? [])->get();
        $n = $recs->sum(fn ($x) => $x->ayah_to - $x->ayah_from + 1) ?: 1;

        return view('app.voice', [
            'child' => $child, 'v' => $v, 'tab' => 'tasmee', 'title' => 'التسميع الآلي', 'quranFont' => true,
            'canReview' => VoiceTasmeeService::canReview($r->user(), $child),
            'cfg' => [
                'id' => $v->id, 'status' => $v->status, 'audio' => $v->audioUrl(), 'saveUrl' => route('app.voice.review', [$child, $v]),
                'statusUrl' => route('app.voice.status', [$child, $v]),
                'words' => array_map(fn ($e, $i) => ['i' => $i, 'pi' => $e['pi'], 'a' => $e['a'], 't' => $e['text'], 'v' => $words[$i]['v'] ?? 'ok',
                    'h' => $words[$i]['heard'] ?? '', 't0' => $words[$i]['t0'] ?? null, 'hes' => isset(($v->alignment['hes'] ?? [])[$i]) || isset(($v->alignment['hes'] ?? [])[(string) $i])], $exp, array_keys($exp)),
                'parts' => array_map(fn ($p) => $p + ['name' => $quran->name($p['s'])], $v->items),
                'tajweed' => $v->alignment['tajweed'] ?? [],
                'types' => ErrorType::where('active', true)->whereNotIn('name_ar', ['نسيان', 'تردد'])->orderBy('sort')->get(['id', 'name_ar', 'cost', 'color'])
                    ->map(fn ($t) => ['id' => $t->id, 'n' => $t->name_ar, 'c' => (float) $t->cost, 'col' => $t->color])->values(),
                'proposed' => $v->proposed_score, 'confidence' => $v->confidence,
                'final' => $recs->isNotEmpty() ? round($recs->sum(fn ($x) => (float) $x->final_score * ($x->ayah_to - $x->ayah_from + 1)) / $n, 2) : null,
                'grades' => GradeScale::orderByDesc('min_score')->get(['name_ar', 'min_score'])->map(fn ($g) => [$g->name_ar, (float) $g->min_score])->values(),
                'costs' => ['forget' => (float) (ErrorType::find(VoiceTasmeeService::typeIds()['forget'])?->cost ?? 1), 'hesitate' => (float) (ErrorType::find(VoiceTasmeeService::typeIds()['hesitate'])?->cost ?? 0.5)],
            ],
        ]);
    }

    public function review(Request $r, Child $child, VoiceTasmee $voice, VoiceTasmeeService $svc)
    {
        $v = $this->own($child, $voice);
        $d = $r->validate(['verdicts' => 'array', 'verdicts.*' => 'in:ok,missed,wrong,hesitate', 'tajweed' => 'array|max:200',
            'tajweed.*.i' => 'required|integer|min:0', 'tajweed.*.type_id' => 'required|integer', 'final' => 'nullable|numeric|min:0|max:10']);
        $v = $svc->review($v, $r->user(), $d['verdicts'] ?? [], $d['tajweed'] ?? [], isset($d['final']) ? (float) $d['final'] : null);

        return response()->json(['status' => $v->status, 'ids' => $v->recitation_ids]);
    }

    /** Guardian's consent for the child's voice recordings (UPDATE-04 W7 privacy). */
    public function consent(Request $r, Child $child)
    {
        abort_unless(ChildPolicy::guardianLink($r->user(), $child) !== null, 403);
        $on = $r->boolean('on');
        $child->forceFill(['prefs' => array_merge($child->prefs ?? [], ['voice_consent' => $on])])->saveQuietly();
        activity('voice')->causedBy($r->user())->performedOn($child)->withProperties(['consent' => $on])->log('voice consent '.($on ? 'given' : 'withdrawn'));

        return $r->expectsJson() ? response()->json(['on' => $on]) : back();
    }

    public function audio(Request $r, VoiceTasmee $voice)
    {
        $u = $r->user();
        abort_unless($u && ($u->can('view', $voice->child) || (int) $voice->user_id === (int) $u->id), 403);
        abort_unless($voice->audio_path && ! $voice->audio_deleted_at && Storage::disk('local')->exists($voice->audio_path), 404);

        return response()->file(Storage::disk('local')->path($voice->audio_path), [
            'Content-Type' => $voice->mime ?: 'audio/webm', 'Cache-Control' => 'private, max-age=3600', 'X-Robots-Tag' => 'noindex']);
    }
}
