<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsDoctor
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || $user->staff_type !== 'doctor') {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء. هذا الإجراء مخصص للطبيب مالك العيادة فقط.'
            ], 403);
        }
        return $next($request);
    }
}
