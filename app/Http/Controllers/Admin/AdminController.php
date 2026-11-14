<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminRequest;
use App\Models\User;

use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $query = User::where('is_super_admin', true);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $status = $request->status === 'suspended' ? 1 : 0;
            $query->where('is_suspended', $status);
        }

        $admins = $query->latest('id')->paginate(5)->withQueryString();

        return view('admin.admins.index', compact('admins'));
    } //end of index

    public function create()
    {
        return view('admin.admins.create');
    } //end of create

    public function store(AdminRequest $request)
    {
        $data = $request->validated();
        $data['password'] = bcrypt($request->password);
        $data['is_super_admin'] = true;
        User::create($data);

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
