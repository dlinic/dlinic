<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Symfony\Component\HttpFoundation\Response;

class SetMobileLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $featureService = app(\App\Services\Admin\ClinicFeatureService::class);
        $multiLanguageEnabled = $featureService->isMultiLanguageEnabled();

        if (! $multiLanguageEnabled) {
            // Feature flag is disabled: strictly enforce Arabic and RTL
            $locale = 'ar';
            session(['locale' => 'ar']);
            App::setLocale('ar');
            LaravelLocalization::setLocale('ar');

            return $next($request);
        }

        $supported = array_keys(config('laravellocalization.supportedLocales', ['ar' => [], 'en' => []]));

        // 1. Check query parameter (?lang= or ?locale=)
        $queryLocale = $request->query('lang') ?? $request->query('locale');
        if (is_string($queryLocale) && in_array($queryLocale, $supported, true)) {
            session(['locale' => $queryLocale]);
            cookie()->queue(cookie('mobile_locale', $queryLocale, 60 * 24 * 365));
            $locale = $queryLocale;
        } else {
            // 2. Check session
            $sessionLocale = session('locale');
            if (is_string($sessionLocale) && in_array($sessionLocale, $supported, true)) {
                $locale = $sessionLocale;
            } else {
                // 3. Check cookie
                $cookieLocale = $request->cookie('mobile_locale');
                if (is_string($cookieLocale) && in_array($cookieLocale, $supported, true)) {
                    $locale = $cookieLocale;
                    session(['locale' => $locale]);
                } else {
                    // 4. Default to Arabic for mobile app
                    $locale = 'ar';
                    session(['locale' => $locale]);
                }
            }
        }

        App::setLocale($locale);
        LaravelLocalization::setLocale($locale);

        return $next($request);
    }
}
