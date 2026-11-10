<?php

use App\Models\Reciter;
use App\Services\Audio\AudioImporter;
use Illuminate\Support\Facades\DB;
use Tests\Support\World;

function beeps(string $dir): void
{
    @mkdir($dir, 0775, true);
    foreach (['001001' => 2, '001002' => 2, '114001' => 3] as $n => $sec) {
        exec(sprintf('%s -hide_banner -loglevel error -y -f lavfi -i "sine=frequency=440:duration=%d" -ac 1 -b:a 64k %s', config('khota.ffmpeg'), $sec, escapeshellarg("$dir/$n.mp3")));
    }
}

test('audio import: 3 beep files (partial), transcoded low/std, durations, timings validated, report', function () {
    World::quran();
    World::make();
    $tmp = sys_get_temp_dir().'/khota-audio-test-'.uniqid();
    config(['khota.audio_store' => "$tmp/store"]);
    beeps("$tmp/src");
    file_put_contents("$tmp/t.json", json_encode([
        ['surah' => 1, 'ayah' => 2, 'segments' => [[0, 1, 0, 400], [1, 2, 400, 900], [2, 3, 900, 1500], [3, 4, 1500, 1900]]],
        ['surah' => 114, 'ayah' => 1, 'segments' => [[0, 1, 0, 500], [1, 2, 600, 9000]]],   // end after duration → dropped
    ]));
    $imp = app(AudioImporter::class);
    expect(fn () => $imp->import('test-beep', "$tmp/src", []))->toThrow(RuntimeException::class);   // missing ayat without --allow-partial
    $r = app(AudioImporter::class)->import('test-beep', "$tmp/src", ['allow_partial' => true, 'timings' => "$tmp/t.json", 'parallel' => 2]);
    expect($r->ayat_available)->toBe(3)->and($r->active)->toBeTrue()
        ->and(is_file("$tmp/store/test-beep/low/001001.mp3"))->toBeTrue()->and(is_file("$tmp/store/test-beep/std/114001.mp3"))->toBeTrue();
    $d = DB::table('ayah_audio')->where(['surah_no' => 114, 'ayah_no' => 1])->value('duration_ms');
    expect($d)->toBeGreaterThan(2800)->toBeLessThan(3300);
    expect(DB::table('ayah_audio_words')->count())->toBe(1)->and($r->import_report['timings_dropped'])->toBe(1);
    exec('rm -rf '.escapeshellarg($tmp));
});

test('timings validation rules', function () {
    expect(AudioImporter::validateTimings([[1, 0, 100], [2, 100, 200]], 2, 1000))->not->toBeNull()
        ->and(AudioImporter::validateTimings([[1, 0, 100]], 2, 1000))->toBeNull()                 // 50 % < 80 %
        ->and(AudioImporter::validateTimings([[1, 200, 300], [2, 100, 200]], 2, 1000))->toBeNull() // decreasing
        ->and(AudioImporter::validateTimings([[1, 0, 100], [3, 100, 200]], 2, 1000))->toBeNull();  // word outside the ayah
});
