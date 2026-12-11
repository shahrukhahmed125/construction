<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Font and asset helpers driven by System Settings.
 */
class ThemeAssets
{
    /**
     * Selectable font families mapped to Google Fonts CSS2 family params.
     *
     * @var array<string, string>
     */
    public const FONTS = [
        'Inter' => 'Inter:wght@400;500;600;700;800',
        'Roboto' => 'Roboto:wght@400;500;700',
        'Poppins' => 'Poppins:wght@400;500;600;700',
        'Open Sans' => 'Open+Sans:wght@400;600;700',
        'Nunito' => 'Nunito:wght@400;600;700;800',
        'Montserrat' => 'Montserrat:wght@400;500;600;700',
        'Work Sans' => 'Work+Sans:wght@400;500;600;700',
    ];

    /**
     * Google Fonts stylesheet URL for the configured family + mono font.
     */
    public static function fontsUrl(): string
    {
        $family = (string) Setting::get('general.font_family', 'Inter');
        $families = [self::FONTS[$family] ?? self::FONTS['Inter'], 'JetBrains+Mono:wght@400;500;600'];

        return 'https://fonts.googleapis.com/css2?family='.implode('&family=', $families).'&display=swap';
    }

    /**
     * CSS font-family stack for the configured family.
     */
    public static function fontStack(): string
    {
        $family = (string) Setting::get('general.font_family', 'Inter');
        $name = array_key_exists($family, self::FONTS) ? $family : 'Inter';

        return "'{$name}', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
    }
}
