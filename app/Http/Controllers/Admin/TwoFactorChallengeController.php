<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\TwoFactorAuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 300;

    private const MAX_ACCOUNT_ATTEMPTS = 10;

    private const ACCOUNT_LOCKOUT_SECONDS = 900;

    private const MAX_ATTEMPTS_PER_CHALLENGE = 8;

    public function __construct(
        private readonly TwoFactorAuthenticationService $twoFactorService,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->resolvePendingUser($request);
        if (! $user) {
            return redirect()->route('admin.login')
                ->withErrors(['login' => __('admin.messages.two_factor_session_expired')]);
        }

        if ($user->requiresTwoFactorRecovery()) {
            return $this->recoveryRequired($request, $user);
        }

        return view('admin.auth.two_factor_challenge', [
            'email' => $user->email,
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->resolvePendingUser($request);
        if (! $user) {
            return redirect()->route('admin.login')
                ->withErrors(['login' => __('admin.messages.two_factor_session_expired')]);
        }

        if ($user->requiresTwoFactorRecovery()) {
            return $this->recoveryRequired($request, $user);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ], [
            'code.required' => __('admin.messages.two_factor_code_required'),
        ]);

        $rateKey = "admin-2fa:{$user->id}|".($request->ip() ?: '127.0.0.1');
        // Account-wide budget that does not reset when the attacker rotates IP addresses.
        $accountKey = "admin-2fa-account:{$user->id}";
        foreach ([[$rateKey, self::MAX_ATTEMPTS], [$accountKey, self::MAX_ACCOUNT_ATTEMPTS]] as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $seconds = RateLimiter::availableIn($key);
                $message = __('admin.messages.two_factor_throttled', ['seconds' => $seconds]);
                toastr()->error($message);

                return redirect()->back()->withErrors(['code' => $message]);
            }
        }

        if (! $this->twoFactorService->verifyLoginChallenge($user, (string) $validated['code'], $request->ip())) {
            RateLimiter::hit($rateKey, self::LOCKOUT_SECONDS);
            RateLimiter::hit($accountKey, self::ACCOUNT_LOCKOUT_SECONDS);

            // Cap attempts per pending login: after too many wrong codes the password step must be redone.
            $pending = (array) $request->session()->get('admin_2fa_pending', []);
            $pending['failed_attempts'] = (int) ($pending['failed_attempts'] ?? 0) + 1;
            if ($pending['failed_attempts'] >= self::MAX_ATTEMPTS_PER_CHALLENGE) {
                $request->session()->forget('admin_2fa_pending');

                return redirect()->route('admin.login')
                    ->withErrors(['login' => __('admin.messages.two_factor_session_expired')]);
            }
            $request->session()->put('admin_2fa_pending', $pending);

            return redirect()->back()->withErrors([
                'code' => __('admin.messages.two_factor_invalid_code'),
            ]);
        }

        RateLimiter::clear($rateKey);
        RateLimiter::clear($accountKey);

        $pending = $request->session()->pull('admin_2fa_pending', []);
        $remember = (bool) ($pending['remember'] ?? false);

        auth()->guard('web')->login($user, $remember);
        $request->session()->regenerate(true);
        \App\Support\AdminSessionSecurity::markTwoFactorVerified($user, $request);

        toastr()->success(__('admin.messages.two_factor_verified'));

        return redirect()->route(\App\Support\AdminAccess::landingRoute(auth('web')->user()));
    }

    private function recoveryRequired(Request $request, User $user): RedirectResponse
    {
        $this->twoFactorService->beginRecovery($user, $request);

        return redirect()->route('admin.login')->withErrors([
            'login' => __('admin.messages.two_factor_recovery_required'),
        ]);
    }

    private function resolvePendingUser(Request $request): ?User
    {
        $pending = $request->session()->get('admin_2fa_pending');
        if (! is_array($pending) || empty($pending['user_id'])) {
            return null;
        }

        $expiresAt = (int) ($pending['expires_at'] ?? 0);
        if ($expiresAt < now()->timestamp) {
            $request->session()->forget('admin_2fa_pending');

            return null;
        }

        $user = User::find((int) $pending['user_id']);
        if (! $user || ! $user->isSuperAdmin() || $user->is_suspended || ! $user->hasTwoFactorEnabled()
            || ! is_string($pending['security_version'] ?? null)
            || ! hash_equals((string) $user->security_version, $pending['security_version'])) {
            $request->session()->forget('admin_2fa_pending');

            return null;
        }

        return $user;
    }
}
