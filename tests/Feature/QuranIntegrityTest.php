<?php

use App\Services\Quran\QuranImporter;
use Illuminate\Support\Facades\DB;

// docs/QURAN-DATA.md "Verification" — counts and hashes only, never text.

test('quran import passes every integrity check and detects tampering', function () {
    $imp = app(QuranImporter::class);
    $failures = $imp->import(force: true);
    expect($failures)->toBe([]);

    expect(DB::table('ayat')->count())->toBe(6236)
        ->and(DB::table('surahs')->count())->toBe(114)
        ->and(DB::table('ayat')->distinct()->count('page'))->toBe(604)
        ->and(DB::table('ayat')->distinct()->count('juz'))->toBe(30)
        ->and(DB::table('ayat')->distinct()->count('hizb_quarter'))->toBe(240);

    $counts = DB::table('ayat')->selectRaw('surah_no, count(*) c')->groupBy('surah_no')->orderBy('surah_no')->pluck('c')->map(fn ($c) => (int) $c)->all();
    expect($counts)->toBe(QuranImporter::SURAH_COUNTS)->and(array_sum($counts))->toBe(6236);

    // stored text equals the source file byte-for-byte
    [$rows] = QuranImporter::parseText(QuranImporter::defaultTextPath());
    $db = DB::table('ayat')->orderBy('id')->pluck('text_uthmani')->all();
    expect(hash('sha256', implode("\n", array_column($rows, 2))))->toBe(hash('sha256', implode("\n", $db)));

    // structure: page 1 = Al-Fatiha, juz 30 at 78:1, 67:1 on page 562, At-Tawbah / Al-Fatiha have no basmala offset
    expect(DB::table('ayat')->where('page', 1)->distinct()->pluck('surah_no')->all())->toBe([1])
        ->and(DB::table('ayat')->where(['surah_no' => 67, 'ayah_no' => 1])->value('page'))->toBe(562)
        ->and(DB::table('ayat')->where(['surah_no' => 9, 'ayah_no' => 1])->value('text_offset'))->toBe(0)
        ->and(DB::table('ayat')->where(['surah_no' => 1, 'ayah_no' => 1])->value('text_offset'))->toBe(0)
        ->and(DB::table('ayat')->where('ayah_no', 1)->where('text_offset', '>', 0)->count())->toBe(112);

    // every ayah has >= 1 word
    expect(DB::table('ayat')->where('word_count', '<', 1)->count())->toBe(0);

    // tamper detection: change one character → verify fails
    DB::table('ayat')->where('id', 100)->update(['text_uthmani' => DB::raw("text_uthmani || ' '")]);
    expect($imp->verify(false))->toContain('text sha256 mismatch (stored text changed?)');
});

test('word splitter attaches mark-only tokens and records offsets', function () {
    // Synthetic tokens (not Quran text): letters "ب", "ت", standalone pause mark U+06D6, rub mark U+06DE.
    $rub = "\u{06DE}";
    $waqf = "\u{06D6}";
    [$w, $off] = QuranImporter::words("$rub ب ت $waqf ث", 0);
    expect($off)->toBe(0)->and(count($w))->toBe(3)
        ->and($w[0]['text'])->toBe("$rub ب")->and($w[0]['token_from'])->toBe(0)->and($w[0]['token_to'])->toBe(1)
        ->and($w[1]['text'])->toBe("ت $waqf")->and($w[1]['has_waqf'])->toBeTrue()
        ->and($w[2]['has_waqf'])->toBeFalse()
        ->and($w[2]['char_start'])->toBe(8)->and($w[2]['char_end'])->toBe(9);
});
