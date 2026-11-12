<?php

use App\Models\Recitation;
use App\Models\Segment;
use App\Models\VoiceTasmee;
use App\Services\Asr\VoiceTasmeeService;
use App\Services\Asr\WhisperRunner;
use App\Services\Individual\IndividualAccount;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\World;

/** UPDATE-04 W7 automatic tasmee: upload → ASR (faked here; the real model is measured by khota:asr-eval) → provisional → review. */
function w7fake(array $words, int $durMs = 30000): void
{
    app()->instance(WhisperRunner::class, new class($words, $durMs) extends WhisperRunner {
        public function __construct(private array $w, private int $d) {}

        public function transcribe(string $audioPath): array
        {
            $t = 0;
            $out = [];
            foreach ($this->w as $x) {
                $out[] = ['text' => $x, 't0' => $t + 200, 't1' => $t + 600];
                $t += 700;
            }

            return ['words' => $out, 'duration_ms' => $this->d, 'seconds' => $this->d / 1000 * 0.85];
        }
    });
}

function w7upload($test, $u, $child, string $items = '114:1-6:new'): int
{
    $id = $test->actingAs($u)->postJson(route('app.voice.start', $child), ['items' => $items, 'mime' => 'audio/webm'])->assertOk()->json('id');
    $blob = str_repeat('A', 3000);
    // resumable: a wrong offset answers with the server size, the client continues from there
    $test->actingAs($u)->call('POST', route('app.voice.chunk', [$child, $id]), [], [], [], ['HTTP_X_OFFSET' => '0', 'CONTENT_TYPE' => 'application/octet-stream', 'HTTP_ACCEPT' => 'application/json'], substr($blob, 0, 2000))->assertOk()->assertJson(['size' => 2000]);
    $test->actingAs($u)->call('POST', route('app.voice.chunk', [$child, $id]), [], [], [], ['HTTP_X_OFFSET' => '0', 'CONTENT_TYPE' => 'application/octet-stream', 'HTTP_ACCEPT' => 'application/json'], 'zzz')->assertOk()->assertJson(['size' => 2000]);
    $test->actingAs($u)->call('POST', route('app.voice.chunk', [$child, $id]), [], [], [], ['HTTP_X_OFFSET' => '2000', 'CONTENT_TYPE' => 'application/octet-stream', 'HTTP_ACCEPT' => 'application/json'], substr($blob, 2000))->assertOk()->assertJson(['size' => 3000]);
    $test->actingAs($u)->postJson(route('app.voice.finish', [$child, $id]))->assertOk(); // sync queue in tests → processed now

    return $id;
}

const W7_NAS = 'قل أعوذ برب الناس ملك الناس إله الناس من شر الوسواس الخناس الذي يوسوس في صدور الناس من الجنة والناس';

test('children need the guardian consent; the guardian gives it (audited); an adult\'s own record needs none', function () {
    World::quran(true);
    $w = World::make();
    $this->withoutVite();
    Storage::fake('local');
    $this->actingAs($w->teacherA)->postJson(route('app.voice.start', $w->childA), ['items' => '114:1-6:new'])->assertStatus(422);
    $this->actingAs($w->parentA)->post(route('app.voice.consent', $w->childA), ['on' => 1])->assertRedirect();
    expect($w->childA->fresh()->prefs['voice_consent'])->toBeTrue();
    $this->actingAs($w->teacherA)->postJson(route('app.voice.start', $w->childA), ['items' => '114:1-6:new'])->assertOk();
    $this->actingAs($w->teacherA)->post(route('app.voice.consent', $w->childA), ['on' => 1])->assertForbidden(); // only a guardian decides
    GroupContext::reset();
    $self = app(IndividualAccount::class)->enableSelf($w->parentB, ['gender' => 'boy']);
    $this->actingAs($w->parentB)->postJson(route('app.voice.start', $self), ['items' => '114:1-6:new'])->assertOk();
});

test('record → automatic evaluation: one omission run = one «نسيان» → provisional «آلي» recitation 9, reviewer notified', function () {
    World::quran(true);
    $w = World::make();
    $this->withoutVite();
    Storage::fake('local');
    $w->childA->forceFill(['prefs' => ['voice_consent' => true]])->save();
    w7fake(explode(' ', str_replace('ملك الناس ', '', W7_NAS)));  // «ملك الناس» skipped
    $id = w7upload($this, $w->teacherA, $w->childA);
    $v = VoiceTasmee::find($id);
    expect($v->status)->toBe('done')->and($v->proposed_score)->toBe(9.0)->and(count($v->recitation_ids))->toBe(1);
    $r = Recitation::find($v->recitation_ids[0]);
    expect($r->source)->toBe('auto')->and((float) $r->auto_score)->toBe(9.0)->and($r->errors()->count())->toBe(1)
        ->and($r->errors()->first()->ayah_no)->toBe(2)
        ->and(DB::table('segment_reviews')->where('recitation_id', $r->id)->count())->toBeGreaterThan(0); // counts immediately (provisional)
    expect($w->parentA->notifications()->where('data', 'like', '%voice%')->count())->toBe(1); // the guardian reviews (teacher recorded)
    $this->actingAs($w->parentA)->get(route('app.voice.show', [$w->childA, $id]))->assertOk()->assertSee('التسميع الآلي');
});

