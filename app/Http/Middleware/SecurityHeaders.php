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
 * HTML responses get a nonce-based Content-Security-Policy: scripts run only from this site,
 * the listed services, or a <script nonce> tag; inline onclick="" no longer runs (views use
 * data-on-click, see resources/js/csp-actions.js). CSP_ENFORCE=false in .env turns blocking
 * back into report-only without a deploy (then php artisan config:cache).
 */
class SecurityHeaders
{
    /** Paymob's hosted checkout (iframe and the subscription redirect). */
    private const PAYMOB = 'https://accept.paymob.com https://*.paymob.com';

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(16));
        Vite::useCspNonce($nonce);
        $request->attributes->set('csp_nonce', $nonce);
        if (app()->bound('view')) {
            app('view')->share('cspNonce', $nonce);
        }
        // PHPFlasher (admin toasts) uses these for its own scripts and styles; without them it makes up
        // another nonce that this policy does not allow, and every admin toast is blocked.
        $request->headers->set('X-PHPFlasher-Script-Nonce', $nonce);
        $request->headers->set('X-PHPFlasher-Style-Nonce', $nonce);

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
            $enforce = (bool) config('security.csp_enforce', true);
            $paymob = self::PAYMOB;
            $csp = implode('; ', [
                "default-src 'self'",
                // Alpine evaluates its x-data / @click expressions, which needs unsafe-eval.
                // gstatic: Firebase push scripts; jsdelivr: Chart.js and Alpine on two pages.
                "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval' https://www.gstatic.com https://cdn.jsdelivr.net",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://maxcdn.bootstrapcdn.com https://cdnjs.cloudflare.com",
                "font-src 'self' data: https://fonts.gstatic.com https://maxcdn.bootstrapcdn.com https://cdnjs.cloudflare.com",
                "img-src 'self' data: blob: https:",
                // Videos and voice notes come from the file storage; calls use the camera stream.
                "media-src 'self' data: blob: mediastream: https:",
                "connect-src 'self' ws: wss: https:",
                // Google Maps: the branch location map.
                "frame-src 'self' {$paymob} https://maps.google.com https://www.google.com",
                "worker-src 'self' blob:",
                "manifest-src 'self'",
                "frame-ancestors 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                // A subscription payment form is redirected to Paymob's checkout.
                "form-action 'self' {$paymob}",
                "report-uri ".route('csp.report', absolute: false),
            ]);
            $response->headers->set($enforce ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only', $csp);
        }

        if ($request->isSecure() && app()->isProduction() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
