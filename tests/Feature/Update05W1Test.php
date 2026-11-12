<?php

use App\Livewire\App\Plan;
use App\Services\Memory\RecitationService;
use App\Services\Plan\PlanMarks;
use App\Services\Plan\PlanService;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\World;

/** UPDATE-05 W1: a plan item is done ONLY by the user (button) or a tasmee that covers it — never by time / listening. */
function w1plan($w): array
{
    GroupContext::set($w->group->id);

    return app(PlanService::class)->today($w->childA);
}

test('time passing, listening and a tasmee of ANOTHER range never complete an item', function () {
    World::quran(true);
    $w = World::make();
    $plan = w1plan($w);
    expect($plan['new'])->not->toBeNull();
    // «listening»: the audio log only
    DB::table('listening_log')->insert(['child_id' => $w->childA->id, 'day' => today()->toDateString(), 'surah_no' => $plan['new']['surah'], 'ayah_from' => $plan['new']['from'], 'ayah_to' => $plan['new']['to'], 'repeats_completed' => 3, 'seconds_listened' => 900, 'created_at' => now(), 'updated_at' => now()]);
    $this->travel(3)->hours();
    // a «new» tasmee of a DIFFERENT range (the old rule: any recitation of that kind = done)
    app(RecitationService::class)->record($w->childA, $w->teacherA, ['kind' => 'new', 'surah' => 1, 'ayah_from' => 1, 'ayah_to' => 2, 'errors' => []]);
    $st = PlanMarks::state($w->childA, app(PlanService::class)->today($w->childA));
    expect($st['new']['done'])->toBeFalse();
    $this->withoutVite();
    $this->actingAs($w->parentA)->get(route('app.plan', $w->childA))->assertOk()->assertSee('علّمت إنها خلصت ✓');
});

test('«علّمت إنها خلصت ✓» marks it (who/how logged), «رجّع» undoes it; the ring counts only marked cards', function () {
    World::quran(true);
    $w = World::make();
    w1plan($w);
    $c = Livewire::actingAs($w->parentA)->test(Plan::class, ['child' => $w->childA]);
    $c->call('markDone', 'new');
    $m = DB::table('plan_marks')->where('child_id', $w->childA->id)->whereNull('undone_at')->first();
    expect($m->how)->toBe('button')->and($m->marked_by)->toBe($w->parentA->id)->and($m->kind)->toBe('new');
    expect(PlanMarks::state($w->childA, app(PlanService::class)->today($w->childA))['new']['done'])->toBeTrue();
    $c->assertSee('علّمها');
    $c->call('undoDone', 'new');
    expect(PlanMarks::state($w->childA, app(PlanService::class)->today($w->childA))['new']['done'])->toBeFalse()
        ->and(DB::table('activity_log')->where('log_name', 'plan')->count())->toBe(2);
    // a supervisor (read only) cannot mark
    Livewire::actingAs($w->supervisor)->test(Plan::class, ['child' => $w->childA])->call('markDone', 'new')->assertForbidden();
});

test('a tasmee that COVERS the item marks it (linked), provisional automatic ones too', function () {
    World::quran(true);
    $w = World::make();
    $plan = w1plan($w);
    $it = $plan['new'];
    $r = app(RecitationService::class)->record($w->childA, $w->teacherA, ['kind' => 'test', 'surah' => $it['surah'], 'ayah_from' => $it['from'], 'ayah_to' => $it['to'], 'errors' => []]);
    $m = DB::table('plan_marks')->where('child_id', $w->childA->id)->where('kind', 'new')->first();
    expect($m->how)->toBe('tasmee')->and($m->recitation_id)->toBe($r->id)
        ->and(PlanMarks::state($w->childA, app(PlanService::class)->today($w->childA))['new']['done'])->toBeTrue();
});

test('the kid marks it himself (confirm in the UI), and undoes it', function () {
    World::quran(true);
    $w = World::make();
    w1plan($w);
    session(['kid_child_id' => $w->childA->id]);
    Livewire::test(App\Livewire\Kid\Plan::class)->call('markDone', 'new');
    $m = DB::table('plan_marks')->where('child_id', $w->childA->id)->first();
    expect($m->marked_by)->toBeNull()->and($m->marked_role)->toBe('child');
    Livewire::test(App\Livewire\Kid\Plan::class)->call('undoDone', 'new');
    expect(DB::table('plan_marks')->where('child_id', $w->childA->id)->whereNull('undone_at')->count())->toBe(0);
});
