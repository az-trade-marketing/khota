<?php

use App\Models\Child;
use App\Models\Goal;
use App\Models\Segment;
use App\Services\Plan\PlanService;
use App\Services\Plan\ScheduleService;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Tests\Support\World;

/** UPDATE-09 «خُطى v2»: النهارده · the guided session's one answer · «الجدول» projection + day edits that re-flow. */
function u09World(): World
{
    World::quran(true);
    $w = World::make();
    GroupContext::set($w->group->id);
    $c = $w->familyChild;
    $c->forceFill(['plan_direction' => 'forward'])->save();
    $g = new Goal(['child_id' => $c->id, 'title' => 'الفاتحة', 'target_type' => 'surah_range', 'target' => ['from_surah' => 1, 'to_surah' => 1],
        'start_date' => today()->toDateString(), 'due_date' => today()->addMonth()->toDateString(), 'daily_ayat' => 3, 'status' => 'active']);
    $g->forceFill(['created_by' => $w->familyParent->id])->save();
    app(PlanService::class)->build(Child::find($c->id), now());

    return $w;
}

test('the schedule projects the same parts as the daily plan, day by day, and finishes the goal', function () {
    $w = u09World();
    $c = Child::find($w->familyChild->id);
    $s = app(ScheduleService::class);
    $p = $s->project($c);
    $d = fn ($i) => $p['days'][today()->addDays($i)->toDateString()]['new'];
    expect([$d(0)['s'], $d(0)['from'], $d(0)['to']])->toBe([1, 1, 3])
        ->and([$d(1)['from'], $d(1)['to']])->toBe([4, 6])
        ->and([$d(2)['from'], $d(2)['to']])->toBe([7, 7])
        ->and($p['finish'])->toBe(today()->addDays(2)->toDateString())
        ->and($d(3)['s'])->toBe(2);
    // the review line of a following day = the part before it (ربط)
    expect($p['days'][today()->addDay()->toDateString()]['review']['to'])->toBe(3);
});

test('editing a day re-flows the following days, never the memorised part; audited; past days are read-only', function () {
    $w = u09World();
    $c = Child::find($w->familyChild->id);
    $tomorrow = today()->addDay()->toDateString();
    $this->actingAs($w->familyParent)->postJson('/app/'.$c->id.'/schedule/day', ['day' => $tomorrow, 'action' => 'custom', 'to_ayah' => 7])
        ->assertOk()->assertJsonPath('row.new.to', 7);
    $p = app(ScheduleService::class)->project(Child::find($c->id));
    expect($p['days'][today()->addDays(2)->toDateString()]['new']['s'])->toBe(2)
        ->and($p['finish'])->toBe($tomorrow);
    // «خليه إجازة»: nothing that day, the part moves to the next day
    $r = $this->actingAs($w->familyParent)->postJson('/app/'.$c->id.'/schedule/day', ['day' => $tomorrow, 'action' => 'off'])->assertOk();
    $p = (new ScheduleService(app(\App\Services\Memory\SegmentationService::class), app(\App\Services\Quran\QuranRepo::class), app(PlanService::class)))->project(Child::find($c->id));
    expect($p['days'][$tomorrow]['new'])->toBeNull()->and($p['days'][$tomorrow]['review'])->toBeNull()
        ->and($p['days'][today()->addDays(2)->toDateString()]['new']['from'])->toBe(4);
    // undo restores exactly the state before (the «لحد آية ٧» edit)
    $this->actingAs($w->familyParent)->postJson('/app/'.$c->id.'/schedule/day', ['day' => $tomorrow, 'action' => 'restore', 'before' => $r->json('before')])->assertOk();
    expect(DB::table('schedule_days')->where('child_id', $c->id)->value('kind'))->toBe('custom');
    expect(DB::table('activity_log')->where('description', 'schedule day edited')->count())->toBe(3);
    $this->actingAs($w->familyParent)->postJson('/app/'.$c->id.'/schedule/day', ['day' => today()->subDay()->toDateString(), 'action' => 'off'])->assertStatus(422);
    // today's edit changes today's plan right away
    $this->actingAs($w->familyParent)->postJson('/app/'.$c->id.'/schedule/day', ['day' => today()->toDateString(), 'action' => 'review'])->assertOk();
    expect(app(PlanService::class)->today(Child::find($c->id))['new'])->toBeNull();
    // strangers cannot edit or see
    $this->actingAs($w->parentB)->postJson('/app/'.$c->id.'/schedule/day', ['day' => $tomorrow, 'action' => 'off'])->assertForbidden();
    $this->actingAs($w->parentB)->get('/app/'.$c->id.'/schedule')->assertForbidden();
});

