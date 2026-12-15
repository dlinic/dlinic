<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Marks an old API route as deprecated (RFC 8594 / 9745 headers), pointing callers at its
 * replacement, so clients still using it can be found and moved before it is removed.
 * Usage: ->middleware('deprecated:/api/v1/auth/staff/login')
 */
class MarkDeprecatedRoute
{
    /** Announced removal date for the legacy /api/staff/* and /api/patient/* routes. */
    private const SUNSET = 'Wed, 30 Jun 2027 00:00:00 GMT';

    public function handle(Request $request, Closure $next, ?string $replacement = null): Response
    {
        $response = $next($request);

        $response->headers->set('Deprecation', 'true');
        $response->headers->set('Sunset', self::SUNSET);
        if ($replacement) {
            $response->headers->set('Link', '<'.url($replacement).'>; rel="successor-version"');
        }

        return $response;
    }
}
