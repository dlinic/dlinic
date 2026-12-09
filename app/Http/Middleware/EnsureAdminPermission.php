<?php

namespace App\Http\Middleware;

use App\Support\AdminAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(AdminAccess::requestAllowed($request),
            403, __('ليس لديك الصلاحية اللازمة لتنفيذ هذا الإجراء.'));

        return $next($request);
    }
}
