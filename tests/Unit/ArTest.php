<?php

use App\Support\Ar;
use App\Support\Phone;

test('arabic-indic digits and numbers', function () {
    expect(Ar::digits('2026'))->toBe('٢٠٢٦')
        ->and(Ar::num(8.5))->toBe('٨٫٥')
        ->and(Ar::num(10.0))->toBe('١٠')
        ->and(Ar::num(7.25))->toBe('٧٫٢٥')
        ->and(Ar::pct(91))->toBe('٩١٪')
        ->and(Ar::toWestern('٠١٠١٢٣٤٥٦٧٨'))->toBe('01012345678');
});

test('arabic normalisation for search', function () {
    expect(Ar::normalize('إبراهيم'))->toBe(Ar::normalize('ابراهيم'))
        ->and(Ar::normalize('سورة'))->toBe('سوره')
        ->and(Ar::normalize('الضُّحَى'))->toBe('الضحي');
});

test('egyptian mobile normaliser', function () {
    expect(Phone::normalize('01012345670'))->toBe('01012345670')
        ->and(Phone::normalize('+20 101 234 5670'))->toBe('01012345670')
        ->and(Phone::normalize('00201012345670'))->toBe('01012345670')
        ->and(Phone::normalize('٠١١٢٣٤٥٦٧٨٩'))->toBe('01123456789')
        ->and(Phone::normalize('01312345678'))->toBeNull()
        ->and(Phone::normalize('01011111111'))->toBeNull()
        ->and(Phone::wa('01012345670'))->toBe('201012345670');
});
