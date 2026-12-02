<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $user = $request->user('web');
        $verified = \App\Support\AdminSessionSecurity::hasVerifiedTwoFactor($user, $request);
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        \Illuminate\Support\Facades\Auth::guard('web')->logoutOtherDevices($validated['password']);
        \App\Support\UserSessionSecurity::renew($user, $request, $verified);

        return back()->with('status', 'password-updated');
    }
}
