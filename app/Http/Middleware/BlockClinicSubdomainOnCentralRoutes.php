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
            abort(404);
        }

        return $next($request);
    }
}
