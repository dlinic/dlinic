<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class SuperAdminLoginService
{
    public function login(string $login, string $password, bool $remember): array
    {
        $loginType = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $key = 'admin-login:' . Str::lower($login);
        $user = User::where($loginType, $login)->first();

        if ($user && $user->suspended) {
            return ['status' => 'suspended'];
        }

        if ($user && !$user->isSuperAdmin()) {
            return ['status' => 'unauthorized_account'];
        }

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return ['status' => 'throttled', 'seconds' => RateLimiter::availableIn($key)];
        }

        if (auth()->guard('web')->attempt([$loginType => $login, 'password' => $password], $remember)) {
            $authenticatedUser = auth()->guard('web')->user();
            if (!$authenticatedUser || !$authenticatedUser->isSuperAdmin()) {
                auth()->guard('web')->logout();
                return ['status' => 'unauthorized_authenticated'];
            }

            if ($authenticatedUser->is_suspended) {
                auth()->guard('web')->logout();
                return ['status' => 'suspended_authenticated'];
            }

            RateLimiter::clear($key);
            return ['status' => 'success'];
        }

        RateLimiter::hit($key, 120);
        return ['status' => 'failed'];
    }

    public function logout(): void
    {
        auth()->guard('web')->logout();
    }
}
