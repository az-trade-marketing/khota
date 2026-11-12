<?php

use App\Services\Plan\PlanMarks;
use App\Services\Plan\PlanService;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Support\World;

/** UPDATE-06 W3: the outbox endpoint — offline writes processed once (uuid), append-only, safe to replay. */
test('mark / unmark / deed through /sync; a replay changes nothing; strangers and stale days are rejected', function () {
    World::quran(true);
    $w = World::make();
    GroupContext::set($w->group->id);
    app(PlanService::class)->today($w->childA);
    $u1 = (string) Str::uuid();
    $body = ['device' => 'TEST', 'items' => [['uuid' => $u1, 'type' => 'mark', 'body' => ['child' => $w->childA->id, 'kind' => 'new', 'day' => today()->toDateString()], 'at' => now()->toIso8601String()]]];
    $this->actingAs($w->parentA)->postJson('/sync', $body)->assertOk()->assertJsonPath('items.0.status', 'ok');
    $this->actingAs($w->parentA)->postJson('/sync', $body)->assertOk()->assertJsonPath('items.0.status', 'ok'); // replay
    expect(DB::table('plan_marks')->where('child_id', $w->childA->id)->whereNull('undone_at')->count())->toBe(1)
        ->and(PlanMarks::state($w->childA, app(PlanService::class)->today($w->childA))['new']['done'])->toBeTrue();
    $this->actingAs($w->parentA)->postJson('/sync', ['items' => [['uuid' => (string) Str::uuid(), 'type' => 'unmark', 'body' => ['child' => $w->childA->id, 'kind' => 'new', 'day' => today()->toDateString()]]]])->assertJsonPath('items.0.status', 'ok');
    expect(PlanMarks::state($w->childA, app(PlanService::class)->today($w->childA))['new']['done'])->toBeFalse();
    // worship log
    $item = DB::table('deed_items')->where('active', true)->value('id');
    if ($item) {
        $this->actingAs($w->parentA)->postJson('/sync', ['items' => [['uuid' => (string) Str::uuid(), 'type' => 'deed', 'body' => ['child' => $w->childA->id, 'item' => $item, 'status' => 'done', 'day' => today()->toDateString()]]]])->assertJsonPath('items.0.status', 'ok');
        expect(DB::table('deed_logs')->where('child_id', $w->childA->id)->where('item_id', $item)->count())->toBe(1);
    }
    // another family / a stale day
    $this->actingAs($w->parentB)->postJson('/sync', ['items' => [['uuid' => (string) Str::uuid(), 'type' => 'mark', 'body' => ['child' => $w->childA->id, 'kind' => 'new']]]])->assertJsonPath('items.0.status', 'rejected');
    $this->actingAs($w->parentA)->postJson('/sync', ['items' => [['uuid' => (string) Str::uuid(), 'type' => 'mark', 'body' => ['child' => $w->childA->id, 'kind' => 'new', 'day' => today()->subDays(20)->toDateString()]]]])->assertJsonPath('items.0.status', 'rejected');
    expect(DB::table('sync_events')->count())->toBe(5 + ($item ? 1 : 0) - 1);
});

test('a kid PIN session syncs its own marks (not other children)', function () {
    World::quran(true);
    $w = World::make();
    $w->childA->forceFill(['child_pin_hash' => Hash::make('4829')])->save();
    $this->post('/kid', ['code' => $w->childA->code, 'pin' => '4829']);
    GroupContext::set($w->group->id);
    app(PlanService::class)->today($w->childA);
    GroupContext::reset();
    $this->postJson('/sync', ['items' => [['uuid' => (string) Str::uuid(), 'type' => 'mark', 'body' => ['child' => $w->childA->id, 'kind' => 'new']]]])->assertJsonPath('items.0.status', 'ok');
    $this->postJson('/sync', ['items' => [['uuid' => (string) Str::uuid(), 'type' => 'mark', 'body' => ['child' => $w->childB->id, 'kind' => 'new']]]])->assertJsonPath('items.0.status', 'rejected');
    expect(DB::table('plan_marks')->where('child_id', $w->childA->id)->value('marked_role'))->toBe('child');
});
