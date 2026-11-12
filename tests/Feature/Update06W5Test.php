<?php

use App\Services\Audio\AudioImporter;
use Illuminate\Support\Facades\URL;
use Tests\Support\World;

/** UPDATE-06 W5: immutable files answer WITHOUT a session (no cookies per ayah), the service worker script is valid JS. */
test('the served service worker parses (a broken sw.js = no offline app at all)', function () {
    $js = $this->get('/sw.js')->assertOk()->getContent();
    expect($js)->toContain("'usage'")->toContain('const net =');
    $f = tempnam(sys_get_temp_dir(), 'sw').'.js';
    file_put_contents($f, $js);
    exec('node --check '.escapeshellarg($f).' 2>&1', $out, $code);
    @unlink($f);
    expect($code)->toBe(0, implode("\n", $out));
});

test('audio files, silence and the Quran pack: no Set-Cookie, long cache; guests still counted', function () {
    World::quran();
    World::make();
    $tmp = sys_get_temp_dir().'/khota-audio-w5-'.uniqid();
    config(['khota.audio_store' => "$tmp/store"]);
    @mkdir("$tmp/src", 0775, true);
    exec(sprintf('%s -hide_banner -loglevel error -y -f lavfi -i "sine=frequency=440:duration=2" -ac 1 -b:a 64k %s', config('khota.ffmpeg'), escapeshellarg("$tmp/src/114001.mp3")));
    app(AudioImporter::class)->import('test-beep', "$tmp/src", ['allow_partial' => true]);
    \App\Models\Reciter::where('slug', 'test-beep')->update(['active' => true]);
    $member = URL::signedRoute('audio.file', ['slug' => 'test-beep', 'q' => 'low', 'surah' => 114, 'ayah' => 1], absolute: false);
    $r = $this->get($member)->assertOk();
    expect($r->headers->getCookies())->toBe([])->and((string) $r->headers->get('Cache-Control'))->toContain('immutable');
    $guest = URL::temporarySignedRoute('audio.file', now()->addHour(), ['slug' => 'test-beep', 'q' => 'low', 'surah' => 114, 'ayah' => 1], absolute: false);
    $this->get($guest)->assertOk();
    $p = $this->get('/quran-pack/manifest.json')->assertOk();
    expect($p->headers->getCookies())->toBe([]);
    $s = $this->get('/audio-silence/low/1000.mp3');
    expect($s->headers->getCookies())->toBe([]);
    exec('rm -rf '.escapeshellarg($tmp));
});

test('the menu offers «توفير البيانات» (per device) next to «وضع خفيف»', function () {
    $w = World::make();
    $this->actingAs($w->parentA)->get('/app/'.$w->childA->id.'/plan')->assertOk()->assertSee('data-khota-ds', false)->assertSee('توفير البيانات');
});
