<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProfileRequest;
use App\Services\Admin\SuperAdminProfileService;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private readonly SuperAdminProfileService $profileService) {}
    public function edit()
    {
        $admin = auth('web')->user();

        return view('admin.profile.edit', compact('admin'));
    }

    public function update(ProfileRequest $request)
    {
        $this->profileService->update(auth('web')->user(), $request->validated());

        Toastr()->success(__('auth.profile_updated') ?: __('admins.success_edit'));

        return redirect()->route('admin.profile.edit');
    }
}
