<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LocalizationSanitizer;
use Modules\Clinic\Http\Requests\PackageRequest;
use App\Models\Clinic;
use App\Models\Feature;
use App\Models\Package;
use App\Services\Admin\PackageService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Payment\Models\ClinicBilling;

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
        $this->packageService->store($this->localizedPayload($request->validated()));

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
        ]);

        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $package->loadCount('billings');
            $billingsCount = (int) $package->billings_count;
            $billings = $package->billings()
                ->select(['id', 'clinic_id', 'package_id', 'starts_at', 'ends_at'])
                ->with('clinic:id,name,doctor_name')
                ->latest('id')
                ->paginate(15, ['*'], 'billings_page')
                ->withQueryString();
        } else {
            $clinicsById = Clinic::select(['id', 'name', 'doctor_name'])->get()->keyBy('id');
            $collected = collect();

            $tenantManager->forEachDatabase(function () use ($package, $clinicsById, &$collected): void {
                $rows = ClinicBilling::withoutGlobalScopes()
                    ->select(['id', 'clinic_id', 'package_id', 'starts_at', 'ends_at'])
                    ->where('package_id', $package->id)
                    ->latest('id')
                    ->get();

                foreach ($rows as $row) {
                    $row->setRelation('clinic', $clinicsById->get($row->clinic_id));
                    $collected->push($row);
                }
            });

            $sorted = $collected->sortByDesc('id')->values();
            $billingsCount = $sorted->count();
            $perPage = 15;
            $page = LengthAwarePaginator::resolveCurrentPage('billings_page');
            $billings = (new LengthAwarePaginator(
                $sorted->slice(($page - 1) * $perPage, $perPage)->values(),
                $billingsCount,
                $perPage,
                $page,
                [
                    'path' => LengthAwarePaginator::resolveCurrentPath(),
                    'pageName' => 'billings_page',
                ]
            ))->withQueryString();
        }

        return view('admin.packages.show', compact('package', 'billings', 'billingsCount'));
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
        $this->packageService->update($package, $this->localizedPayload($request->validated()));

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

    /**
     * Normalize optional English fields without forcing them on updates.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function localizedPayload(array $data): array
    {
        foreach (['name_en', 'description_en'] as $englishField) {
            if (array_key_exists($englishField, $data)) {
                $data[$englishField] = LocalizationSanitizer::nullableString($data[$englishField]);
            }
        }

        return $data;
    }
}
