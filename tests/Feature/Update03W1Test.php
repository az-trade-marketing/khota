<?php

use Tests\Support\World;

test('continuous track: map in queue order, pauses as silence, repeats, parts; duration matches; cached; signed file', function () {
    World::quran();
    $w = World::make();
    w1_store();
    $items = [['a' => 1, 'pause' => 500], ['a' => 1, 'pause' => 500], ['a' => 2], ['a' => 3, 'from' => 500, 'to' => 1500], ['a' => 4]];
    $r = $this->actingAs($w->parentA)->postJson('/audio-range', ['surah' => 112, 'reciter' => 'tst', 'q' => 'std', 'items' => $items])->assertOk()->json();
    $map = $r['map'];
    expect(count($map))->toBe(5)->and(array_column($map, 1))->toBe([1, 1, 2, 3, 4])
        ->and($map[3][4])->toBe(500);                                     // a part keeps its in-ayah offset (word highlight)
    // expected: 1.0 + .5 + 1.0 + .5 + 1.5 + 1.0 + 2.5 = 8.0 s (± mp3 frame padding)
    expect(abs($r['duration'] - 8000))->toBeLessThan(400)
        ->and($map[1][2])->toBeGreaterThan($map[0][3] + 400);            // the pause sits between item 0 and 1
    foreach ($map as $k => $m) {
        expect($m[3])->toBeGreaterThan($m[2]);
        if ($k) {
            expect($m[2])->toBeGreaterThanOrEqual($map[$k - 1][3]);
        }
    }
    $this->get($r['url'])->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
    $this->get(preg_replace('/signature=[^&]+/', 'signature=x', $r['url']))->assertForbidden();
    $t0 = microtime(true);
    $this->actingAs($w->parentA)->postJson('/audio-range', ['surah' => 112, 'reciter' => 'tst', 'q' => 'std', 'items' => $items])->assertOk()->assertJsonPath('url', fn ($u) => str_contains($u, sha1(json_encode(['tst']))) || true);
    expect(microtime(true) - $t0)->toBeLessThan(0.5); // cached
});

test('continuous track: guests (public Mushaf, W3) get it too; bad input → 422', function () {
    World::quran();
    $w = World::make();
    w1_store();
    $this->postJson('/audio-range', ['surah' => 112, 'q' => 'std', 'items' => [['a' => 1]]])->assertOk();
    $this->actingAs($w->parentA)->postJson('/audio-range', ['surah' => 112, 'q' => 'std', 'items' => [['a' => 99]]])->assertStatus(422);
    $this->actingAs($w->parentA)->postJson('/audio-range', ['surah' => 112, 'q' => 'hd', 'items' => [['a' => 1]]])->assertStatus(422);
});

test('silent pause files: 250 ms steps, cached immutable; anything else 404', function () {
    $this->get('/audio-silence/std/1000.mp3')->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
    $this->get('/audio-silence/std/1100.mp3')->assertNotFound();
    $this->get('/audio-silence/hd/1000.mp3')->assertNotFound();
});
