<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PackageRequest;
use App\Models\Feature;
use App\Models\Package;
use App\Services\Admin\PackageService;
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
        $features = Feature::active()->get();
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
        $package->load(['features', 'billings.clinic']);
        return view('admin.packages.show', compact('package'));
    }

    /**
     * Show the form for editing the specified package.
     */
    public function edit(Package $package)
    {
        $features = Feature::active()->get();
        $package->load('features');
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
        $deleted = $this->packageService->delete($package);

        if (!$deleted) {
            toastr()->error(__('packages.cannot_delete_in_use'));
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
        if (Gate::has('packages.edit') && !Gate::allows('packages.edit')) {
            return response()->json(['success' => false, 'message' => 'غير مسموح'], 403);
        }

        $updatedPackage = $this->packageService->toggleStatus($package, (bool) $request->is_active);

        return response()->json([
            'success'   => true,
            'message'   => __('packages.status_updated'),
            'is_active' => $updatedPackage->is_active,
        ]);
    }
}
