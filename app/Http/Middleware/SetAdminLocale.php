<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keep the admin panel locale aware without forcing a locale prefix in the URL.
 *
 * The admin routes are intentionally served from /admin/* so route caching and
 * bookmarked links cannot 404. The current locale still comes from the existing
 * session/cookie selection (Arabic by default), so translations are preserved.
 */
class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = LaravelLocalization::getCurrentLocale();

        if (is_string($locale) && $locale !== '') {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
