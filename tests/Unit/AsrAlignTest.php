<?php

use App\Services\Asr\Aligner;
use App\Services\Asr\ArabicNorm;

/** UPDATE-04 W7: normalisation + alignment with fixed examples. */
test('normalisation: Uthmani and imlāʾī spellings meet', function () {
    expect(ArabicNorm::word('ٱلْكِتَٰبِ'))->toBe(ArabicNorm::word('الْكِتَابِ'))
        ->and(ArabicNorm::word('ٱلصَّلَوٰةَ'))->toBe(ArabicNorm::word('الصلاة'))
        ->and(ArabicNorm::word('شَىْءٍ'))->toBe(ArabicNorm::word('شيء'))
        ->and(ArabicNorm::word('تَبَٰرَكَ'))->toBe('تبارك')
        ->and(ArabicNorm::word('ٱلَّذِى'))->toBe('الذي')
        ->and(ArabicNorm::sim(ArabicNorm::word('ٱلرَّحْمَٰنِ'), ArabicNorm::word('الرحمن')))->toBeGreaterThanOrEqual(Aligner::MATCH);
});

function exp_(string $s): array
{
    return array_map(fn ($w, $i) => ['a' => 1, 'w' => $i + 1, 'text' => $w], explode(' ', $s), array_keys(explode(' ', $s)));
}
function heard_(string $s, int $gapAt = -1): array
{
    $t = 0;

    return array_map(function ($w, $i) use (&$t, $gapAt) {
        $t += $i === $gapAt ? 4000 : 300;
        $o = ['text' => $w, 't0' => $t, 't1' => $t + 250];
        $t += 250;

        return $o;
    }, explode(' ', $s), array_keys(explode(' ', $s)));
}

test('perfect recitation → all ok, confidence 1, no events', function () {
    $r = Aligner::align(exp_('تَبَٰرَكَ ٱلَّذِى بِيَدِهِ ٱلْمُلْكُ وَهُوَ عَلَىٰ كُلِّ شَىْءٍ قَدِيرٌ'), heard_('تبارك الذي بيده الملك وهو على كل شيء قدير'));
    expect(array_column($r['words'], 'v'))->toBe(array_fill(0, 9, 'ok'))->and($r['confidence'])->toBe(1.0)
        ->and(Aligner::events($r['words'], $r['hesitations']))->toBe([]);
});

test('omitted run = ONE «نسيان»; substitution; repeated word and long pause = «تردد»', function () {
    $e = exp_('تَبَٰرَكَ ٱلَّذِى بِيَدِهِ ٱلْمُلْكُ وَهُوَ عَلَىٰ كُلِّ شَىْءٍ قَدِيرٌ');
    // «وهو على» skipped
    $r = Aligner::align($e, heard_('تبارك الذي بيده الملك كل شيء قدير'));
    expect(array_column($r['words'], 'v'))->toBe(['ok', 'ok', 'ok', 'ok', 'missed', 'missed', 'ok', 'ok', 'ok'])
        ->and(Aligner::events($r['words'], $r['hesitations']))->toBe([['i' => 4, 'type' => 'forget']]);
    // a near miss (ASR spelling) → «unsure»: shown to the reviewer, not an error
    $r = Aligner::align(exp_('وَلَقَدْ زَيَّنَّا ٱلسَّمَآءَ ٱلدُّنْيَا بِمَصَٰبِيحَ'), heard_('ولقد زينا السماء أدن بمصابيح'));
    expect($r['words'][3]['v'])->toBe('unsure')->and(Aligner::events($r['words'], $r['hesitations']))->toBe([]);
    // «الملك» → «الحمد» (wrong word)
    $r = Aligner::align($e, heard_('تبارك الذي بيده الحمد وهو على كل شيء قدير'));
    expect($r['words'][3]['v'])->toBe('wrong')->and(Aligner::events($r['words'], $r['hesitations']))->toBe([['i' => 3, 'type' => 'forget']]);
    // «بيده بيده» repeated → hesitation, not an error of the word
    $r = Aligner::align($e, heard_('تبارك الذي بيده بيده الملك وهو على كل شيء قدير'));
    expect(array_column($r['words'], 'v'))->toBe(array_fill(0, 9, 'ok'))->and(array_values(array_column(Aligner::events($r['words'], $r['hesitations']), 'type')))->toBe(['hesitate']);
    // a 4 s pause before «كل»
    $r = Aligner::align($e, heard_('تبارك الذي بيده الملك وهو على كل شيء قدير', 6));
    expect($r['hesitations'])->toBe([6 => 'pause']);
});

test('a short missed run at the very START (ASR start loss, e.g. the basmala) is «unsure», not «نسيان»', function () {
    $r = Aligner::align(exp_('بِسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ ٱلْحَمْدُ لِلَّهِ رَبِّ ٱلْعَٰلَمِينَ'), heard_('الحمد لله رب العالمين'));
    expect(array_slice(array_column($r['words'], 'v'), 0, 4))->toBe(['unsure', 'unsure', 'unsure', 'unsure'])
        ->and(Aligner::events($r['words'], $r['hesitations']))->toBe([]);
});

test('mostly unmatched audio → low confidence (never a random grade)', function () {
    $r = Aligner::align(exp_('تَبَٰرَكَ ٱلَّذِى بِيَدِهِ ٱلْمُلْكُ وَهُوَ عَلَىٰ كُلِّ شَىْءٍ قَدِيرٌ'), heard_('السلام عليكم ورحمة الله'));
    expect($r['confidence'])->toBeLessThan(0.4);
});
