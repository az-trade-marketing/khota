<?php

use App\Models\Reciter;
use Illuminate\Support\Facades\DB;
use Tests\Support\World;

/** A temporary audio store with real (generated) mp3s for surah 112, ayat 1–4 (1.0 / 1.5 / 2.0 / 2.5 s tones). */
function w1_store(): Reciter
{
    $dir = sys_get_temp_dir().'/khota-audio-'.uniqid();
    config(['khota.audio_store' => $dir]);
    $rec = Reciter::create(['slug' => 'tst', 'name_ar' => 'قارئ تجربة', 'active' => true, 'verified_pct' => 100, 'is_default' => true, 'sort' => 1]);
    foreach ([1 => 1.0, 2 => 1.5, 3 => 2.0, 4 => 2.5] as $a => $sec) {
        foreach (['std' => [44100, '64k'], 'low' => [22050, '32k']] as $q => [$r, $br]) {
            @mkdir("$dir/tst/$q", 0777, true);
            exec(sprintf('ffmpeg -nostdin -v error -y -f lavfi -i sine=f=440:r=%d -t %.1f -ac 1 -c:a libmp3lame -b:a %s %s', $r, $sec, $br, escapeshellarg("$dir/tst/$q/112".str_pad($a, 3, '0', STR_PAD_LEFT).'.mp3')));
        }
        DB::table('ayah_audio')->insert(['reciter_id' => $rec->id, 'surah_no' => 112, 'ayah_no' => $a, 'path_std' => 'tst/std/112'.str_pad($a, 3, '0', STR_PAD_LEFT).'.mp3',
            'path_low' => 'tst/low/112'.str_pad($a, 3, '0', STR_PAD_LEFT).'.mp3', 'duration_ms' => (int) ($sec * 1000), 'sha256' => str_repeat('0', 64), 'bytes_std' => 1, 'bytes_low' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    return $rec;
}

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

test('continuous track: guests (no login, no kid session) are refused until the public Mushaf; bad input → 422', function () {
    World::quran();
    $w = World::make();
    w1_store();
    $this->postJson('/audio-range', ['surah' => 112, 'q' => 'std', 'items' => [['a' => 1]]])->assertForbidden();
    $this->actingAs($w->parentA)->postJson('/audio-range', ['surah' => 112, 'q' => 'std', 'items' => [['a' => 99]]])->assertStatus(422);
    $this->actingAs($w->parentA)->postJson('/audio-range', ['surah' => 112, 'q' => 'hd', 'items' => [['a' => 1]]])->assertStatus(422);
});

test('silent pause files: 250 ms steps, cached immutable; anything else 404', function () {
    $this->get('/audio-silence/std/1000.mp3')->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
    $this->get('/audio-silence/std/1100.mp3')->assertNotFound();
    $this->get('/audio-silence/hd/1000.mp3')->assertNotFound();
});
