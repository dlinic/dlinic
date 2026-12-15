<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline HTTP security headers for every response.
 *
 * Headers already set by a controller (e.g. a stricter X-Frame-Options) are preserved.
 * Sends a nonce-aware Content-Security-Policy-Report-Only header on HTML responses so
 * remaining inline scripts can be audited safely before enforcing CSP blocking.
 */
class SecurityHeaders
{
    /**
     * Public pages with no inline handlers: the policy blocks there instead of only reporting.
     * The rest of the app moves here page by page once its onclick="" handlers are gone.
     */
    private const ENFORCED_ROUTES = ['landing.home', 'landing.preview', 'legal.privacy', 'legal.terms'];

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(16));
        Vite::useCspNonce($nonce);
        $request->attributes->set('csp_nonce', $nonce);
        if (app()->bound('view')) {
            app('view')->share('cspNonce', $nonce);
        }

        $response = $next($request);

        $headers = [
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            // Telehealth pages use camera/microphone (getUserMedia) and maps use geolocation,
            // all from our own origin only.
            'Permissions-Policy' => 'camera=(self), microphone=(self), geolocation=(self), payment=(self), usb=(), browsing-topics=()',
        ];

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        if (
            ($contentType === '' || str_contains($contentType, 'text/html'))
            && ! $response->headers->has('Content-Security-Policy')
            && ! $response->headers->has('Content-Security-Policy-Report-Only')
        ) {
            $enforce = in_array($request->route()?->getName(), self::ENFORCED_ROUTES, true);
            $csp = implode('; ', [
                "default-src 'self'",
                // Alpine evaluates its x-data / @click expressions, which needs unsafe-eval.
                $enforce ? "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'" : "script-src 'self' 'nonce-{$nonce}'",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://maxcdn.bootstrapcdn.com",
                "font-src 'self' data: https://fonts.gstatic.com https://maxcdn.bootstrapcdn.com",
                "img-src 'self' data: blob: https:",
                "connect-src 'self' ws: wss: https:",
                "frame-ancestors 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
            ]);
            $response->headers->set($enforce ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only', $csp);
        }

        if ($request->isSecure() && app()->isProduction() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
