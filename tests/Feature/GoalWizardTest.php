<?php

use App\Livewire\App\PlanSetup;
use App\Models\Goal;
use App\Services\Plan\GoalService;
use Livewire\Livewire;
use Tests\Support\World;

test('any guardian (even non-family-mode) sets a goal on «خطة الحفظ»; teacher notified; «عدّل» edits the SAME row (UPDATE-07 W3)', function () {
    World::quran();
    $w = World::make();
    // parentB is NOT family-mode for childB (World): must still be allowed (UPDATE-01 W6)
    $due = now()->addMonths(3)->toDateString();
    Livewire::actingAs($w->parentB)->test(PlanSetup::class, ['child' => $w->childB])
        ->set('what', 'juz29')->set('pace', 0)->set('due', $due)->assertSee('جزء تبارك')->call('save')->assertRedirect();
    $g = Goal::where('child_id', $w->childB->id)->where('status', 'active')->first();
    expect($g->title)->toBe('ختم جزء تبارك')->and($g->created_role)->toBe('parent')->and($g->due_date->toDateString())->toBe($due)
        ->and($w->teacherB->notifications()->count())->toBe(1);
    $id = $g->id;
    Livewire::actingAs($w->teacherB)->test(PlanSetup::class, ['child' => $w->childB])->assertSet('editId', $id)->set('what', 'juz30')->call('save');
    expect(Goal::where('child_id', $w->childB->id)->where('status', 'active')->count())->toBe(1)
        ->and(Goal::where('child_id', $w->childB->id)->where('status', 'active')->value('id'))->toBe($id)
        ->and(Goal::find($id)->title)->toBe('ختم جزء عمّ')
        ->and(Goal::where('child_id', $w->childB->id)->where('status', 'replaced')->count())->toBe(0)
        ->and($w->parentB->notifications()->count())->toBe(1);
    // another family / another teacher cannot
    Livewire::actingAs($w->parentA)->test(PlanSetup::class, ['child' => $w->childB])->assertForbidden();
    Livewire::actingAs($w->teacherA)->test(PlanSetup::class, ['child' => $w->childB])->assertForbidden();
});

test('goal by juz range and days per week drive the daily pace', function () {
    World::quran();
    $w = World::make();
    $g = Goal::create(['child_id' => $w->childA->id, 'title' => 'x', 'target_type' => 'juz_range', 'target' => ['from_juz' => 29, 'to_juz' => 30],
        'start_date' => now(), 'due_date' => now()->addDays(69), 'days_per_week' => 7, 'status' => 'active']);
    $f = app(GoalService::class)->forecast($g);
    $ayat = DB::table('ayat')->whereIn('juz', [29, 30])->count();
    expect($f['remaining'])->toBe($ayat)->and($f['days_left'])->toBe(70)->and($f['daily_pace'])->toBe((int) ceil($ayat / 70));
});
