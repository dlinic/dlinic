<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Admin\TwoFactorAuthenticationService;
use App\Support\AdminSessionSecurity;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    /**
     * Handle an incoming request.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('يجب تسجيل الدخول كمسؤول للنظام.'),
                ], 401);
            }

            return redirect()->route('admin.login');
        }

        if (! $user->isSuperAdmin()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('غير مصرح بالوصول إلى لوحة التحكم المركزية للسوبر أدمن.'),
                ], 403);
            }
            abort(403, __('غير مصرح بالوصول إلى لوحة التحكم المركزية للسوبر أدمن.'));
        }

        if ($user->is_suspended) {
            auth()->guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('تم إيقاف حسابك من قبل إدارة المنصة.'),
                ], 403);
            }

            return redirect()->route('admin.login')->withErrors([
                'login' => __('تم إيقاف حسابك من قبل إدارة المنصة.'),
            ]);
        }

        if ($user->requiresTwoFactorRecovery()) {
            app(TwoFactorAuthenticationService::class)->beginRecovery($user, $request);
            $message = __('admin.messages.two_factor_recovery_required');

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 403);
            }

            return redirect()->route('admin.login')->withErrors(['login' => $message]);
        }

        if (! AdminSessionSecurity::hasVerifiedTwoFactor($user, $request)) {
            auth()->guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->forget(['admin_2fa_verified_user_id', 'admin_2fa_verified_version', 'admin_2fa_setup_secret']);
                $request->session()->regenerate(true);
                $request->session()->regenerateToken();
                $request->session()->put('admin_2fa_pending', [
                    'user_id' => (int) $user->id,
                    'security_version' => (string) $user->security_version,
                    'remember' => false,
                    'expires_at' => now()->addMinutes(10)->timestamp,
                ]);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('مطلوب التحقق الثنائي (2FA) لإتمام الدخول.'),
                ], 403);
            }

            return redirect()->route('admin.two-factor.challenge');
        }

        if (config('auth.admin_require_two_factor', true) && ! $user->hasTwoFactorEnabled()) {
            $allowedSetupRoutes = [
                'admin.profile.edit',
                'admin.profile.two-factor.prepare',
                'admin.profile.two-factor.confirm',
                'admin.logout',
                'logout',
            ];

            if (! $request->routeIs($allowedSetupRoutes)) {
                $message = __('admin.messages.two_factor_setup_required');

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                    ], 403);
                }

                return redirect()->route('admin.profile.edit')
                    ->with('warning', $message);
            }
        }

        return $next($request);
    }
}
