<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Concerns\SerializesMobileApiPayload;
use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\MobileLocaleResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

class LocaleController extends Controller
{
    use SerializesMobileApiPayload;

    /**
     * Switch mobile application locale and persist to session & cookie.
     */
    public function setLocale(Request $request, ?string $locale = null): JsonResponse|RedirectResponse
    {
        $isJsonRequest = $request->isMethod('post') || $request->wantsJson();

        $themeMode = $request->input('theme_mode');
        if ($themeMode && in_array($themeMode, ['light', 'dark'], true)) {
            session(['theme_mode' => $themeMode]);
            cookie()->queue(cookie('myclinic_theme_mode', $themeMode, 60 * 24 * 365));
        }

        session(['myclinic_preferences_configured' => true]);
        cookie()->queue(cookie('myclinic_preferences_configured', '1', 60 * 24 * 365));

        $multiLanguageEnabled = app(\App\Services\Admin\ClinicFeatureService::class)->isMultiLanguageEnabled();
        if (! $multiLanguageEnabled) {
            $locale = 'ar';
            session(['locale' => 'ar']);
            cookie()->queue(cookie('mobile_locale', 'ar', 60 * 24 * 365));
            App::setLocale('ar');
            LaravelLocalization::setLocale('ar');

            $user = $this->currentUser($request);
            if ($user) {
                $updates = ['locale' => 'ar'];
                if ($themeMode && in_array($themeMode, ['light', 'dark'], true)) {
                    $updates['theme_mode'] = $themeMode;
                }
                try {
                    $user->update($updates);
                    if (method_exists($user, 'globalProfile') && $user->globalProfile) {
                        $user->globalProfile->update($updates);
                    }
                } catch (\Throwable $e) {
                }
            }

            if ($isJsonRequest) {
                return $this->mobileApiResponse(new MobileLocaleResource([
                    'success' => false,
                    'status' => 'disabled',
                    'locale' => 'ar',
                    'direction' => 'rtl',
                    'message' => 'Multi-language feature is disabled.',
                ]), 403);
            }

            return redirect()->route('mobile.onboarding', ['lang' => 'ar']);
        }

        $locale = $locale ?? $request->input('locale', 'ar');
        $supported = array_keys(config('laravellocalization.supportedLocales', ['ar' => [], 'en' => []]));

        if (! in_array($locale, $supported, true)) {
            $locale = 'ar';
        }

        session([
            'locale' => $locale,
        ]);
        cookie()->queue(cookie('mobile_locale', $locale, 60 * 24 * 365));

        $user = $this->currentUser($request);
        if ($user) {
            $updates = ['locale' => $locale];
            if ($themeMode && in_array($themeMode, ['light', 'dark'], true)) {
                $updates['theme_mode'] = $themeMode;
            }
            try {
                $user->update($updates);
                if (method_exists($user, 'globalProfile') && $user->globalProfile) {
                    $user->globalProfile->update($updates);
                }
            } catch (\Throwable $e) {
            }
        }

        App::setLocale($locale);
        LaravelLocalization::setLocale($locale);

        $direction = LaravelLocalization::getCurrentLocaleDirection() ?? ($locale === 'ar' ? 'rtl' : 'ltr');

        if ($isJsonRequest) {
            return $this->mobileApiResponse(new MobileLocaleResource([
                'success' => true,
                'status' => 'success',
                'locale' => $locale,
                'direction' => $direction,
            ]));
        }

        $redirectParam = $request->query('redirect') ?? $request->input('redirect');
        if ($redirectParam && is_string($redirectParam) && str_starts_with($redirectParam, '/') && ! str_starts_with($redirectParam, '//')) {
            $parsedRedirect = parse_url($redirectParam);
            $path = $parsedRedirect['path'] ?? '/mobile/onboarding';
            $query = [];
            if (isset($parsedRedirect['query'])) {
                parse_str($parsedRedirect['query'], $query);
            }
            $query['lang'] = $locale;
            $queryString = '?'.http_build_query($query);

            return redirect()->to($path.$queryString);
        }

        $backUrl = $request->headers->get('referer') ?? url()->previous();
        if ($backUrl) {
            $parsedUrl = parse_url($backUrl);
            if ($parsedUrl === false) {
                return redirect()->route('mobile.onboarding', ['lang' => $locale]);
            }

            $refererHost = $parsedUrl['host'] ?? null;
            $appHost = $request->getHost();

            // Strictly validate same host if host is present in referer URL
            if ($refererHost !== null && ! hash_equals(strtolower($appHost), strtolower($refererHost))) {
                return redirect()->route('mobile.onboarding', ['lang' => $locale]);
            }

            // Reject invalid schemes (e.g., javascript:, data:)
            if (isset($parsedUrl['scheme']) && ! in_array(strtolower($parsedUrl['scheme']), ['http', 'https'], true)) {
                return redirect()->route('mobile.onboarding', ['lang' => $locale]);
            }

            $path = $parsedUrl['path'] ?? '/mobile';

            // Avoid redirect loops if referer was a set-locale endpoint
            if (str_contains($path, '/set-locale') || str_contains($path, '/locale')) {
                return redirect()->route('mobile.onboarding', ['lang' => $locale]);
            }

            // Ensure path is internal and does not start with protocol-relative '//'
            if (! str_starts_with($path, '/') || str_starts_with($path, '//')) {
                return redirect()->route('mobile.onboarding', ['lang' => $locale]);
            }

            $query = [];
            if (isset($parsedUrl['query'])) {
                parse_str($parsedUrl['query'], $query);
            }

            // Always update or append lang query parameter to guarantee new locale precedence
            $query['lang'] = $locale;
            unset($query['locale']);

            $queryString = '?'.http_build_query($query);
            $fragment = isset($parsedUrl['fragment']) ? '#'.$parsedUrl['fragment'] : '';

            return redirect()->to($path.$queryString.$fragment);
        }

        return redirect()->route('mobile.onboarding', ['lang' => $locale]);
    }

    /**
     * The signed-in patient or staff member. The app's patient session is not a Laravel
     * guard, so it is resolved the same way the other mobile screens do it.
     */
    private function currentUser(Request $request): ?\Illuminate\Database\Eloquent\Model
    {
        $user = auth('patient')->user() ?? auth('staff')->user() ?? auth()->user();
        if ($user) {
            return $user;
        }

        try {
            return app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient($request);
        } catch (\Throwable) {
            return null;
        }
    }
}
