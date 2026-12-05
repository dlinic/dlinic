<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the mobile application screens (the WebView UI used by the NativePHP
 * app) out of the public website. Only requests that come from the installed
 * app, local development, or an explicitly signed preview token may pass.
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

        return $request->header('X-Native-App') === '1'
            || $request->header('X-NativePHP') === '1'
            || $request->header('X-NativePHP-Req-Id') !== null
            || str_contains($userAgent, 'NativePHP');
    }

    /**
     * Payment providers and webhooks must reach their handlers from outside the
     * app without the native headers.
     */
    private function isExempt(Request $request): bool
    {
        return $request->is('*callback*')
            || $request->is('*webhook*')
            || $request->is('mobile/doctor-admin/subscription/payment-return*');
    }
}
