<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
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

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'يجب تسجيل الدخول كمسؤول للنظام.',
                ], 401);
            }
            return redirect()->route('admin.login');
        }

        if (!$user->isSuperAdmin()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح بالوصول إلى لوحة التحكم المركزية للسوبر أدمن.',
                ], 403);
            }
            abort(403, 'غير مصرح بالوصول إلى لوحة التحكم المركزية للسوبر أدمن.');
        }

        if ($user->is_suspended) {
            auth()->guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'تم إيقاف حسابك من قبل إدارة المنصة.',
                ], 403);
            }

            return redirect()->route('admin.login')->withErrors([
                'login' => 'تم إيقاف حسابك من قبل إدارة المنصة.',
            ]);
        }

        return $next($request);
    }
}
