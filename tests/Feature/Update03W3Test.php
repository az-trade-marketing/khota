<?php

use App\Livewire\Public\Mushaf;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\World;

test('public Mushaf: every entry route works logged-out, noindex, no child data, flips and jumps', function () {
    World::quran();
    $w = World::make();
    GroupContext::reset();
    foreach (['/mushaf', '/mushaf/604', '/mushaf/surah/114', '/mushaf/juz/30', '/mushaf/2'] as $u) {
        $this->get($u)->assertOk()->assertSee('دخول')->assertDontSee('يوسف')->assertDontSee('ثبات الحفظ: ')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
    $lw = Livewire::test(Mushaf::class, ['p' => 3]);
    expect($lw->get('page'))->toBe(3);
    $lw->call('flip', 1);
    expect($lw->get('page'))->toBe(4);
    $lw->call('goSurah', 114)->call('openAyah', '114:1')->assertSet('sheet', '114:1')->assertDontSee('الغلطات في الآية')->assertDontSee('لسه متحفظتش');
    expect(DB::table('public_usage')->value('visits'))->toBeGreaterThan(0)
        ->and(DB::table('users')->whereNotNull('prefs')->where('prefs', 'like', '%mushaf_last%')->count())->toBe(0); // guests: no server writes
});

test('logged-out: every other page → login redirect (public Mushaf is the only open door)', function () {
    World::quran();
    $w = World::make();
    foreach (['/app', "/app/{$w->childA->id}", "/app/{$w->childA->id}/mushaf", '/parent', '/admin', '/admin/children', '/notifications'] as $u) {
        $this->get($u)->assertRedirect('/login');
    }
});

test('guest audio: verified reciter only, short-lived signed URLs, no hotlinking, no server writes', function () {
    World::quran(true);
    World::make();
    w1_store();
    GroupContext::reset();
    $m = $this->getJson('/audio-manifest/112')->assertOk()->json();
    expect($m['items'][0]['u'])->toContain('expires=')->and($m['items'][0]['u'])->toContain('/audio/tst/');
    $this->get($m['items'][0]['u'])->assertOk();
    $this->withHeader('Referer', 'https://evil.example/page')->get($m['items'][0]['u'])->assertForbidden();
    $this->withHeader('Origin', 'https://evil.example')->getJson('/audio-manifest/112')->assertForbidden();
    $this->flushHeaders();
    $this->postJson('/audio-log', ['surah' => 112, 'from' => 1, 'to' => 4, 'repeats' => 1, 'seconds' => 30])->assertNoContent();
    $this->postJson('/audio-reciter', ['reciter' => 'tst'])->assertNoContent();
    expect(DB::table('listening_log')->count())->toBe(0)->and(DB::table('public_usage')->value('audio_requests'))->toBe(1);
    $this->postJson('/audio-range', ['surah' => 112, 'q' => 'low', 'items' => [['a' => 1], ['a' => 2]]])->assertOk()->assertJsonStructure(['url', 'map']);
});

test('owner usage page shows the public Mushaf block; the login page links to it', function () {
    World::quran();
    $w = World::make();
    $this->actingAs($w->owner)->get(route('admin.usage'))->assertOk()->assertSee('المصحف العام');
    auth()->logout();
    $this->get('/login')->assertSee('افتح المصحف من غير تسجيل');
});
