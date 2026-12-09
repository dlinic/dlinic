<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use Illuminate\Http\Response;

/**
 * Serves the mobile screens' JS translations (lang/<locale>/mobile.php) as one cacheable script.
 *
 * They used to be printed inside every page (about 400 KB of each ~500 KB page), so every tab
 * switch downloaded and parsed them again. The URL carries a version of the file, so the app
 * keeps it until the translations change.
 */
class MobileTranslationsController
{
    public function show(string $locale): Response
    {
        abort_unless(self::isSupported($locale), 404);

        $body = 'window.__translations = '.json_encode(
            trans('mobile', [], $locale),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ).';';

        return response($body, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** The script's URL, versioned by the translation file so a change is picked up at once. */
    public static function url(string $locale): string
    {
        $locale = self::isSupported($locale) ? $locale : config('app.fallback_locale', 'ar');
        $file = lang_path($locale.'/mobile.php');
        $version = is_file($file) ? substr(md5((string) filemtime($file).':'.filesize($file)), 0, 10) : '0';

        return url('/mobile-i18n/'.$locale.'.js').'?v='.$version;
    }

    private static function isSupported(string $locale): bool
    {
        return preg_match('/^[a-z]{2}$/', $locale) === 1 && is_file(lang_path($locale.'/mobile.php'));
    }
}
