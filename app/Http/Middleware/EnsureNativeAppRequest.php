<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * UX / surface-visibility filter only — NOT a security boundary.
 *
 * Keeps the mobile application screens (the WebView UI used by the NativePHP
 * app) out of the public website for casual browser visitors. Because client
 * headers (`X-Native-App`, `X-NativePHP`, `User-Agent`) and path exemptions
 * (`*callback*`, `*webhook*`) can be spoofed or matched by any HTTP client,
 * NEVER rely on this middleware for authentication, authorization, or tenant
 * isolation. Real access control MUST always be enforced by `auth:sanctum`,
 * session guards, `ensure.clinic.token`, role/permission middleware, and
 * webhook HMAC verification.
 */
class EnsureNativeAppRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isNativeAppRequest($request) || $this->isExempt($request)) {
            return $next($request);
        }

        $publicSiteUrl = trim((string) config('clinicapps.public_site_url', ''));

        // If a marketing site (or any other public site) is configured, send
        // normal web visitors there instead of showing the app-only page.
        if ($request->path() === '/' && $publicSiteUrl !== '') {
            return redirect()->away($publicSiteUrl);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'code' => 'APP_ONLY',
                'message' => 'This service is available inside the Dlinic mobile app only.',
            ], 404);
        }

        return response()->view(
            'public.app-only',
            [],
            $request->path() === '/' ? 200 : 404
        );
    }

    private function isNativeAppRequest(Request $request): bool
    {
        // Local development and tests keep the old preview behaviour.
        if (app()->environment(['local', 'testing'])) {
            return true;
        }

        $previewToken = trim((string) config('clinicapps.mobile_preview_token', ''));
        $providedToken = (string) $request->query('preview_token', '');

        if ($previewToken !== '' && $providedToken !== '' && hash_equals($previewToken, $providedToken)) {
            return true;
        }

        $userAgent = (string) $request->userAgent();

        // NativePHP sets this flag inside the shipped Android/iOS runtime.
        if ((bool) config('nativephp-internal.running', false)) {
            return true;
        }

        // UX-only heuristic: these headers and User-Agent are client-controlled
        // and trivially spoofable. Do not treat a true return value as proof of
        // an authentic mobile binary or an authorized user.
        return $request->header('X-Native-App') === '1'
            || $request->header('X-NativePHP') === '1'
            || $request->header('X-NativePHP-Req-Id') !== null
            || str_contains($userAgent, 'NativePHP');
    }

    /**
     * Payment providers and webhooks must reach their handlers from outside the
     * app without the native headers.
     *
     * Note: Broad wildcard path matching (`*callback*`, `*webhook*`) is safe
     * ONLY because this middleware is a UX visibility filter; every exempt
     * endpoint must enforce its own cryptographic signature / auth checks.
     */
    private function isExempt(Request $request): bool
    {
        return $request->is('*callback*')
            || $request->is('*webhook*')
            || $request->is('mobile/doctor-admin/subscription/payment-return*')
            // A tapped download link reaches the server without the app's headers; these
            // routes check the signed-in patient or staff member and file ownership themselves.
            || $request->is('mobile/profile/prescriptions/*/download')
            || $request->is('mobile/profile/lab-reports/*/download');
    }
}