test('an offline schedule edit arrives through /sync («sched») and is applied once', function () {
    $w = u09World();
    $c = $w->familyChild;
    $uuid = (string) \Illuminate\Support\Str::uuid();
    $body = ['device' => 'd1', 'items' => [['uuid' => $uuid, 'type' => 'sched', 'body' => ['child' => $c->id, 'day' => today()->addDays(3)->toDateString(), 'action' => 'off'], 'at' => now()->toIso8601String()]]];
    $this->actingAs($w->familyParent)->postJson('/sync', $body)->assertOk()->assertJsonPath('items.0.status', 'ok');
    $this->actingAs($w->familyParent)->postJson('/sync', $body)->assertOk();
    expect(DB::table('schedule_days')->where('child_id', $c->id)->count())->toBe(1)
        ->and(DB::table('schedule_days')->where('child_id', $c->id)->value('kind'))->toBe('off');
});

test('the result answer is a quality band on the same score: «يعيده بكرة» keeps the part for tomorrow; no adjust limit', function () {
    $w = u09World();
    $c = $w->familyChild;
    $err = DB::table('error_types')->orderBy('sort')->value('id');
    $post = fn (string $rating, array $errors = []) => $this->actingAs($w->familyParent)->postJson('/app/'.$c->id.'/tasmee', ['kind' => 'new', 'surah' => 1, 'ayah_from' => 1, 'ayah_to' => 3,
        'errors' => $errors, 'rating' => $rating, 'offline_uuid' => (string) \Illuminate\Support\Str::uuid()]);
    // 0 marks, «يعيده بكرة» (delta 5 > the 2-point limit — allowed: it is the guardian's own answer)
    $post('again')->assertOk()->assertJsonPath('final', 5);
    expect(Segment::where('child_id', $c->id)->where('surah_no', 1)->where('ayah_from', 1)->value('status'))->not->toBe('memorised');
    $tomorrow = app(PlanService::class)->build(Child::find($c->id), now()->addDay(), false)['new'];
    expect([$tomorrow['surah'], $tomorrow['from']])->toBe([1, 1]);
    // one marked word + «كويس» → 8.75 cap; «ممتاز» → at least 9
    $post('good', [['ayah' => 2, 'word' => 1, 'type_id' => $err]])->assertOk()->assertJsonPath('final', 8.75);
    $post('excellent', [['ayah' => 2, 'word' => 1, 'type_id' => $err], ['ayah' => 3, 'word' => 1, 'type_id' => $err]])->assertOk()->assertJsonPath('final', 9);
    // memorised at segment level (al-Fatiha = one segment) → tomorrow moves on to the next surah
    expect(app(PlanService::class)->build(Child::find($c->id), now()->addDay(), false)['new']['surah'])->toBe(2);
});

