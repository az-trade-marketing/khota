<?php

use App\Livewire\App\PlanSetup;
use App\Livewire\App\SplitSimple;
use App\Models\Child;
use App\Models\Goal;
use App\Services\Memory\SegmentationService;
use App\Support\GroupContext;
use Livewire\Livewire;
use Tests\Support\World;

/** UPDATE-07 W4 «قسّم السورة»: daily amount → live preview → save; memorised parts never change; manual cuts locked too. */
test('preview + save re-split only the not-memorised part; the goal pace follows', function () {
    World::quran(true);
    $w = World::make();
    GroupContext::set($w->group->id);
    $svc = app(SegmentationService::class);
    $c = Child::find($w->childA->id);
    $first = $svc->segments($c, 67)->first(); // al-Mulk: first segment memorised (with its strength)
    $first->forceFill(['status' => 'memorised', 'memorised_at' => now()->subDays(3), 'stability_days' => 9.0, 'last_quality' => 0.9, 'last_reviewed_at' => now()->subDay()])->save();
    [$kf, $kt] = [$first->ayah_from, $first->ayah_to];
    Livewire::actingAs($w->parentA)->test(PlanSetup::class, ['child' => $c])->set('what', 'juz29')->set('pace', 5)->call('save');
    $this->actingAs($w->parentA)->get('/app/'.$c->id.'/split-simple/67')->assertOk()->assertSee('قسّم سورة الملك')->assertSee('مش هيتغير')->assertSee('تمام، احفظ التقسيم');
    Livewire::actingAs($w->parentA)->test(SplitSimple::class, ['child' => $c, 'surah' => 67])->assertSet('n', 5)
        ->call('step', -1)->call('step', -1)->assertSet('n', 3)->assertSee('آية')->call('save')->assertRedirect('/app/'.$c->id.'/plan');
    $segs = $svc->segments(Child::find($c->id), 67);
    $kept = $segs->first(fn ($s) => $s->ayah_from === $kf);
    expect($kept->ayah_to)->toBe($kt)->and($kept->status)->toBe('memorised')->and((float) $kept->stability_days)->toBe(9.0)
        ->and($segs->filter(fn ($s) => $s->status === 'none')->max(fn ($s) => $s->ayah_to - $s->ayah_from + 1))->toBeLessThanOrEqual(3)
        ->and(Goal::where('child_id', $c->id)->where('status', 'active')->value('daily_ayat'))->toBe(3);
});

test('«قسّم بإيدك»: ✂ between ayat in the free part only; strangers blocked', function () {
    World::quran(true);
    $w = World::make();
    GroupContext::set($w->group->id);
    $svc = app(SegmentationService::class);
    $c = Child::find($w->childA->id);
    $svc->segments($c, 67)->first()->forceFill(['status' => 'memorised', 'memorised_at' => now(), 'stability_days' => 3])->save();
    $kt = $svc->segments($c, 67)->first()->ayah_to;
    Livewire::actingAs($w->parentA)->test(SplitSimple::class, ['child' => $c, 'surah' => 67])->call('openCuts')->assertSet('cutMode', true)
        ->set('cuts', [])->call('toggleCut', 20)->call('toggleCut', 2)->call('save'); // 2 is inside the memorised segment → ignored
    $starts = \App\Models\SegmentPlan::where('child_id', $c->id)->where('surah_no', 67)->value('manual_starts');
    expect($starts)->toContain(1)->toContain($kt + 1)->toContain(20)->not->toContain(2);
    $this->actingAs($w->parentB)->get('/app/'.$c->id.'/split-simple/67')->assertForbidden();
});
