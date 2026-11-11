<?php

use App\Livewire\App\DeedsChecklist;
use App\Services\Deeds\DeedService;
use App\Services\Eval\EvaluationService;
use App\Services\Memory\RecitationService;
use Database\Seeders\DeedSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\Support\World;

beforeEach(fn () => (new DeedSeeder)->run());

test('child ticks (half until confirmed), parent confirms (full), late prayer = half, missed = 0', function () {
    Carbon::setTestNow('2026-11-11 19:00');   // Wednesday
    $w = World::make();                        // childA is 9 → prayers apply
    $s = app(DeedService::class);
    $fajr = DB::table('deed_items')->where('key', 'fajr')->value('id');
    $dhuhr = DB::table('deed_items')->where('key', 'dhuhr')->value('id');
    $birr = DB::table('deed_items')->where('key', 'birr')->value('id');
    $s->record($w->childA, $fajr, now(), 'done', 'child', null);
    $s->record($w->childA, $birr, now(), 'done', 'child', null);
    $s->record($w->childA, $dhuhr, now(), 'late', 'parent', $w->parentA);
    $sum = $s->summary($w->childA, now()->startOfDay(), now());
    expect($sum['points'])->toBe((int) round(10 * 0.5 + 5 * 0.5 + 10 * 0.5));   // fajr half (unconfirmed) + birr half + dhuhr late (confirmed) = half
    expect($s->confirm($w->childA, $w->parentA))->toBe(2);
    expect($s->summary($w->childA, now()->startOfDay(), now())['points'])->toBe(10 + 5 + 5);
    $applicable = $s->items($w->childA, now())->count();
    expect($s->summary($w->childA, now()->startOfDay(), now())['percent'])->toBe((int) round((1 + 1 + 0.5) / $applicable * 100));
    // the week closes Friday night: last week can no longer be changed
    expect(fn () => $s->record($w->childA, $fajr, now()->subWeek(), 'done', 'child', null))->toThrow(InvalidArgumentException::class);
    Carbon::setTestNow();
});

test('prayers count from age 7; quran wird is auto-done from a recitation', function () {
    World::quran();
    $w = World::make();
    $w->childB->update(['birth_date' => now()->subYears(6)]);
    $s = app(DeedService::class);
    expect($s->items($w->childB, now())->where('category', 'prayer')->count())->toBe(0)
        ->and($s->items($w->childA, now())->where('category', 'prayer')->count())->toBe(5);
    app(RecitationService::class)->record($w->childA, $w->teacherA, ['kind' => 'near_review', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'errors' => []]);
    $s->autoQuran($w->childA, now());
    expect(DB::table('deed_logs')->where('child_id', $w->childA->id)->where('recorded_by_role', 'auto')->count())->toBe(1);
});

test('privacy: child, guardians, halaqa teacher (read-only), admin — not supervisor, not other families', function () {
    $w = World::make();
    $this->withoutVite();
    $this->actingAs($w->parentA)->get("/app/{$w->childA->id}/deeds")->assertOk()->assertSee('طاعات');
    $this->actingAs($w->teacherA)->get("/app/{$w->childA->id}/deeds")->assertOk();
    $this->actingAs($w->supervisor)->get("/app/{$w->childA->id}/deeds")->assertForbidden();
    $this->actingAs($w->parentB)->get("/app/{$w->childA->id}/deeds")->assertForbidden();
    $fajr = DB::table('deed_items')->where('key', 'fajr')->value('id');
    Livewire::actingAs($w->teacherA)->test(DeedsChecklist::class, ['childId' => $w->childA->id, 'mode' => 'parent'])->assertSet('mode', 'teacher')->call('mark', $fajr, 'done')->assertForbidden();
    // kid session ticks for itself only
    $w->childA->forceFill(['child_pin_hash' => Hash::make('4829')])->save();
    auth()->logout();
    $this->post('/kid', ['code' => $w->childA->code, 'pin' => '4829']);
    $this->get('/kid/home/garden')->assertOk()->assertSee('طاعاتي');
});

test('monthly evaluation has an optional «العبادات والطاعات» component with weight 0 by default', function () {
    World::quran();
    $w = World::make();
    expect(DB::table('eval_components')->where('key', 'worship')->value('weight'))->toBe(0);
    $e = app(EvaluationService::class)->calculate($w->childA, now()->format('Y-m'));
    expect($e->components)->toHaveKey('worship')->and($e->weights['worship'] ?? 0)->toBe(0);   // weight 0 → not part of the final
});
