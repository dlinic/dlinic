<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View|RedirectResponse
    {
        if ($request->user()->isSuperAdmin()) {
            return Redirect::route('admin.profile.edit');
        }

        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $trackedFields = array_keys($validated);
        $oldValues = $user->only($trackedFields);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        app(ActivityLogService::class)->log(
            clinicId: null,
            action: 'user.profile.updated',
            description: "User profile updated for {$user->email}",
            subject: $user,
            causerType: get_class($user),
            causerId: $user->id,
            result: 'success',
            metadata: [
                'email_verification_reset' => $user->wasChanged('email'),
            ],
            oldValues: $oldValues,
            newValues: $user->only($trackedFields),
        );

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        // Panel accounts must use the administrator lifecycle safeguards.
        abort_if($request->user()->isSuperAdmin(), 403, __('admins.cannot_delete_self'));

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $oldValues = $user->only(['id', 'name', 'email']);

        app(ActivityLogService::class)->log(
            clinicId: null,
            action: 'user.account.deleted',
            description: "User account deleted for {$user->email}",
            subject: $user,
            causerType: get_class($user),
            causerId: $user->id,
            result: 'success',
            oldValues: $oldValues,
            newValues: [],
        );

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
