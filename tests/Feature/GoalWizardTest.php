<?php

use App\Livewire\App\GoalWizard;
use App\Models\Goal;
use App\Services\Plan\GoalService;
use Livewire\Livewire;
use Tests\Support\World;

test('any guardian (even non-family-mode) sets a goal in 3 steps; teacher sees it and is notified; replace keeps history', function () {
    World::quran();
    $w = World::make();
    // parentB is NOT family-mode for childB (World): must still be allowed (UPDATE-01 W6)
    Livewire::actingAs($w->parentB)->test(GoalWizard::class)
        ->call('start', $w->childB->id)->set('what', 'juz29')->call('next')
        ->set('howLong', 'duration')->set('amount', 3)->set('unit', 'months')->call('next')
        ->assertSee('ختم جزء تبارك')->assertSee('آية في اليوم')->call('save')->assertDispatched('goal-saved');
    $g = Goal::where('child_id', $w->childB->id)->where('status', 'active')->first();
    expect($g->title)->toBe('ختم جزء تبارك')->and($g->created_role)->toBe('parent')->and($g->due_date->isSameDay(now()->addMonths(3)))->toBeTrue()
        ->and($w->teacherB->notifications()->count())->toBe(1);
    // UPDATE-04 W6: «عدّل الهدف» edits the SAME goal in place (scope via changeScope), audited old → new, other side notified
    $id = Goal::where('child_id', $w->childB->id)->where('status', 'active')->value('id');
    $t = Livewire::actingAs($w->teacherB)->test(GoalWizard::class)->call('start', $w->childB->id)->assertSet('mode', 'edit')
        ->call('changeScope')->set('what', 'juz30')->call('next')->call('next')->call('save');
    expect(Goal::where('child_id', $w->childB->id)->where('status', 'active')->count())->toBe(1)
        ->and(Goal::where('child_id', $w->childB->id)->where('status', 'active')->value('id'))->toBe($id)
        ->and(Goal::find($id)->title)->toBe('ختم جزء عمّ')
        ->and(Goal::where('child_id', $w->childB->id)->where('status', 'replaced')->count())->toBe(0)
        ->and($w->parentB->notifications()->count())->toBe(1);
    // another family / another teacher cannot
    Livewire::actingAs($w->parentA)->test(GoalWizard::class)->call('start', $w->childB->id)->assertForbidden();
    Livewire::actingAs($w->teacherA)->test(GoalWizard::class)->call('start', $w->childB->id)->assertForbidden();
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