test('low confidence → «محتاج مراجعة» with NO score; the reviewer marks it and the recitation is written then', function () {
    World::quran(true);
    $w = World::make();
    $this->withoutVite();
    Storage::fake('local');
    $w->childA->forceFill(['prefs' => ['voice_consent' => true]])->save();
    w7fake(['السلام', 'عليكم']);
    $id = w7upload($this, $w->parentA, $w->childA);
    $v = VoiceTasmee::find($id);
    expect($v->status)->toBe('needs_review')->and($v->proposed_score)->toBeNull()->and($v->recitation_ids)->toBeNull()
        ->and(Recitation::where('child_id', $w->childA->id)->where('source', 'auto')->count())->toBe(0);
    // the teacher listens and marks every word correct except one forgotten
    $verdicts = array_fill(0, 20, 'ok');
    $verdicts[5] = 'missed';
    $this->actingAs($w->teacherA)->postJson(route('app.voice.review', [$w->childA, $id]), ['verdicts' => $verdicts])->assertOk();
    $v->refresh();
    expect($v->status)->toBe('reviewed')->and(count($v->recitation_ids))->toBe(1)
        ->and((float) Recitation::find($v->recitation_ids[0])->final_score)->toBe(9.0);
});

test('human review: toggle a verdict + tajweed + free final score → errors replaced, memory model REPLAYED, audited', function () {
    World::quran(true);
    $w = World::make();
    $this->withoutVite();
    Storage::fake('local');
    $w->childA->forceFill(['prefs' => ['voice_consent' => true]])->save();
    w7fake(explode(' ', str_replace('ملك الناس ', '', W7_NAS)));
    $id = w7upload($this, $w->teacherA, $w->childA);
    $v = VoiceTasmee::find($id);
    $r = Recitation::find($v->recitation_ids[0]);
    $segId = DB::table('segment_reviews')->where('recitation_id', $r->id)->value('segment_id');
    $stabBefore = (float) Segment::find($segId)->stability_days;
    // the ASR was wrong: «ملك الناس» WAS recited → ok; plus one «لحن خفي» (0.25) on word 1; final left automatic
    $lahn = DB::table('error_types')->where('name_ar', 'لحن خفي')->value('id');
    $this->actingAs($w->parentA)->postJson(route('app.voice.review', [$w->childA, $id]), ['verdicts' => ['4' => 'ok', '5' => 'ok'], 'tajweed' => [['i' => 0, 'type_id' => $lahn]]])->assertOk();
    $r->refresh();
    expect((float) $r->auto_score)->toBe(9.75)->and((float) $r->final_score)->toBe(9.75)->and($r->errors()->count())->toBe(1)
        ->and((float) DB::table('segment_reviews')->where('recitation_id', $r->id)->where('segment_id', $segId)->value('score_used'))->toBe(9.75)
        ->and((float) Segment::find($segId)->last_quality)->toBe(0.975); // the memory model replayed from the corrected score
    // free final score
    $this->actingAs($w->parentA)->postJson(route('app.voice.review', [$w->childA, $id]), ['verdicts' => ['4' => 'ok', '5' => 'ok'], 'final' => 7])->assertOk();
    expect((float) $r->fresh()->final_score)->toBe(7.0)
        ->and(DB::table('activity_log')->where('description', 'automatic tasmee reviewed')->count())->toBeGreaterThanOrEqual(2);
    // another family → no access
    $this->actingAs($w->parentB)->postJson(route('app.voice.review', [$w->childA, $id]), ['verdicts' => []])->assertStatus(403);
    $this->actingAs($w->parentB)->get(route('app.voice.show', [$w->childA, $id]))->assertStatus(403);
});

test('retention: audio deleted after N days, transcript + verdicts kept; per-group daily quota', function () {
    World::quran(true);
    $w = World::make();
    $this->withoutVite();
    Storage::fake('local');
    $w->childA->forceFill(['prefs' => ['voice_consent' => true]])->save();
    w7fake(explode(' ', W7_NAS));
    $id = w7upload($this, $w->teacherA, $w->childA);
    $v = VoiceTasmee::find($id);
    Storage::disk('local')->assertExists($v->audio_path);
    $v->forceFill(['created_at' => now()->subDays(31)])->save();
    expect(VoiceTasmeeService::prune())->toBe(1);
    Storage::disk('local')->assertMissing($v->audio_path);
    expect($v->fresh()->audio_deleted_at)->not->toBeNull()->and($v->fresh()->alignment['words'])->not->toBeEmpty();
    // quota: 60 min used today → refused with a clear message
    VoiceTasmee::where('id', $id)->update(['created_at' => now(), 'duration_ms' => 3600000]);
    $id2 = $this->actingAs($w->teacherA)->postJson(route('app.voice.start', $w->childA), ['items' => '114:1-6:new'])->json('id');
    $this->actingAs($w->teacherA)->call('POST', route('app.voice.chunk', [$w->childA, $id2]), [], [], [], ['HTTP_X_OFFSET' => '0', 'CONTENT_TYPE' => 'application/octet-stream', 'HTTP_ACCEPT' => 'application/json'], str_repeat('B', 2500));
    $this->actingAs($w->teacherA)->postJson(route('app.voice.finish', [$w->childA, $id2]))->assertStatus(422);
});
