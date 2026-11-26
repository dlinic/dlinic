<?php

namespace Modules\Clinic\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Clinic\Http\Requests\PackageRequest;
use Modules\Clinic\Models\Feature;
use Modules\Clinic\Models\Package;
use Modules\Clinic\Services\PackageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PackageController extends Controller
{
    protected PackageService $packageService;

    public function __construct(PackageService $packageService)
    {
        $this->packageService = $packageService;
    }

    /**
     * Display a listing of commercial packages.
     */
    public function index(Request $request)
    {
        $packages = $this->packageService->getPaginated([
            'search'        => $request->search,
            'status'        => $request->status,
            'billing_cycle' => $request->billing_cycle,
        ]);

        return view('admin.packages.index', compact('packages'));
    }

    /**
     * Show the form for creating a new package.
     */
    public function create()
    {
        $features = Feature::active()->select(['id', 'name', 'key'])->get();
        return view('admin.packages.create', compact('features'));
    }

    /**
     * Store a newly created package in storage.
     */
    public function store(PackageRequest $request)
    {
        $this->packageService->store($request->validated());

        toastr()->success(__('packages.success_add'));
        return redirect()->route('admin.packages.index');
    }

    /**
     * Display the specified package details, its features, and subscribed clinics.
     */
    public function show(Package $package)
    {
        $package->load([
            'features:id,name,key,is_active',
            'billings:id,clinic_id,package_id,starts_at,ends_at',
            'billings.clinic:id,name,doctor_name',
        ]);
        return view('admin.packages.show', compact('package'));
    }

    /**
     * Show the form for editing the specified package.
     */
    public function edit(Package $package)
    {
        $features = Feature::active()->select(['id', 'name', 'key'])->get();
        $package->load(['features:id']);
        return view('admin.packages.edit', compact('package', 'features'));
    }

    /**
     * Update the specified package in storage.
     */
    public function update(PackageRequest $request, Package $package)
    {
        $this->packageService->update($package, $request->validated());

        toastr()->success(__('packages.success_edit'));
        return redirect()->route('admin.packages.index');
    }

    /**
     * Remove the specified package from storage if not in use.
     */
    public function destroy(Package $package)
    {
        $result = $this->packageService->delete($package);

        if ($result === 'deactivated') {
            toastr()->warning(__('packages.success_deactivated_instead_of_delete'));
            return redirect()->route('admin.packages.index');
        }

        toastr()->success(__('packages.success_delete'));
        return redirect()->route('admin.packages.index');
    }

    /**
     * Toggle package status (Active / Inactive) via AJAX.
     */
    public function toggleStatus(Request $request, Package $package)
    {
        $updatedPackage = $this->packageService->toggleStatus($package, (bool) $request->is_active);

        return response()->json([
            'success'   => true,
            'message'   => __('packages.status_updated'),
            'is_active' => $updatedPackage->is_active,
        ]);
    }
}
