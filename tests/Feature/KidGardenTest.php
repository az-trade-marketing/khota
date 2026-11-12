<?php

use App\Models\ListeningTask;
use App\Services\Kid\Garden;
use App\Services\Memory\RecitationService;
use Database\Seeders\BadgeSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\World;

test('kid PIN session sees garden, plan and mushaf; first surah badge; never peers', function () {
    World::quran();
    $w = World::make();
    (new BadgeSeeder)->run();
    $this->withoutVite();
    app(RecitationService::class)->record($w->childA, $w->teacherA, ['kind' => 'new', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'errors' => []]);
    expect(DB::table('child_badges')->where('child_id', $w->childA->id)->count())->toBe(1);   // أول سورة (listener)
    $w->childA->forceFill(['child_pin_hash' => Hash::make('4829')])->save();
    $this->post('/kid', ['code' => $w->childA->code, 'pin' => '4829']);
    $this->get('/kid/home/garden')->assertOk()->assertSee('بستان')->assertSee('الناس')->assertSee('أول سورة')->assertDontSee('أعلى من')->assertDontSee('زملائه');
    $this->get('/kid/home/plan')->assertOk();
    $this->get('/kid/home/mushaf?surah=114')->assertOk()->assertSee('سورة الناس')->assertDontSee('سمّع من')->assertDontSee('/tasmee'); // no tasmee action for the child («سمّع لنفسك» may appear in «ما الجديد»)
    $this->get("/app/{$w->childA->id}/evaluation")->assertRedirect('/login');
});

test('streak counts consecutive working days with activity', function () {
    World::quran();
    $w = World::make();
    Carbon::setTestNow('2026-11-11 18:00'); // Wednesday; halaqa A days Sat/Mon/Wed
    $rec = app(RecitationService::class);
    foreach (['2026-11-07', '2026-11-09', '2026-11-11'] as $d) {
        $rec->record($w->childA, $w->teacherA, ['kind' => 'far_review', 'surah' => 112, 'ayah_from' => 1, 'ayah_to' => 4, 'errors' => [], 'recorded_at' => "$d 16:00"]);
    }
    expect(app(Garden::class)->streak($w->childA))->toBe(3);
    Carbon::setTestNow();
});

test('listening log counts completed repeats and completes a task', function () {
    World::quran();
    $w = World::make();
    $t = ListeningTask::create(['child_id' => $w->childA->id, 'set_by' => $w->parentA->id, 'surah_no' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'repeat_each' => 2, 'repeat_range' => 2]);
    $this->actingAs($w->parentA)->postJson('/audio-log', ['child' => $w->childA->id, 'surah' => 114, 'from' => 1, 'to' => 6, 'repeats' => 1, 'seconds' => 60, 'task' => $t->id])->assertNoContent();
    expect($t->fresh()->completed_at)->toBeNull();
    $this->actingAs($w->parentA)->postJson('/audio-log', ['child' => $w->childA->id, 'surah' => 114, 'from' => 1, 'to' => 6, 'repeats' => 1, 'seconds' => 60, 'task' => $t->id]);
    expect($t->fresh()->completed_at)->not->toBeNull()->and(DB::table('listening_log')->value('repeats_completed'))->toBe(2);
    // another family cannot log for this child
    $this->actingAs($w->parentB)->postJson('/audio-log', ['child' => $w->childA->id, 'surah' => 114, 'from' => 1, 'to' => 6, 'repeats' => 5, 'seconds' => 60]);
    expect(DB::table('listening_log')->value('repeats_completed'))->toBe(2);
});
