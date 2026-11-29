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

        if ($user->hasTwoFactorEnabled()) {
            $verifiedUserId = $request->hasSession()
                ? (int) $request->session()->get('admin_2fa_verified_user_id', 0)
                : 0;

            if ($verifiedUserId !== (int) $user->id) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'مطلوب التحقق الثنائي (2FA) لإتمام الدخول.',
                    ], 403);
                }

                auth()->guard('web')->logout();
                if ($request->hasSession()) {
                    $request->session()->regenerateToken();
                    $request->session()->put('admin_2fa_pending', [
                        'user_id' => (int) $user->id,
                        'remember' => false,
                        'expires_at' => now()->addMinutes(10)->timestamp,
                    ]);
                }

                return redirect()->route('admin.two-factor.challenge');
            }
        }

        return $next($request);
    }
}
