<?php

namespace App\Services;

/**
 * Product identity (UPDATE-01 W8/W9): name «خُطا» (Latin "Khota"), optional logo + primary colour — owner only.
 * The Dar's own name/logo stay separate (Settings dar_*). The AZ credit + dedication lines are fixed and NOT part of this.
 */
class Brand
{
    public const DEFAULT_NAME = 'خُطا';

    public const DEFAULT_LATIN = 'Khota';

    public const DEFAULT_PRIMARY = '#123B2E';

    private static function s(): Settings
    {
        return app(Settings::class);
    }

    public static function name(): string
    {
        return (string) (self::s()->get('product_name_ar') ?: self::DEFAULT_NAME);
    }

    public static function latin(): string
    {
        return (string) (self::s()->get('product_name_en') ?: self::DEFAULT_LATIN);
    }

    public static function tagline(): string
    {
        return self::name().' — حفظ القرآن خطوة بخطوة';
    }

    public static function primary(): string
    {
        return (string) (self::s()->get('product_primary') ?: self::DEFAULT_PRIMARY);
    }

    /** Public URL of the product logo (cache-busted) or null → text wordmark. */
    public static function logo(): ?string
    {
        $p = self::s()->get('product_logo');

        return $p ? '/storage/'.$p.'?v='.self::s()->get('product_logo_v', 1) : null;
    }

    public static function logoPath(): ?string
    {
        $p = self::s()->get('product_logo');

        return $p && is_file(storage_path('app/public/'.$p)) ? storage_path('app/public/'.$p) : null;
    }

    /** Icon URL (generated from the logo) or the built-in default set. */
    public static function icon(string $name): string
    {
        $v = self::s()->get('product_logo_v');

        return $v && is_file(storage_path("app/public/brand/$name.png")) ? "/storage/brand/$name.png?v=$v" : "/icons/$name.png";
    }
}
