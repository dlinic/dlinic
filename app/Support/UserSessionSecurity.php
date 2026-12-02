<?php

namespace App\Support;

use App\Models\AdminSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

final class UserSessionSecurity
{
    // Only call after credential authentication or an authorized sensitive change.
    public static function bind(User $user, Request $request): void
    {
        if (! $request->hasSession()) {
            return;
        }

        self::revokeCurrent($user, $request);
        $request->session()->forget(['admin_2fa_verified_user_id', 'admin_2fa_verified_version', 'admin_2fa_setup_secret', 'admin_session_token', 'auth.password_confirmed_at']);
        $request->session()->put([
            'auth_user_id' => (int) $user->id,
            'auth_security_version' => (string) $user->security_version,
            'password_hash_web' => Auth::guard('web')->hashPasswordForCookie($user->getAuthPassword()),
        ]);

        if ($user->isSuperAdmin()) {
            $token = Str::random(64);
            AdminSession::create([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'token_hash' => hash('sha256', $token),
                'security_version' => $user->security_version,
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 2000),
                'last_activity' => now(),
            ]);
            $request->session()->put('admin_session_token', $token);
        }
    }

    public static function renew(User $user, Request $request, bool $twoFactorVerified): void
    {
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();
        self::bind($user, $request);
        if ($twoFactorVerified && $user->hasTwoFactorEnabled()) {
            AdminSessionSecurity::markTwoFactorVerified($user, $request);
        }
    }

    public static function revokeCurrent(User $user, Request $request): void
    {
        $token = $request->hasSession() ? $request->session()->get('admin_session_token') : null;
        if (is_string($token) && $token !== '') {
            AdminSession::where('user_id', $user->id)->where('token_hash', hash('sha256', $token))
                ->whereNull('revoked_at')->update(['revoked_at' => now()]);
        }
    }
}
