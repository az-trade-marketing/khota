<?php

use App\Livewire\App\PlanSetup;
use App\Models\Child;
use App\Models\Goal;
use App\Services\Memory\SegmentationService;
use App\Services\Plan\PlanService;
use App\Support\GroupContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\World;

/** UPDATE-07 W3 «خطة الحفظ»: one screen, 3 questions; pace → daily amount + split; chosen days → the other days review only. */
test('a guardian sets juz 29 at 5 a day on 5 days: goal, days, weighted split of the not-memorised part, plan', function () {
    World::quran(true);
    $w = World::make();
    GroupContext::set($w->group->id);
    $this->actingAs($w->parentA)->get('/app/'.$w->childA->id.'/plan-setup')->assertOk()->assertSee('يحفظ إيه؟')->assertSee('ابدأ الخطة');
    Livewire::actingAs($w->parentA)->test(PlanSetup::class, ['child' => $w->childA])
        ->set('what', 'juz29')->set('pace', 5)->set('days', [6, 0, 1, 2, 3])->call('save')->assertRedirect('/app/'.$w->childA->id.'/today');
    $g = Goal::where('child_id', $w->childA->id)->where('status', 'active')->first();
    expect($g->target_type)->toBe('juz')->and($g->target['juz'])->toBe(29)->and($g->daily_ayat)->toBe(5)
        ->and(Child::find($w->childA->id)->prefs['plan_days'])->toBe([6, 0, 1, 2, 3])
        ->and($g->due_date->gt(now()))->toBeTrue();
    // al-Mulk (30 ayat) is now split by the daily amount (≤ 5 ayat a day, weighted by length)
    $segs = app(SegmentationService::class)->segments(Child::find($w->childA->id), 67);
    expect($segs->count())->toBeGreaterThanOrEqual(6)->and($segs->max(fn ($s) => $s->ayah_to - $s->ayah_from + 1))->toBeLessThanOrEqual(5);
    expect(DB::table('activity_log')->where('description', 'goal set')->count())->toBe(1);
    // a Thursday (not chosen) = review only
    $thu = Carbon::parse('next thursday');
    $p = app(PlanService::class)->build(Child::find($w->childA->id), $thu, false);
    expect($p['review_only'])->toBeTrue()->and($p['new'])->toBeNull();
    $sat = Carbon::parse('next saturday');
    expect(app(PlanService::class)->build(Child::find($w->childA->id), $sat, false)['new'])->not->toBeNull();
});

test('editing opens pre-filled and updates the SAME goal; a teacher plans several children at once; strangers are blocked', function () {
    World::quran(true);
    $w = World::make();
    GroupContext::set($w->group->id);
    Livewire::actingAs($w->parentA)->test(PlanSetup::class, ['child' => $w->childA])->set('what', 'juz30')->set('pace', 3)->call('save');
    $id = Goal::where('child_id', $w->childA->id)->where('status', 'active')->value('id');
    Livewire::actingAs($w->parentA)->test(PlanSetup::class, ['child' => $w->childA])
        ->assertSet('what', 'juz30')->assertSet('pace', 3)->assertSet('editId', $id)->assertSee('عدّل خطة')
        ->set('pace', 10)->call('save');
    expect(Goal::where('child_id', $w->childA->id)->whereIn('status', ['active'])->pluck('id')->all())->toBe([$id])
        ->and(Goal::find($id)->daily_ayat)->toBe(10);
    // teacher A: childA + a second child of his sub-group
    $c2 = Child::create(['name' => 'ثاني', 'birth_date' => now()->subYears(9), 'halaqa_id' => $w->halaqaA->id]);
    Livewire::actingAs($w->teacherA)->test(PlanSetup::class, ['child' => $w->childA])->call('toggleKid', $c2->id)
        ->set('what', 'quran')->set('pace', 5)->call('save');
    expect(Goal::where('child_id', $c2->id)->where('status', 'active')->value('target_type'))->toBe('whole_quran')
        ->and(Goal::where('child_id', $w->childA->id)->where('status', 'active')->value('target_type'))->toBe('whole_quran');
    $this->actingAs($w->parentB)->get('/app/'.$w->childA->id.'/plan-setup')->assertForbidden();
    Livewire::actingAs($w->teacherA)->test(PlanSetup::class, ['child' => $w->childA])->call('toggleKid', $w->childB->id)->assertForbidden();
});

test('weighted split: a day is N ayat, closed early by a long ayah, never empty', function () {
    $wc = [1 => 5, 2 => 5, 3 => 5, 4 => 60, 5 => 5, 6 => 5, 7 => 5, 8 => 5];
    expect(SegmentationService::runStarts(1, 8, 'weighted', 3, $wc, []))->toBe([1, 4, 5, 8]);
});
