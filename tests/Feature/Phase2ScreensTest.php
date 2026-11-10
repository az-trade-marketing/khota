<?php

use App\Livewire\App\Mushaf;
use App\Livewire\App\SplitEditor;
use App\Livewire\App\SurahCard;
use App\Livewire\App\SurahMap;
use Livewire\Livewire;
use Tests\Support\World;

test('surah map renders juz filters and the card changes size for the owner', function () {
    World::quran();
    $w = World::make();
    $this->actingAs($w->teacherA);
    Livewire::test(SurahMap::class, ['child' => $w->childA])->assertSee('خريطة السور')->assertSee('الناس')
        ->call('setFilter', 'j29')->assertSee('الملك')->call('setFilter', 'all')->call('more')->assertSee('المرسلات');
    Livewire::test(SurahCard::class, ['child' => $w->childA, 'surah' => 67])->assertSee('سورة الملك')
        ->call('setSize', 5)->assertDispatched('map-changed');
    expect(\App\Models\Segment::where('child_id', $w->childA->id)->where('surah_no', 67)->count())->toBe(6);
});

test('mushaf page 562 renders Al-Mulk with basmala header; overlay toggles; At-Tawbah has no basmala', function () {
    World::quran();
    $w = World::make();
    $this->actingAs($w->parentA);
    $basmala = app(\App\Services\Settings::class)->get('quran_basmala');
    $t = Livewire::test(Mushaf::class, ['child' => $w->childA])->call('goPage', 562)
        ->assertSee('سورة الملك')->assertSee($basmala)->assertSee('﴿١﴾')
        ->assertDontSee('شغّل السورة')->assertDontSee('نزّل السورة');   // no reciter installed → no listen buttons
    $t->call('toggleOverlay')->assertSee('لون الحفظ: مقفول')->call('toggleOverlay')->assertSee('لون الحفظ: شغال');
    $ayah1 = \DB::table('ayat')->where(['surah_no' => 9, 'ayah_no' => 1])->value('text_uthmani');
    $html = Livewire::test(Mushaf::class, ['child' => $w->childA])->call('goSurah', 9)->html();
    expect(substr_count($html, $basmala))->toBe(0)->and($html)->toContain($ayah1);
    expect($w->parentA->fresh()->pref('mushaf_last')['surah'])->toBe(9);   // last position remembered
});

test('split editor suggests cuts and saves; non-owner is forbidden', function () {
    World::quran(words: true);
    $w = World::make();
    $this->actingAs($w->teacherA);
    $t = Livewire::test(SplitEditor::class, ['child' => $w->childA, 'surah' => 2])->call('choose', 282)->call('suggest');
    expect($t->get('cuts'))->not->toBeEmpty();
    $t->call('save');
    expect(\App\Models\Segment::where('child_id', $w->childA->id)->where('surah_no', 2)->where('ayah_from', 282)->where('ayah_to', 282)->count())->toBe(count($t->get('cuts')) + 1);
    $this->actingAs($w->teacherB)->get("/app/{$w->childA->id}/split/2")->assertForbidden();
});
