<?php

use Tests\Support\World;

/** UPDATE-06 W1: the Quran pack (downloaded once) + no connection-based automatic font downloads. */
test('pack manifest + text of all 604 pages / 6236 ayat (from the table), immutable cache', function () {
    World::quran();
    $m = $this->getJson('/quran-pack/manifest.json')->assertOk()->json();
    expect($m['version'])->toBe(config('quran-pack.version'))->and(collect($m['files'])->pluck('url')->all())->toContain('/fonts/digitalkhatt-v2.woff2', '/fonts/kfgqpc/surah-header.ttf')
        ->and(collect($m['files'])->pluck('url')->all())->not->toContain('/fonts/kfgqpc/surah-name-color-v4.ttf'); // the 1.1 MB title font is no longer needed
    $r = $this->get('/quran-pack/'.$m['version'].'/text.json')->assertOk();
    expect($r->headers->get('Cache-Control'))->toContain('immutable');
    $j = json_decode($r->getContent(), true);
    expect(count($j['p']))->toBe(604)->and(array_sum(array_map('count', $j['p'])))->toBe(6236);
    $this->get('/quran-pack/q999/text.json')->assertNotFound();
});

test('rich Quran fonts only from the downloaded pack — never by connection type; no render-blocking font-face', function () {
    World::quran();
    $w = World::make();
    $this->withoutVite();
    $html = $this->actingAs($w->parentA)->get(route('app.mushaf', $w->childA))->assertOk()->getContent();
    expect($html)->toContain("localStorage.getItem('khota-pack') === '".config('quran-pack.version')."'")->not->toContain('effectiveType')
        ->and($html)->not->toContain('font-sn') // the page header is plain text
        ->and(file_get_contents(resource_path('css/app.css')))->not->toContain('font-display: block');
});
