<?php

use App\Services\Quran\MushafData;
use Tests\Support\Cmap;
use Tests\Support\World;

test('KFGQPC: all 114 surah codepoints exist in BOTH surah fonts (cmap), symbols mapped; spot checks from the rendering', function () {
    $map = config('quran-fonts.surah');
    expect(count($map))->toBe(114)->and($map[1])->toBe(0xFC45)->and($map[22])->toBe(0xFB51)->and($map[67])->toBe(0xFB94)->and($map[114])->toBe(0xFBEB);
    foreach (['surah-header.ttf', 'surah-name-color-v4.ttf'] as $f) {
        $cmap = Cmap::codepoints(public_path('fonts/kfgqpc/'.$f));
        $missing = array_filter($map, fn ($c) => ! isset($cmap[$c]));
        expect($missing)->toBe([], "$f missing surah glyphs");
    }
    expect(config('quran-fonts.symbols'))->toBe(['basmala' => 0xF023, 'juz' => 0xF05F, 'hizb' => 0xF07E, 'rub' => 0xF083, 'thumn' => 0xF084]);
});

test('KFGQPC files ship byte-for-byte (EULA: no modification/subsetting/conversion) + licence texts present', function () {
    foreach (['surah-header.ttf', 'surah-name-color-v4.ttf', 'quran-symbols.woff2'] as $f) {
        expect(hash_file('sha256', public_path('fonts/kfgqpc/'.$f)))->toBe(hash_file('sha256', base_path('docs/inbox/update-03-ref/fonts/'.$f)));
    }
    foreach (['KFGQPC-fonts.txt', 'OFL-1.1.txt', 'DigitalKhatt-V2-NOTICE.txt', 'OFL-Cairo.txt'] as $l) {
        expect(is_file(resource_path('licenses/'.$l)))->toBeTrue();
    }
});

test('basmala: stripped from ayah 1 only at render (surahs ≠ 1, 9); the stored Tanzil text stays verbatim', function () {
    World::quran();
    $m = app(MushafData::class);
    $b = $m->basmala();
    $stored = DB::table('ayat')->where(['surah_no' => 2, 'ayah_no' => 1])->value('text_uthmani');
    expect(str_starts_with($stored, $b))->toBeTrue();
    $p2 = collect($m->page(2)['ayat'])->firstWhere('a', 1);
    expect(str_contains($p2['t'], $b))->toBeFalse()->and(trim($p2['t']))->not->toBe('');
    $f = collect($m->page(1)['ayat'])->firstWhere('a', 1);
    expect(str_starts_with($f['t'], $b))->toBeTrue(); // Al-Fatiha: the basmala IS ayah 1
    $t = collect($m->page(187)['ayat'])->firstWhere(fn ($a) => $a['s'] === 9 && $a['a'] === 1);
    expect($t['t'])->toBe(DB::table('ayat')->where(['surah_no' => 9, 'ayah_no' => 1])->value('text_uthmani')); // At-Tawba: none
    // the page shows the calligraphic basmala glyph for 2, never for 1 / 9
    // UPDATE-07 W2: the surah head is frame A (inline SVG + «سورة …» text) — the KFGQPC colour band glyph is gone
    $this->get('/mushaf/2')->assertSee(mb_chr(0xF023), false)->assertSee('khota-sf', false)->assertSee('سورة&#x2002;البقرة', false)
        ->assertDontSee(mb_chr(config('quran-fonts.surah')[2]), false);
    $this->get('/mushaf/1')->assertDontSee(mb_chr(0xF023), false);
    $this->get('/mushaf/187')->assertDontSee(mb_chr(0xF023), false);
});

test('UI font is Cairo everywhere (CSS, Tailwind, PDFs); ayah text = Digital Khatt with Amiri Quran fallback', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    expect($css)->toContain("font-family: 'Cairo'")->toContain("body { font-family: 'Cairo'")->toContain('/fonts/digitalkhatt-v2.woff2')
        ->toContain(".fx-rich .font-quran { font-family: 'Digital Khatt', 'Amiri Quran', serif; }") // UPDATE-03 W8: rich font only on good connections
        ->and(file_get_contents(base_path('tailwind.config.js')))->toContain("quran: ['\"Amiri Quran\"'")
        ->and(file_get_contents(resource_path('views/pdf/layout.blade.php')))->toContain('font-family: cairo');
});
