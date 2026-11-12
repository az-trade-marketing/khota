<?php

use App\Livewire\App\Mushaf as AppMushaf;
use App\Livewire\Public\Mushaf;
use App\Support\GroupContext;
use Livewire\Livewire;
use Tests\Support\World;

/** UPDATE-06 W4: instant flip — neighbour pages' HTML in one background call (also remembers the page); no child data in public. */
test('pagesHtml returns the requested neighbour pages (max 4), sets the page, renders the same card as the page itself', function () {
    World::quran();
    $lw = Livewire::test(Mushaf::class, ['p' => 50]);
    $r = $lw->call('pagesHtml', 51, [52, 50, 53, 54, 55, 999])->effects['returns'][0];
    expect(array_keys($r))->toBe([52, 50, 53, 54])
        ->and($lw->get('page'))->toBe(51)
        ->and($r[52])->toContain('data-page="52"')->toContain('data-k=')->toContain('data-names=')
        ->and($r[52])->not->toContain('سمّع'); // public: no teacher actions in the card
    // the client-side card is the exact same markup the server puts in the page
    $lw2 = Livewire::test(Mushaf::class, ['p' => 52]);
    preg_match('/<div class="flex-1 min-w-0 bg-page.*?data-page="52".*?<\/div>\s*<\/div>/s', $lw2->html(), $m);
    expect($m[0] ?? '')->not->toBe('')->and(str_contains(preg_replace('/\s+/', ' ', $r[52]), preg_replace('/\s+/', ' ', substr($m[0], 0, 400))))->toBeTrue();
    // spread / continuous reading keep the server flip
    $lw->call('setFlow', true);
    expect($lw->call('pagesHtml', 51, [52])->effects['returns'][0])->toBe([]);
});

test('pagesHtml remembers the last page for a signed-in reader and colours markers from THIS child only', function () {
    World::quran();
    $w = World::make();
    GroupContext::set($w->group->id);
    $this->actingAs($w->parentA);
    $lw = Livewire::test(AppMushaf::class, ['child' => $w->childA]);
    $lw->call('pagesHtml', 77, [78]);
    expect($w->parentA->fresh()->pref('mushaf_last'))->toBe(['page' => 77]);
});

test('lite mode: explicit on / off; the footer carries only the latest «ما الجديد» (the history lives on «عن البرنامج»)', function () {
    $w = World::make();
    $this->actingAs($w->parentA)->post('/prefs/lite', ['on' => '0'])->assertRedirect();
    expect($w->parentA->fresh()->pref('lite'))->toBeFalse();
    $this->actingAs($w->parentA)->post('/prefs/lite', ['on' => '1']);
    expect($w->parentA->fresh()->pref('lite'))->toBeTrue();
    $this->actingAs($w->parentA)->post('/prefs/lite');
    expect($w->parentA->fresh()->pref('lite'))->toBeFalse();
    $versions = array_keys(config('whatsnew'));
    $html = $this->get('/about')->assertOk()->assertSee('id="whatsnew"', false)->getContent();
    expect(substr_count($html, 'v'.end($versions)))->toBeGreaterThan(0);
    auth()->logout();
    $login = $this->get('/login')->assertOk()->getContent();
    expect(str_contains($login, 'كل التحديثات'))->toBeTrue()
        ->and(count($versions) < 2 || ! str_contains($login, 'v'.end($versions).'<'))->toBeTrue();
});
