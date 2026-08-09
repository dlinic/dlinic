<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminRequest;
use App\Models\User;

class AdminController extends Controller
{
    public function index()
    {
        $admins = User::get();
        return view('admin.admins.index', compact('admins'));
    } //end of index

    public function create()
    {
        return view('admin.admins.create');
    } //end of create

    public function store(AdminRequest $request)
    {
        $request->merge(['password' => bcrypt($request->password)]);
        User::create($request->validated());

        Toastr()->success(__('admins.success_add'));
        return redirect()->route('admin.admins.index');
    } //end of store

    public function edit(User $admin)
    {


        return view('admin.admins.edit', compact('admin'));
    } //end of Ediit

    public function update(AdminRequest $request, User $admin)
    {

        //password
        $data = $request->validated();

        if (! $request->filled('password')) {
            unset($data['password']);
        } else {
            $data['password'] = bcrypt($request->password);
        }

        unset($data['old_password']);

        $admin->update($data);

        Toastr()->success(__('admins.success_edit'));
        return redirect()->route('admin.admins.index');
    } //end of update

    public function destroy(User $admin)
    {

        $admin->delete();
        Toastr()->success(__('admins.success_delete'));
        return redirect()->route('admin.admins.index');
    } //end of destroy
}
