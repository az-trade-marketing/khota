<?php

use App\Livewire\App\Tasmeeat;
use App\Models\Recitation;
use App\Models\VoiceTasmee;
use App\Services\Asr\VoiceTasmeeService;
use App\Services\Asr\WhisperRunner;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\World;

/** UPDATE-05 W3: «التسميعات» list + reviewer inbox; the recorder AND the reviewers notified; teacher OR guardian review. */
function w3voice($test, $w, $by): VoiceTasmee
{
    Storage::fake('local');
    $w->childA->forceFill(['prefs' => ['voice_consent' => true]])->save();
    app()->instance(WhisperRunner::class, new class extends WhisperRunner {
        public function transcribe(string $p): array
        {
            $t = 0;

            return ['words' => array_map(function ($x) use (&$t) { $t += 700; return ['text' => $x, 't0' => $t, 't1' => $t + 500]; }, explode(' ', 'قل أعوذ برب الناس إله الناس من شر الوسواس الخناس الذي يوسوس في صدور الناس من الجنة والناس')), 'duration_ms' => 20000, 'seconds' => 12];
        }
    });
    $id = $test->actingAs($by)->postJson(route('app.voice.start', $w->childA), ['items' => '114:1-6:new'])->json('id');
    $test->actingAs($by)->call('POST', route('app.voice.chunk', [$w->childA, $id]), [], [], [], ['HTTP_X_OFFSET' => '0', 'CONTENT_TYPE' => 'application/octet-stream', 'HTTP_ACCEPT' => 'application/json'], str_repeat('A', 3000));
    $test->actingAs($by)->postJson(route('app.voice.finish', [$w->childA, $id]))->assertOk();

    return VoiceTasmee::find($id);
}

test('recorder gets «نتيجة التسميع جاهزة», teacher + guardian get «محتاج مراجعة»; list, inbox, home tile and menu show it', function () {
    World::quran(true);
    $w = World::make();
    $this->withoutVite();
    $v = w3voice($this, $w, $w->parentA);
    expect($v->status)->toBe('done')
        ->and($w->parentA->notifications()->get()->filter(fn ($n) => str_contains($n->data['text'] ?? '', 'نتيجة التسميع جاهزة'))->count())->toBe(1)
        ->and($w->teacherA->notifications()->get()->filter(fn ($n) => str_contains($n->data['text'] ?? '', 'محتاج مراجعة'))->count())->toBe(1);
    expect(Tasmeeat::pendingCount($w->teacherA))->toBe(1)->and(Tasmeeat::pendingCount($w->parentA, $w->childA))->toBe(1);
    w4_fresh_redirector();
    $this->actingAs($w->teacherA)->get(route('tasmeeat.inbox'))->assertOk()->assertSee('جاهز للمراجعة')->assertSee('الناس');
    w4_fresh_redirector();
    $this->actingAs($w->parentA)->get(route('app.tasmeeat', $w->childA).'?f=all')->assertOk()->assertSee('🎙');
    w4_fresh_redirector();
    $this->actingAs($w->parentA)->get(route('app.plan', $w->childA))->assertSee('محتاج مراجعة (١)');
    // another family sees nothing
    expect(Tasmeeat::pendingCount($w->parentB))->toBe(0);
});

test('either the guardian or the teacher reviews; the other can still adjust (logged); «اعتمد التقييم»', function () {
    World::quran(true);
    $w = World::make();
    $this->withoutVite();
    $v = w3voice($this, $w, $w->parentA);
    $this->actingAs($w->parentA)->postJson(route('app.voice.review', [$w->childA, $v]), ['final' => 9])->assertOk();
    $this->actingAs($w->teacherA)->postJson(route('app.voice.review', [$w->childA, $v]), ['final' => 8.5])->assertOk();
    expect((float) Recitation::find($v->fresh()->recitation_ids[0])->final_score)->toBe(8.5)
        ->and(\Illuminate\Support\Facades\DB::table('activity_log')->where('description', 'automatic tasmee reviewed')->distinct()->count('causer_id'))->toBeGreaterThanOrEqual(2);
    w4_fresh_redirector();
    $this->actingAs($w->parentA)->get(route('app.voice.show', [$w->childA, $v]))->assertSee('اعتمد التقييم');
});

test('a failed analysis → «حاول تاني» re-queues it', function () {
    World::quran(true);
    $w = World::make();
    $v = w3voice($this, $w, $w->parentA);
    $v->forceFill(['status' => 'failed', 'error' => 'x'])->save();
    Queue::fake();
    Livewire\Livewire::actingAs($w->parentA)->test(Tasmeeat::class, ['child' => $w->childA])->call('retry', $v->id);
    expect($v->fresh()->status)->toBe('queued');
    Queue::assertPushed(App\Jobs\TranscribeVoice::class);
});