test('the v2 screens: home → «النهارده», session on the Mushaf page, schedule, more, week PDF; old URLs still work', function () {
    $w = u09World();
    $c = $w->familyChild;
    $this->actingAs($w->familyParent)->get('/')->assertRedirect('/today');
    $this->actingAs($w->familyParent)->get('/today')->assertRedirect('/app/'.$c->id.'/today');
    $this->actingAs($w->familyParent)->get('/app/'.$c->id.'/today')->assertOk()->assertSee('ابدأ')->assertSee('١. اسمع')->assertSee('data-tab="schedule"', false);
    $this->actingAs($w->familyParent)->get('/app/'.$c->id.'/session')->assertOk()->assertSee('data-w="1:1"', false)->assertSee('خلّص التسميع')->assertSee('تمام، احفظ');
    $this->actingAs($w->familyParent)->get('/app/'.$c->id.'/schedule')->assertOk()->assertSee('جدول')->assertSee('احفظ التعديل');
    $this->actingAs($w->familyParent)->get('/more')->assertOk()->assertSee('خريطة السور')->assertSee('التسميعات');
    $this->actingAs($w->familyParent)->get('/app/'.$c->id.'/schedule.pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    foreach (['/app/'.$c->id, '/app/'.$c->id.'/plan', '/app/'.$c->id.'/tasmee', '/app/'.$c->id.'/evaluation'] as $old) {
        $this->actingAs($w->familyParent)->get($old)->assertOk();
    }
    // a teacher with a sub-group: the list of small hero rows
    $c2 = Child::create(['name' => 'زياد', 'birth_date' => now()->subYears(9), 'halaqa_id' => $w->halaqaA->id]);
    $this->actingAs($w->teacherA)->get('/today')->assertOk()->assertSee('data-hero-row', false)->assertSee('زياد');
    $this->actingAs($w->parentB)->get('/app/'.$c->id.'/today')->assertForbidden();
});

test('W5: audio-cache cap evicts the least recently used tracks (mp3 + json together) to 90 % of the cap', function () {
    $dir = sys_get_temp_dir().'/khota-cap-'.uniqid();
    mkdir($dir);
    foreach (range(1, 5) as $i) {
        file_put_contents("$dir/t$i.mp3", str_repeat('x', 1000));
        file_put_contents("$dir/t$i.json", '{}');
        touch("$dir/t$i.mp3", time() - (10 - $i) * 3600); // t1 = oldest
    }
    file_put_contents("$dir/silence-100.mp3", str_repeat('x', 1000));
    expect(\App\Services\Audio\RangeTrack::enforceCap(5000, $dir))->toBe(1)
        ->and(file_exists("$dir/t1.mp3"))->toBeFalse()->and(file_exists("$dir/t1.json"))->toBeFalse()
        ->and(file_exists("$dir/t5.mp3"))->toBeTrue()->and(file_exists("$dir/silence-100.mp3"))->toBeTrue();
    expect(\App\Services\Audio\RangeTrack::enforceCap(100000, $dir))->toBe(0);
    array_map('unlink', glob("$dir/*"));
    rmdir($dir);
});

test('W5: sizes before a download (endpoint) and on the owner usage page', function () {
    $w = u09World();
    $rid = DB::table('reciters')->insertGetId(['slug' => 'test-r', 'name_ar' => 'قارئ', 'style' => 'murattal', 'is_default' => true, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('audio_sizes')->insert([['reciter_id' => $rid, 'quality' => 'low', 'scope' => 'juz', 'scope_no' => 30, 'files' => 564, 'bytes' => 12000000],
        ['reciter_id' => $rid, 'quality' => 'std', 'scope' => 'juz', 'scope_no' => 30, 'files' => 564, 'bytes' => 24000000]]);
    \Illuminate\Support\Facades\Cache::forget('audio-sizes:v1');
    $this->getJson('/audio-sizes?j=30')->assertOk()->assertJsonPath('def', 'test-r')->assertJsonPath('sizes.test-r', [12000000, 24000000]);
    expect(\App\Services\Audio\AudioSizes::mb(24000000))->toBe('٢٣ م.ب');
    GroupContext::set(null);
    $this->actingAs($w->owner)->get('/admin/usage')->assertOk()->assertSee('مساحة التلاوات لكل قارئ')->assertSee('كاش التلاوة المتصلة');
});
