<?php

use App\Http\Controllers\TasmeeController;
use App\Models\ErrorType;
use App\Services\Quran\QuranRepo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\World;

/** UPDATE-04 W5: tasmee scope — combine several plan items / ranges in ONE session; results split back per part / segment. */
test('items parser: valid parts only, max 6, unknown kind → new', function () {
    World::quran();
    $q = app(QuranRepo::class);
    expect(TasmeeController::parseItems('114:1-6:new,113:1-5:near_review,999:1-2,114:5-3,112:1-9,1:1-7:bogus', $q))->toBe([
        ['s' => 114, 'from' => 1, 'to' => 6, 'kind' => 'new'], ['s' => 113, 'from' => 1, 'to' => 5, 'kind' => 'near_review'], ['s' => 1, 'from' => 1, 'to' => 7, 'kind' => 'new'],
    ]);
    expect(TasmeeController::partUuid('11111111-2222-4333-8444-555555555555', 0))->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-8[0-9a-f]{3}-[0-9a-f]{12}$/')
        ->not->toBe(TasmeeController::partUuid('11111111-2222-4333-8444-555555555555', 1));
});

test('the tasmee page renders a combined session (blocks of both parts, part labels)', function () {
    World::quran(true);
    $w = World::make();
    $this->withoutVite();
    $this->actingAs($w->teacherA)->get(route('app.tasmee', [$w->childA, 'items' => '114:1-6:new,113:1-5:near_review']))->assertOk()
        ->assertSee('تسميع مجمّع')->assertSee('"multi":true', false)->assertSee('"pi":1', false);
});

test('one combined save → one recitation per part with its own kind, errors and score; idempotent replay; combined score', function () {
    World::quran(true);
    $w = World::make();
    $t = ErrorType::where('name_ar', 'نسيان')->first() ?? ErrorType::first();
    $uuid = (string) Str::uuid();
    $body = ['offline_uuid' => $uuid, 'parts' => [
        ['kind' => 'new', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'errors' => [['ayah' => 2, 'word' => null, 'type_id' => $t->id]]],
        ['kind' => 'near_review', 'surah' => 113, 'ayah_from' => 1, 'ayah_to' => 5, 'errors' => []],
    ]];
    $r = $this->actingAs($w->teacherA)->postJson(route('app.tasmee.store', $w->childA), $body)->assertOk()->json();
    expect($r['session'])->toBeTrue()->and(count($r['items']))->toBe(2)
        ->and((float) $r['items'][0]['auto'])->toBe(10 - (float) $t->cost)->and((float) $r['items'][1]['auto'])->toBe(10.0)
        ->and($r['items'][0]['kind'])->toBe('new')->and($r['items'][1]['kind'])->toBe('near_review');
    // ayah-weighted: (9×6 + 10×5) / 11
    expect(round($r['combined'], 2))->toBe(round(((10 - (float) $t->cost) * 6 + 10 * 5) / 11, 2));
    expect(DB::table('recitations')->where('child_id', $w->childA->id)->whereIn('surah_no', [113, 114])->count())->toBe(2)
        ->and(DB::table('recitation_errors')->whereIn('recitation_id', array_column($r['items'], 'id'))->count())->toBe(1);
    // segment strength updated per part (each part's segments got a review)
    expect(DB::table('segment_reviews')->whereIn('recitation_id', array_column($r['items'], 'id'))->distinct()->count('recitation_id'))->toBe(2);
    // offline replay of the same session → no duplicates
    $this->actingAs($w->teacherA)->postJson(route('app.tasmee.store', $w->childA), $body)->assertOk();
    expect(DB::table('recitations')->where('child_id', $w->childA->id)->whereIn('surah_no', [113, 114])->count())->toBe(2);
});

test('combined save is validated (max 6 parts, ranges inside the surah) and needs teach rights', function () {
    World::quran(true);
    $w = World::make();
    $this->actingAs($w->teacherA)->postJson(route('app.tasmee.store', $w->childA), ['offline_uuid' => (string) Str::uuid(),
        'parts' => array_fill(0, 7, ['kind' => 'new', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6])])->assertStatus(422);
    $this->actingAs($w->parentB)->postJson(route('app.tasmee.store', $w->childA), ['offline_uuid' => (string) Str::uuid(),
        'parts' => [['kind' => 'new', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6]]])->assertStatus(403);
});
