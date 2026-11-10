<?php

namespace App\Http\Controllers;

use App\Services\Settings;

/** PWA manifest (name «خُطى»; dar name in description). Finalised in N4. */
class ManifestController extends Controller
{
    public function __invoke(Settings $settings)
    {
        return response()->json([
            'name' => 'خُطى',
            'short_name' => 'خُطى',
            'description' => 'خُطى — حفظ القرآن خطوة بخطوة · '.$settings->get('dar_name'),
            'lang' => 'ar',
            'dir' => 'rtl',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#F7F5EF',
            'theme_color' => '#123B2E',
            'icons' => [
                ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => '/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [['name' => 'تسميع', 'url' => '/app'], ['name' => 'أولادي', 'url' => '/parent']],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_UNICODE);
    }
}
