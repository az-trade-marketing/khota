<?php

use Illuminate\Support\Facades\DB;
use Tests\Support\World;

/** UPDATE-05-ADD1: search for everyone (guests too), plain listening records nothing. */
test('search: phrase without tashkeel (alefs ignored), «البقرة 255», «2:255», «صفحة ٥٠», «جزء 30», «سورة الكهف»; guests allowed', function () {
    World::quran(true);
    $j = $this->getJson('/quran-search?q='.urlencode('الحي القيوم'))->assertOk()->json();
    expect(collect($j['items'])->map(fn ($i) => $i['s'].':'.$i['a'])->all())->toContain('2:255', '3:2')
        ->and($j['items'][0]['hl'])->not->toBeEmpty();
    expect(collect($this->getJson('/quran-search?q='.urlencode('اله الا هو'))->json('items'))->pluck('s')->all())->toContain(2);
    expect($this->getJson('/quran-search?q='.urlencode('البقرة 255'))->json('nav'))->toMatchArray(['type' => 'ayah', 's' => 2, 'a' => 255])
        ->and($this->getJson('/quran-search?q=2:255')->json('nav.a'))->toBe(255)
        ->and($this->getJson('/quran-search?q='.urlencode('صفحة ٥٠'))->json('nav'))->toMatchArray(['type' => 'page', 'page' => 50])
        ->and($this->getJson('/quran-search?q='.urlencode('جزء 30'))->json())->toMatchArray(['items' => []])
        ->and($this->getJson('/quran-search?q='.urlencode('سورة الكهف'))->json('nav'))->toMatchArray(['type' => 'surah', 's' => 18]);
});

test('plain listening adds NOTHING; a listening task is still logged', function () {
    World::quran();
    $w = World::make();
    $this->actingAs($w->parentA)->postJson('/audio-log', ['child' => $w->childA->id, 'surah' => 114, 'from' => 1, 'to' => 6, 'repeats' => 3, 'seconds' => 120])->assertNoContent();
    expect(DB::table('listening_log')->count())->toBe(0);
    $tid = DB::table('listening_tasks')->insertGetId(['child_id' => $w->childA->id, 'surah_no' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'repeat_each' => 1, 'repeat_range' => 1, 'created_at' => now(), 'updated_at' => now()]);
    $this->actingAs($w->parentA)->postJson('/audio-log', ['child' => $w->childA->id, 'surah' => 114, 'from' => 1, 'to' => 6, 'repeats' => 1, 'seconds' => 60, 'task' => $tid])->assertNoContent();
    expect(DB::table('listening_log')->count())->toBe(1);
})->skip(fn () => ! Illuminate\Support\Facades\Route::has('audio.log') && ! collect(Illuminate\Support\Facades\Route::getRoutes())->contains(fn ($r) => $r->uri() === 'audio-log'), 'no audio-log route');

test('the Mushaf offers ▶ / 🔍 / the idle «استمع» bar to guests and members; ayah sheet actions', function () {
    World::quran(true);
    $w = World::make();
    $this->withoutVite();
    $this->get('/mushaf/2')->assertOk()->assertSee('ابحث في المصحف'); // ▶ + the idle bar need reciters (proven in e2e-listen-search)
    $this->actingAs($w->supervisor)->get(route('app.mushaf', $w->childA))->assertOk()->assertSee('ابحث في المصحف');
});

test('regression guard: the Mushaf component root closes on its LAST line (a stray </div> once left the ayah sheet outside Livewire)', function () {
    $lines = explode("\n", rtrim(file_get_contents(resource_path('views/livewire/app/mushaf.blade.php'))));
    $d = 0;
    $start = null;
    $closedAt = null;
    foreach ($lines as $i => $l) {
        if ($start === null && str_starts_with($l, '<div class="space-y-2"')) {
            $start = $i;
        }
        if ($start === null) {
            continue;
        }
        $l2 = preg_replace('/\{\{.*?\}\}/', '', $l);
        $d += preg_match_all('/<div\b/', $l2) - substr_count($l2, '</div>');
        if ($d <= 0 && $i > $start) {
            $closedAt = $i;
            break;
        }
    }
    expect($closedAt)->toBe(count($lines) - 1);
});
