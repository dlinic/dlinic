<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

final class AdminSessionSecurity
{
    public static function hasVerifiedTwoFactor(User $user, Request $request): bool
    {
        if ($user->requiresTwoFactorRecovery()) {
            return false;
        }

        return ! $user->hasTwoFactorEnabled()
            || ($request->hasSession()
                && (int) $request->session()->get('admin_2fa_verified_user_id', 0) === (int) $user->id
                && is_string($request->session()->get('admin_2fa_verified_version'))
                && hash_equals((string) $user->security_version, $request->session()->get('admin_2fa_verified_version')));
    }

    public static function markTwoFactorVerified(User $user, Request $request): void
    {
        $request->session()->put([
            'admin_2fa_verified_user_id' => (int) $user->id,
            'admin_2fa_verified_version' => (string) $user->security_version,
        ]);
    }
}
