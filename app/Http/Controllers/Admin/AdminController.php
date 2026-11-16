<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminIndexRequest;
use App\Http\Requests\Admin\AdminRequest;
use App\Services\Admin\SuperAdminManagementService;
use App\Models\User;

class AdminController extends Controller
{
    public function __construct(private readonly SuperAdminManagementService $superAdminManagementService) {}

    public function index(AdminIndexRequest $request)
    {
        $admins = $this->superAdminManagementService->admins($request->validated());

        return view('admin.admins.index', compact('admins'));
    } //end of index

    public function create()
    {
        return view('admin.admins.create');
    } //end of create

    public function store(AdminRequest $request)
    {
        $this->superAdminManagementService->create($request->validated());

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
        $this->superAdminManagementService->update($admin, $request->validated());

        Toastr()->success(__('admins.success_edit'));
        return redirect()->route('admin.admins.index');
    } //end of update

    public function destroy(User $admin)
    {

        $this->superAdminManagementService->delete($admin);
        Toastr()->success(__('admins.success_delete'));
        return redirect()->route('admin.admins.index');
    } //end of destroy
}
