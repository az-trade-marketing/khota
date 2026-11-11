<?php

namespace App\Http\Controllers;

use App\Services\Settings;

/** PWA manifest — product identity from «هوية البرنامج» (UPDATE-01 W8), Dar name in the description. */
class ManifestController extends Controller
{
    public function __invoke(Settings $settings)
    {
        return response()->json([
            'name' => \App\Services\Brand::name(),
            'short_name' => \App\Services\Brand::name(),
            'description' => \App\Services\Brand::tagline().' · '.$settings->get('dar_name'),
            'lang' => 'ar',
            'dir' => 'rtl',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#F7F5EF',
            'theme_color' => '#123B2E',
            'icons' => [
                ['src' => \App\Services\Brand::icon('icon-192'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => \App\Services\Brand::icon('icon-512'), 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => \App\Services\Brand::icon('icon-maskable-512'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [['name' => 'تسميع', 'url' => '/app'], ['name' => 'أولادي', 'url' => '/parent']],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_UNICODE);
    }
}
