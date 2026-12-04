<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Locale-aware request path matching.
 *
 * Admin pages are served under a LaravelLocalization prefix (e.g. /ar/admin, /en/admin)
 * as well as without one, so a plain $request->is('admin*') silently misses the
 * localized URLs. These helpers match patterns against both the raw path and the
 * path with a leading supported-locale segment stripped.
 */
final class RequestPath
{
    public static function is(Request $request, string ...$patterns): bool
    {
        if ($request->is(...$patterns)) {
            return true;
        }

        $path = self::withoutLocale($request);

        foreach ($patterns as $pattern) {
            if (Str::is(trim($pattern, '/'), $path)) {
                return true;
            }
        }

        return false;
    }

    public static function isAdmin(Request $request): bool
    {
        return self::is($request, 'admin', 'admin/*');
    }

    public static function withoutLocale(Request $request): string
    {
        $path = trim(rawurldecode($request->path()), '/');
        $segments = $path === '' ? [] : explode('/', $path);

        if ($segments !== [] && in_array($segments[0], self::supportedLocales(), true)) {
            array_shift($segments);
        }

        return $segments === [] ? '/' : implode('/', $segments);
    }

    /**
     * @return array<int, string>
     */
    private static function supportedLocales(): array
    {
        $locales = config('laravellocalization.supportedLocales', []);

        return is_array($locales) ? array_map('strval', array_keys($locales)) : [];
    }
}
