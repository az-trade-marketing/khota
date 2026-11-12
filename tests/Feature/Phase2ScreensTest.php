<?php

use App\Livewire\App\Mushaf;
use App\Livewire\App\SplitEditor;
use App\Livewire\App\SurahCard;
use App\Livewire\App\SurahMap;
use App\Models\Segment;
use App\Services\Quran\MushafData;
use App\Services\Settings;
use Livewire\Livewire;
use Tests\Support\World;

test('surah map renders juz filters and the card changes size for the owner', function () {
    World::quran();
    $w = World::make();
    $this->actingAs($w->teacherA);
    Livewire::test(SurahMap::class, ['child' => $w->childA])->assertSee('خريطة السور')->assertSet('filter', 'juz1')->assertSee('الفاتحة')
        ->assertSee('أخضر = حافظها كويس')                       // legend in words (W12)
        ->set('q', 'الكهف')->assertSee('الكهف')->assertDontSee('الفاتحة')->set('q', '')
        ->call('setFilter', 'j30')->assertSee('الناس')
        ->call('setFilter', 'j29')->assertSee('الملك')->call('setFilter', 'all')->call('more')->assertSee('المرسلات');
    Livewire::test(SurahCard::class, ['child' => $w->childA, 'surah' => 67])->assertSee('سورة الملك')
        ->call('setSize', 5)->assertDispatched('map-changed');
    expect(Segment::where('child_id', $w->childA->id)->where('surah_no', 67)->count())->toBe(6);
});

test('mushaf = real pages: 562 Al-Mulk + basmala; overlay toggles; At-Tawbah has no basmala; no listen buttons without a reciter', function () {
    World::quran();
    $w = World::make();
    $this->actingAs($w->parentA);
    $basmala = app(Settings::class)->get('quran_basmala');
    $t = Livewire::test(Mushaf::class, ['child' => $w->childA])->call('goPage', 562)
        ->assertSee('سورة الملك')->assertSee(mb_chr(0xF023), false)->assertSee("\u{06DD}١", false)->assertSee('٥٦٢') // UPDATE-03 W6: KFGQPC basmala glyph + DK ayah marker
        ->assertDontSee('شغّل السورة')->assertDontSee('نزّل سورة');   // no reciter installed → no listen buttons
    $t->call('toggleOverlay')->assertSee('ثبات الحفظ: مخفي')->call('toggleOverlay')->assertSee('ثبات الحفظ: ظاهر');
    $ayah1 = DB::table('ayat')->where(['surah_no' => 9, 'ayah_no' => 1])->value('text_uthmani');
    $html = Livewire::test(Mushaf::class, ['child' => $w->childA])->call('goSurah', 9)->html();
    expect(substr_count($html, $basmala))->toBe(0)->and($html)->toContain($ayah1);
    expect($w->parentA->fresh()->pref('mushaf_last')['page'])->toBe(187);   // last page remembered
});

test('W4 pages: 604 pages, page 1 = Al-Fatiha 1–7, page 2 starts at 2:1, each page shows exactly its ayat, flip and follow', function () {
    World::quran();
    $w = World::make();
    $m = app(MushafData::class);
    expect(DB::table('ayat')->distinct()->count('page'))->toBe(604);
    $p1 = $m->page(1);
    expect(array_map(fn ($a) => $a['s'].':'.$a['a'], $p1['ayat']))->toBe(['1:1', '1:2', '1:3', '1:4', '1:5', '1:6', '1:7']);
    expect($m->page(2)['ayat'][0]['s'].':'.$m->page(2)['ayat'][0]['a'])->toBe('2:1');
    foreach ([1, 2, 50, 187, 300, 562, 604] as $p) {
        $ids = DB::table('ayat')->where('page', $p)->orderBy('id')->get(['surah_no', 'ayah_no'])->map(fn ($r) => $r->surah_no.':'.$r->ayah_no)->all();
        expect(array_map(fn ($a) => $a['s'].':'.$a['a'], $m->page($p)['ayat']))->toBe($ids);
    }
    $this->actingAs($w->parentA);
    $t = Livewire::test(Mushaf::class, ['child' => $w->childA])->call('goPage', 235);
    $last = end($m->page(235)['ayat']);
    $next = DB::table('ayat')->where('id', '>', DB::table('ayat')->where(['surah_no' => $last['s'], 'ayah_no' => $last['a']])->value('id'))->orderBy('id')->first();
    $t->call('flip', 1)->assertSet('page', 236);
    expect($m->pageOf($next->surah_no, $next->ayah_no))->toBe(236);
    // follow-the-recitation: Yusuf 78 is on another page than 69 → goAyah flips
    $t->call('goAyah', 12, 69);
    $p69 = $t->get('page');
    $t->call('goAyah', 12, 78)->assertSet('page', $m->pageOf(12, 78));
    expect($m->pageOf(12, 78))->toBeGreaterThan($p69);
    // spread: odd page on the right first
    $t->call('setSpread', true)->call('goPage', 562)->assertSee('٥٦١')->assertSee('٥٦٢');
});

test('split editor suggests cuts and saves; non-owner is forbidden', function () {
    World::quran(words: true);
    $w = World::make();
    $this->actingAs($w->teacherA);
    $t = Livewire::test(SplitEditor::class, ['child' => $w->childA, 'surah' => 2])->call('choose', 282)->call('suggest');
    expect($t->get('cuts'))->not->toBeEmpty();
    $t->call('save');
    expect(Segment::where('child_id', $w->childA->id)->where('surah_no', 2)->where('ayah_from', 282)->where('ayah_to', 282)->count())->toBe(count($t->get('cuts')) + 1);
    $this->actingAs($w->teacherB)->get("/app/{$w->childA->id}/split/2")->assertForbidden();
});
