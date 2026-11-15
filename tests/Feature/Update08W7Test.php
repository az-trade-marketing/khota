<?php

use App\Services\Quran\HighlightService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Support\World;

/** UPDATE-08 W7 «علّم ولوّن»: personal + group layers, own short notes, outbox writes, validation on our own text coordinates. */
function w87($test, $u, string $type, array $body)
{
    return $test->actingAs($u)->postJson('/sync', ['items' => [['uuid' => (string) Str::uuid(), 'type' => $type, 'body' => $body]]])->json('items.0');
}

test('a personal mark is mine only; bad ranges / colours are refused; the range lives in our displayed text', function () {
    World::quran(true);
    $w = World::make();
    $len = HighlightService::ayahLen(112, 1);
    $u = (string) Str::uuid();
    expect(w87($this, $w->parentA, 'hl_save', ['u' => $u, 's' => 112, 'af' => 1, 'cs' => 0, 'at' => 2, 'ce' => 5, 'c' => 3, 'n' => 'معنى <b>الصمد</b>'])['status'])->toBe('ok');
    expect(DB::table('highlights')->where('uuid', $u)->value('note'))->toBe('معنى الصمد');
    $mine = $this->actingAs($w->parentA)->getJson('/hl')->assertOk()->json('items');
    expect($mine)->toHaveCount(1)->and($mine[0]['mine'])->toBeTrue()->and($mine[0]['g'])->toBeNull()
        ->and($this->actingAs($w->parentB)->getJson('/hl')->json('items'))->toBe([]);
    foreach ([['s' => 112, 'af' => 1, 'cs' => 0, 'at' => 1, 'ce' => $len + 1, 'c' => 1], ['s' => 112, 'af' => 2, 'cs' => 0, 'at' => 1, 'ce' => 3, 'c' => 1],
        ['s' => 112, 'af' => 1, 'cs' => 0, 'at' => 1, 'ce' => 3, 'c' => 9], ['s' => 200, 'af' => 1, 'cs' => 0, 'at' => 1, 'ce' => 3, 'c' => 1]] as $bad) {
        expect(w87($this, $w->parentA, 'hl_save', $bad)['status'])->toBe('rejected');
    }
    // the first ayah of a surah: coordinates start AFTER the basmala Tanzil keeps in the text
    $a = DB::table('ayat')->where('surah_no', 2)->where('ayah_no', 1)->first();
    expect(HighlightService::ayahLen(2, 1))->toBe(mb_strlen($a->text_uthmani) - (int) $a->text_offset);
    // another user cannot overwrite or delete it
    expect(w87($this, $w->parentB, 'hl_save', ['u' => $u, 's' => 112, 'af' => 1, 'cs' => 0, 'at' => 1, 'ce' => 3, 'c' => 1])['status'])->toBe('rejected')
        ->and(w87($this, $w->parentB, 'hl_del', ['u' => $u])['status'])->toBe('rejected')
        ->and(w87($this, $w->parentA, 'hl_del', ['u' => $u])['status'])->toBe('ok');
    expect($this->actingAs($w->parentA)->getJson('/hl')->json('items'))->toBe([]);
});

test('the teacher\'s group layer is seen by the group\'s guardians and by the child view; a guardian cannot share', function () {
    World::quran(true);
    $w = World::make();
    $share = $this->actingAs($w->teacherA)->getJson('/hl')->json('share');
    expect(collect($share)->pluck('id')->all())->toContain($w->group->id)
        ->and($this->actingAs($w->parentA)->getJson('/hl')->json('share'))->toBe([]);
    expect(w87($this, $w->teacherA, 'hl_save', ['s' => 114, 'af' => 1, 'cs' => 0, 'at' => 3, 'ce' => 4, 'c' => 2, 'g' => $w->group->id, 'n' => 'الاستعاذة'])['status'])->toBe('ok')
        ->and(w87($this, $w->parentA, 'hl_save', ['s' => 114, 'af' => 1, 'cs' => 0, 'at' => 1, 'ce' => 3, 'c' => 1, 'g' => $w->group->id])['status'])->toBe('rejected');
    $seen = $this->actingAs($w->parentA)->getJson('/hl')->json('items');
    expect($seen)->toHaveCount(1)->and($seen[0]['mine'])->toBeFalse()->and($seen[0]['n'])->toBe('الاستعاذة');
    // the child view (PIN session) sees the group's layer, read-only
    auth()->logout();
    $w->childA->forceFill(['child_pin_hash' => Hash::make('4829')])->save();
    $this->post('/kid', ['code' => $w->childA->code, 'pin' => '4829']);
    $kid = $this->getJson('/hl')->assertOk();
    expect($kid->json('items'))->toHaveCount(1)->and($kid->json('write'))->toBeFalse();
    $this->postJson('/sync', ['items' => [['uuid' => (string) Str::uuid(), 'type' => 'hl_save', 'body' => ['s' => 114, 'af' => 1, 'cs' => 0, 'at' => 1, 'ce' => 3, 'c' => 1]]]])
        ->assertJsonPath('items.0.status', 'rejected');
    $this->withoutVite();
    $this->get('/kid/home/mushaf?surah=114')->assertOk()->assertSee('العلامات');
});

test('a guest gets nothing; the Mushaf offers «علّم ولوّن»', function () {
    World::quran(true);
    $w = World::make();
    $this->getJson('/hl')->assertStatus(401);
    $this->withoutVite();
    $this->actingAs($w->parentA)->get(route('app.mushaf', $w->childA).'?surah=112')->assertOk()->assertSee('علّم ولوّن');
});
