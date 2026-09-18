<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProfileRequest;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function edit()
    {
        $admin = auth('web')->user();

        return view('admin.profile.edit', compact('admin'));
    }

    public function update(ProfileRequest $request)
    {
        $admin = auth('web')->user();
        $data = $request->validated();

        if (! $request->filled('password')) {
            unset($data['password']);
        } else {
            $data['password'] = bcrypt($request->password);
        }

        unset($data['old_password']);

        $admin->update($data);

        Toastr()->success(__('auth.profile_updated') ?: __('admins.success_edit'));

        return redirect()->route('admin.profile.edit');
    }
}
