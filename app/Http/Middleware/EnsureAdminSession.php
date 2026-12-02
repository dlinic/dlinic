<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        // Apply the panel's session requirements to every web entry point,
        // including remembered sessions and package routes such as Telescope.
        if ($user instanceof User && $user->isSuperAdmin()) {
            return app(EnsureSuperAdmin::class)->handle($request, $next);
        }

        return $next($request);
    }
}
