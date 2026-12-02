<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSession;
use App\Models\User;
use App\Support\AdminAccess;
use App\Support\UserSessionSecurity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function index(Request $request): View
    {
        $all = $request->boolean('all');
        abort_if($all && ! AdminAccess::isRoot($request->user('web')), 403);
        $sessions = AdminSession::query()->join('users', 'users.id', '=', 'admin_sessions.user_id')
            ->whereColumn('admin_sessions.security_version', 'users.security_version')
            ->where('users.is_super_admin', true)->where('users.is_suspended', false)
            ->whereNull('admin_sessions.revoked_at')
            ->where('admin_sessions.last_activity', '>=', now()->subMinutes((int) config('session.lifetime')))
            ->when(! $all, fn ($query) => $query->where('admin_sessions.user_id', $request->user('web')->id))
            ->orderByDesc('admin_sessions.last_activity')
            ->select(['admin_sessions.id', 'admin_sessions.user_id', 'admin_sessions.ip_address', 'admin_sessions.user_agent', 'admin_sessions.last_activity', 'admin_sessions.token_hash', 'users.name'])
            ->paginate(20)->withQueryString();
        $currentHash = hash('sha256', (string) $request->session()->get('admin_session_token'));

        return view('admin.sessions.index', compact('sessions', 'currentHash', 'all'));
    }

    public function destroy(Request $request, string $session): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'string', 'current_password:web']]);
        $target = AdminSession::findOrFail($session);
        abort_unless((int) $target->user_id === (int) $request->user('web')->id || AdminAccess::isRoot($request->user('web')), 403);
        $isCurrent = hash_equals($target->token_hash, hash('sha256', (string) $request->session()->get('admin_session_token')));

        $target->getConnection()->transaction(function () use ($target) {
            $target->update(['revoked_at' => now()]);
            // A revoked device must not return using its remember-me cookie.
            User::whereKey($target->user_id)->update(['remember_token' => Str::random(60)]);
        });

        $this->audit($request, 'admin.session_revoked', $target);
        if ($isCurrent) {
            auth('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login');
        }

        return back()->with('status', __('sessions.revoked'));
    }

    public function others(Request $request): RedirectResponse
    {
        $data = $request->validate(['current_password' => ['required', 'string', 'current_password:web']]);
        $user = $request->user('web');
        $verified = \App\Support\AdminSessionSecurity::hasVerifiedTwoFactor($user, $request);
        auth('web')->logoutOtherDevices($data['current_password']);
        UserSessionSecurity::renew($user, $request, $verified);
        $this->audit($request, 'admin.other_sessions_revoked');

        return back()->with('status', __('sessions.others_revoked'));
    }

    private function audit(Request $request, string $action, ?AdminSession $session = null): void
    {
        app(\App\Services\ActivityLogService::class)->log(
            clinicId: null, action: $action, description: __('sessions.revoked'), subject: $session,
            causerType: User::class, causerId: $request->user('web')->id, result: 'success',
            metadata: ['ip_address' => $request->ip()],
        );
    }
}
