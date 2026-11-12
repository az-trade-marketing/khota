<?php

use App\Support\GroupContext;
use Tests\Support\World;

test('UPDATE-04 W3: the repetition pause is remembered per user and per child (seconds or x1/x2), validated, injected into the page', function () {
    World::quran();
    $w = World::make();
    $this->withoutVite();
    GroupContext::set($w->group->id ?? null);
    $this->actingAs($w->parentA)->postJson('/audio-pause', ['pause' => '20', 'child' => $w->childA->id])->assertNoContent();
    $this->actingAs($w->parentA)->postJson('/audio-pause', ['pause' => 'x2'])->assertNoContent();
    $p = $w->parentA->fresh()->pref('repeat_pause');
    expect($p[(string) $w->childA->id])->toBe(20)->and($p['_'])->toBe('x2');
    // another family's child is never written
    $this->actingAs($w->parentA)->postJson('/audio-pause', ['pause' => '5', 'child' => $w->familyChild->id])->assertNoContent();
    expect($w->parentA->fresh()->pref('repeat_pause'))->not->toHaveKey((string) $w->familyChild->id);
    $this->actingAs($w->parentA)->postJson('/audio-pause', ['pause' => 'x3'])->assertStatus(422);
    $this->actingAs($w->parentA)->postJson('/audio-pause', ['pause' => '999'])->assertNoContent();
    expect($w->parentA->fresh()->pref('repeat_pause')['_'])->toBe(120);
    $this->actingAs($w->parentA)->get(route('app.mushaf', $w->childA))->assertOk()->assertSee('name="khota-rp"', false);
});

test('UPDATE-04 W3: silent pauses up to 120 s are served (and still refused beyond)', function () {
    $this->get('/audio-silence/std/120000.mp3')->assertOk();
    $this->get('/audio-silence/std/120250.mp3')->assertNotFound();
});
