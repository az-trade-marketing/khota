<?php

namespace App\Http\Controllers;

/**
 * /sw.js — generated from the Vite manifest so the precache list always matches the build (≤ 600 KB: shell CSS/JS + fonts + offline page).
 * Pages: network-first, cached per URL (a Mushaf surah is cached the first time it is opened), offline fallback.
 * /build, /fonts, /icons: cache-first. Audio: served from the «نزّل بدون نت» cache when present.
 */
class ServiceWorkerController extends Controller
{
    public function __invoke()
    {
        $manifest = json_decode((string) @file_get_contents(public_path('build/manifest.json')), true) ?: [];
        $assets = [];
        foreach ($manifest as $entry) {
            $assets[] = '/build/'.$entry['file'];
            foreach ($entry['css'] ?? [] as $css) {
                $assets[] = '/build/'.$css;
            }
        }
        $assets = array_values(array_unique(array_merge($assets, ['/fonts/cairo/cairo-arabic-400-normal.woff2', '/fonts/cairo/cairo-arabic-700-normal.woff2', '/fonts/cairo/cairo-latin-400-normal.woff2', '/offline', '/icons/icon-192.png'])));
        $version = substr(md5(json_encode($assets).config('app.version').'|brand-khota-2'), 0, 10); // salt bumped for the «خُطى» rename
        $js = view('pwa.sw', ['assets' => $assets, 'version' => $version])->render();

        return response($js, 200, ['Content-Type' => 'application/javascript; charset=utf-8', 'Cache-Control' => 'no-cache', 'Service-Worker-Allowed' => '/']);
    }
}
