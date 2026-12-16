<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockClinicSubdomainOnCentralRoutes
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());
        $portalDomain = strtolower((string) config('tenancy.web_portal_domain', 'localhost'));

        if ($portalDomain !== '' && str_ends_with($host, '.'.$portalDomain)) {
            // Reserved names (www, admin, ...) are never clinics, so they keep the central site.
            $label = substr($host, 0, -strlen('.'.$portalDomain));
            $reserved = array_map(
                static fn (mixed $item): string => strtolower((string) $item),
                (array) config('tenancy.web_portal_reserved_subdomains', [])
            );
            if (! in_array($label, $reserved, true)) {
                abort(404);
            }
        }

        return $next($request);
    }
}
