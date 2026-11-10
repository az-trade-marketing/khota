<?php

// Static grep gates (CLAUDE.md §10, PERFORMANCE-BUDGET §2).

function khota_files(array $dirs, string $pattern): array
{
    $out = [];
    foreach ($dirs as $d) {
        $base = base_path($d);
        if (! is_dir($base)) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (preg_match($pattern, $f->getFilename())) {
                $out[] = $f->getPathname();
            }
        }
    }

    return $out;
}

test('no native alert/confirm/prompt in views and js', function () {
    $bad = [];
    foreach (khota_files(['resources/views', 'resources/js', 'app'], '/\.(php|js)$/') as $f) {
        $src = file_get_contents($f);
        if (preg_match('/(?<![\w.$])(window\.)?(alert|confirm|prompt)\s*\(/', $src) && ! str_contains($f, 'StaticGuardsTest')) {
            $bad[] = $f;
        }
        if (preg_match('/wire:confirm/', $src)) {
            $bad[] = $f.' (wire:confirm uses native confirm)';
        }
    }
    expect($bad)->toBe([]);
});

test('no flex containers with gap (Chrome < 84)', function () {
    $bad = [];
    foreach (khota_files(['resources/views', 'app'], '/\.php$/') as $f) {
        preg_match_all('/class="([^"]*)"/', file_get_contents($f), $m);
        foreach ($m[1] as $cls) {
            $c = ' '.preg_replace('/\{\{.*?\}\}/', ' ', $cls).' ';
            if (preg_match('/\s(inline-)?flex\s/', $c) && preg_match('/\s(gap|gap-x|gap-y)-/', $c)) {
                $bad[] = basename($f).': '.$cls;
            }
        }
        if (preg_match('/display:\s*(inline-)?flex[^"]*gap\s*:/', file_get_contents($f))) {
            $bad[] = basename($f).': inline style flex+gap';
        }
    }
    expect($bad)->toBe([]);
});

test('dompdf is never used', function () {
    expect(file_get_contents(base_path('composer.json')))->not->toContain('dompdf');
});

test('no google fonts CDN', function () {
    $bad = [];
    foreach (khota_files(['resources/views', 'resources/css'], '/\.(php|css)$/') as $f) {
        if (str_contains(file_get_contents($f), 'fonts.googleapis')) {
            $bad[] = $f;
        }
    }
    expect($bad)->toBe([]);
});
