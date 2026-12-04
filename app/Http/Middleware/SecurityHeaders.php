<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline HTTP security headers for every response.
 *
 * Headers already set by a controller (e.g. a stricter X-Frame-Options) are preserved.
 * A Content-Security-Policy is intentionally NOT sent yet: the Blade views rely on many
 * inline <script>/<style> blocks and inline event handlers, so a meaningful CSP would
 * first require moving them to nonce-based or external assets.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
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

        if ($request->isSecure() && app()->isProduction() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
