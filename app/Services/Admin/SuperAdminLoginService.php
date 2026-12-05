<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class SuperAdminLoginService
{
    private const MAX_ACCOUNT_IP_ATTEMPTS = 5;

    private const MAX_IP_ATTEMPTS = 15;

    private const MAX_ACCOUNT_ATTEMPTS = 20;

    private const LOCKOUT_DECAY_SECONDS = 300;

    private const ACCOUNT_LOCKOUT_DECAY_SECONDS = 900;

    private static ?string $dummyHash = null;

    public function login(
        string $login,
        string $password,
        bool $remember,
        ?string $ip = null,
        ?Request $request = null,
    ): array {
        $resolvedRequest = $request ?? (app()->bound('request') ? request() : null);
        $clientIp = $ip ?: ($resolvedRequest?->ip() ?: '127.0.0.1');
        $normalizedLogin = trim($login);
        $loginType = filter_var($normalizedLogin, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $accountIpKey = 'admin-login:'.Str::transliterate(Str::lower($normalizedLogin)).'|'.$clientIp;
        $ipKey = 'admin-login-ip:'.$clientIp;
        $accountKey = 'admin-login-account:'.Str::transliterate(Str::lower($normalizedLogin));

        // Enforce rate limits before any database query or credential check.
        if (RateLimiter::tooManyAttempts($accountIpKey, self::MAX_ACCOUNT_IP_ATTEMPTS)) {
            return [
                'status' => 'throttled',
                'seconds' => RateLimiter::availableIn($accountIpKey),
            ];
        }

        if (RateLimiter::tooManyAttempts($ipKey, self::MAX_IP_ATTEMPTS)) {
            return [
                'status' => 'throttled',
                'seconds' => RateLimiter::availableIn($ipKey),
            ];
        }

        if (RateLimiter::tooManyAttempts($accountKey, self::MAX_ACCOUNT_ATTEMPTS)) {
            return [
                'status' => 'throttled',
                'seconds' => RateLimiter::availableIn($accountKey),
            ];
        }

        $user = User::where($loginType, $normalizedLogin)->first();

        // Always perform a password hash verification to prevent timing-based user enumeration.
        $dummyHash = self::$dummyHash ??= Hash::make('__dummy_timing_protection__');
        $passwordMatches = Hash::check($password, $user?->password ?: $dummyHash);

        // Return a uniform failure response without disclosing existence, role, or suspension state.
        if (! $user || ! $passwordMatches || ! $user->isSuperAdmin() || $user->is_suspended) {
            RateLimiter::hit($accountIpKey, self::LOCKOUT_DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::LOCKOUT_DECAY_SECONDS);
            RateLimiter::hit($accountKey, self::ACCOUNT_LOCKOUT_DECAY_SECONDS);

            return ['status' => 'failed'];
        }

        if ($user->requiresTwoFactorRecovery()) {
            RateLimiter::hit($accountIpKey, self::LOCKOUT_DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::LOCKOUT_DECAY_SECONDS);
            RateLimiter::hit($accountKey, self::ACCOUNT_LOCKOUT_DECAY_SECONDS);
            app(TwoFactorAuthenticationService::class)->beginRecovery($user, $resolvedRequest);

            return ['status' => 'two_factor_recovery_required'];
        }

        if ($user->hasTwoFactorEnabled()) {
            RateLimiter::clear($accountIpKey);
            RateLimiter::clear($accountKey);

            if ($resolvedRequest && $resolvedRequest->hasSession()) {
                $resolvedRequest->session()->forget(['admin_2fa_verified_user_id', 'admin_2fa_verified_version', 'admin_2fa_setup_secret']);
                $resolvedRequest->session()->regenerate(true);
                $resolvedRequest->session()->put('admin_2fa_pending', [
                    'user_id' => (int) $user->id,
                    'security_version' => (string) $user->security_version,
                    'remember' => $remember,
                    'expires_at' => now()->addMinutes(10)->timestamp,
                ]);
            }

            return ['status' => 'two_factor_required'];
        }

        if (auth()->guard('web')->attempt([$loginType => $normalizedLogin, 'password' => $password], $remember)) {
            RateLimiter::clear($accountIpKey);
            RateLimiter::clear($accountKey);

            if ($resolvedRequest && $resolvedRequest->hasSession()) {
                $resolvedRequest->session()->regenerate(true);
                $resolvedRequest->session()->forget(['admin_2fa_pending', 'admin_2fa_verified_user_id', 'admin_2fa_verified_version', 'admin_2fa_setup_secret']);
            }

            return ['status' => 'success'];
        }

        RateLimiter::hit($accountIpKey, self::LOCKOUT_DECAY_SECONDS);
        RateLimiter::hit($ipKey, self::LOCKOUT_DECAY_SECONDS);
        RateLimiter::hit($accountKey, self::ACCOUNT_LOCKOUT_DECAY_SECONDS);

        return ['status' => 'failed'];
    }

    public function logout(?Request $request = null): void
    {
        $resolvedRequest = $request ?? (app()->bound('request') ? request() : null);

        auth()->guard('web')->logout();

        if ($resolvedRequest && $resolvedRequest->hasSession()) {
            $resolvedRequest->session()->forget([
                'admin_2fa_pending',
                'admin_2fa_verified_user_id',
                'admin_2fa_verified_version',
                'admin_2fa_setup_secret',
            ]);
            $resolvedRequest->session()->invalidate();
            $resolvedRequest->session()->regenerateToken();
        }
    }
}
