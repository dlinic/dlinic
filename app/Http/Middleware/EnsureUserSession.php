<?php

namespace App\Http\Middleware;

use App\Models\AdminSession;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');
        if (! $user instanceof User || ! $request->hasSession()) {
            return $next($request);
        }

        // Fresh state also prevents a cached guard/model from restoring revoked access.
        $current = $user->fresh();
        $version = $request->session()->get('auth_security_version');
        $valid = $current && ! $current->is_suspended
            && (int) $request->session()->get('auth_user_id') === (int) $current->id
            && is_string($version) && hash_equals((string) $current->security_version, $version);

        if ($valid && $current->isSuperAdmin()) {
            $token = $request->session()->get('admin_session_token');
            $sessions = AdminSession::where('user_id', $current->id)
                ->where('token_hash', hash('sha256', is_string($token) ? $token : ''))
                ->where('security_version', $version)->whereNull('revoked_at')
                ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime')));
            $valid = is_string($token) && $sessions->exists();
            if ($valid) {
                $sessions->update(['last_activity' => now()]);
            }
        }

        if (! $valid) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('sessions.expired')], $current?->is_suspended ? 403 : 401);
            }

            return redirect()->route($user->isSuperAdmin() || $request->routeIs('admin.*') ? 'admin.login' : 'login')
                ->withErrors(['login' => __('sessions.expired')]);
        }

        Auth::guard('web')->setUser($current);

        return $next($request);
    }
}
