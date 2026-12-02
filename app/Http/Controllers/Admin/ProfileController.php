<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProfileRequest;
use App\Services\Admin\SuperAdminProfileService;
use App\Services\Admin\TwoFactorAuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly SuperAdminProfileService $profileService,
        private readonly ?TwoFactorAuthenticationService $twoFactorService = null,
    ) {}

    public function edit(Request $request): View
    {
        $admin = auth('web')->user();
        $twoFactor = $this->twoFactor();
        $setupSecret = $request->session()->get('admin_2fa_setup_secret');
        $qrCodeSvg = (! $admin->hasTwoFactorEnabled() && is_string($setupSecret) && $setupSecret !== '')
            ? $twoFactor->getQrCodeSvg($admin, $setupSecret)
            : null;

        return view('admin.profile.edit', compact('admin', 'setupSecret', 'qrCodeSvg'));
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $admin = $request->user('web');
        $verified = \App\Support\AdminSessionSecurity::hasVerifiedTwoFactor($admin, $request);
        $this->profileService->update($admin, $request->validated());
        if ($request->filled('password')) {
            auth('web')->logoutOtherDevices((string) $request->input('password'));
            \App\Support\UserSessionSecurity::renew($admin, $request, $verified);
        }

        Toastr()->success(__('auth.profile_updated') ?: __('admins.success_edit'));

        return redirect()->route('admin.profile.edit');
    }

    public function prepareTwoFactor(Request $request): RedirectResponse
    {
        $admin = auth('web')->user();
        if ($admin->hasTwoFactorEnabled()) {
            return redirect()->route('admin.profile.edit');
        }

        $secret = $this->twoFactor()->generateSecret();
        $request->session()->put('admin_2fa_setup_secret', $secret);

        return redirect()->route('admin.profile.edit')->with('status', 'two-factor-prepared');
    }

    public function confirmTwoFactor(Request $request): RedirectResponse
    {
        $admin = auth('web')->user();
        $secret = (string) $request->session()->get('admin_2fa_setup_secret', '');

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'two_factor_code' => ['required', 'string', 'max:20'],
        ], [
            'current_password.required' => __('admin.messages.profile_current_pw_required_2fa'),
            'two_factor_code.required' => __('admin.messages.profile_2fa_code_required'),
        ]);

        if (! Hash::check((string) $validated['current_password'], (string) $admin->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('admin.messages.profile_current_pw_invalid'),
            ]);
        }

        if ($secret === '') {
            throw ValidationException::withMessages([
                'two_factor_code' => __('admin.messages.profile_2fa_session_expired'),
            ]);
        }

        $recoveryCodes = $this->twoFactor()->enableForUser(
            $admin,
            $secret,
            (string) $validated['two_factor_code'],
            $request->ip()
        );

        $request->session()->forget('admin_2fa_setup_secret');
        \App\Support\UserSessionSecurity::renew($admin, $request, true);
        $request->session()->flash('two_factor_recovery_codes', $recoveryCodes);

        Toastr()->success(__('admin.messages.profile_2fa_enabled'));

        return redirect()->route('admin.profile.edit');
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $admin = auth('web')->user();
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ], [
            'current_password.required' => __('admin.messages.profile_current_pw_required'),
        ]);

        if (! Hash::check((string) $validated['current_password'], (string) $admin->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('admin.messages.profile_current_pw_invalid'),
            ]);
        }

        $recoveryCodes = $this->twoFactor()->regenerateRecoveryCodes($admin, $request->ip());
        \App\Support\UserSessionSecurity::renew($admin, $request, true);
        $request->session()->flash('two_factor_recovery_codes', $recoveryCodes);

        Toastr()->success(__('admin.messages.profile_recovery_regenerated'));

        return redirect()->route('admin.profile.edit');
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $admin = auth('web')->user();
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'two_factor_code' => ['required', 'string', 'max:32'],
        ], [
            'current_password.required' => __('admin.messages.profile_current_pw_required'),
            'two_factor_code.required' => __('admin.messages.profile_2fa_disable_code_required'),
        ]);

        if (! Hash::check((string) $validated['current_password'], (string) $admin->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('admin.messages.profile_current_pw_invalid'),
            ]);
        }

        if (! $this->twoFactor()->verifyLoginChallenge($admin, (string) $validated['two_factor_code'], $request->ip())) {
            throw ValidationException::withMessages([
                'two_factor_code' => __('admin.messages.profile_2fa_code_invalid'),
            ]);
        }

        $this->twoFactor()->disableForUser($admin, $admin, $request->ip());
        \App\Support\UserSessionSecurity::renew($admin, $request, false);

        Toastr()->warning(__('admin.messages.profile_2fa_disabled'));

        return redirect()->route('admin.profile.edit');
    }

    private function twoFactor(): TwoFactorAuthenticationService
    {
        return $this->twoFactorService ?? app(TwoFactorAuthenticationService::class);
    }
}
