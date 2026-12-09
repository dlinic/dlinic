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
                'message' => __('غير مصرح بهذا الإجراء. هذا الإجراء مخصص للطبيب مالك العيادة فقط.')
            ], 403);
        }

        $tokenAbilities = is_array($user->currentAccessToken()?->abilities ?? null)
            ? $user->currentAccessToken()->abilities
            : [];
        if ((bool) $user->must_change_password || in_array('auth:force-password-change', $tokenAbilities, true)) {
            return response()->json([
                'success'    => false,
                'error_code' => 'PASSWORD_CHANGE_REQUIRED',
                'message'    => __('يجب تغيير كلمة المرور المؤقتة قبل استخدام التطبيق.'),
            ], 403);
        }

        return $next($request);
    }
}
