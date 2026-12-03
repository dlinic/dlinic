<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Symfony\Component\HttpFoundation\Response;

class SetApiLocale
{
    /**
     * Resolve the API locale without relying on session or cookies.
     *
     * Precedence: ?lang/?locale -> Accept-Language -> authenticated user locale -> 'ar'.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        App::setLocale($locale);

        if (class_exists(LaravelLocalization::class)) {
            try {
                LaravelLocalization::setLocale($locale);
            } catch (\Throwable) {
                // API routes are stateless; ignore localization driver failures.
            }
        }

        return $next($request);
    }

    private function resolveLocale(Request $request): string
    {
        $featureService = app(\App\Services\Admin\ClinicFeatureService::class);

        if (! $featureService->isMultiLanguageEnabled()) {
            return 'ar';
        }

        $supported = $this->supportedLocales();

        $queryLocale = $request->query('lang') ?? $request->query('locale');
        if (is_string($queryLocale)) {
            $normalized = $this->normalizeLocale($queryLocale, $supported);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        $acceptLanguage = $request->headers->get('Accept-Language');
        if (is_string($acceptLanguage) && $acceptLanguage !== '') {
            foreach (explode(',', $acceptLanguage) as $languageRange) {
                $tag = trim(explode(';', $languageRange, 2)[0]);
                $normalized = $this->normalizeLocale($tag, $supported);
                if ($normalized !== null) {
                    return $normalized;
                }
            }
        }

        $user = $request->user();
        if ($user !== null) {
            $userLocale = $user->locale ?? null;
            if (is_string($userLocale)) {
                $normalized = $this->normalizeLocale($userLocale, $supported);
                if ($normalized !== null) {
                    return $normalized;
                }
            }
        }

        return 'ar';
    }

    /**
     * @return array<int, string>
     */
    private function supportedLocales(): array
    {
        $configured = config('laravellocalization.supportedLocales', ['ar' => [], 'en' => []]);
        $locales = is_array($configured) ? array_keys($configured) : ['ar', 'en'];

        $locales = array_map(static fn ($locale): string => strtolower((string) $locale), $locales);

        return $locales === [] ? ['ar', 'en'] : $locales;
    }

    /**
     * @param  array<int, string>  $supported
     */
    private function normalizeLocale(string $locale, array $supported): ?string
    {
        $locale = strtolower(str_replace('_', '-', trim($locale)));

        if ($locale === '') {
            return null;
        }

        $primary = explode('-', $locale)[0];

        return in_array($primary, $supported, true) ? $primary : null;
    }
}
