<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LocalizationSanitizer;
use Modules\Clinic\Http\Requests\BranchRequest;
use App\Models\Branch;
use App\Models\Clinic;
use App\Services\Admin\BranchService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    protected BranchService $branchService;

    public function __construct(BranchService $branchService)
    {
        $this->branchService = $branchService;
    }

    /**
     * Display a listing of branches with search and filters.
     */
    public function index(Request $request)
    {
        $branches = $this->branchService->getPaginated([
            'search'    => $request->search,
            'status'    => $request->status,
            'clinic_id' => $request->clinic_id,
        ]);

        $clinics = app(\App\Services\Admin\ClinicService::class)->getDropdownOptions();

        return view('admin.branches.index', compact('branches', 'clinics'));
    }

    /**
     * Show the form for creating a new branch.
     */
    public function create(Request $request)
    {
        $clinics = app(\App\Services\Admin\ClinicService::class)->getDropdownOptions();
        $selectedClinicId = $request->query('clinic_id');

        return view('admin.branches.create', compact('clinics', 'selectedClinicId'));
    }

    /**
     * Store a newly created branch in storage.
     */
    public function store(BranchRequest $request)
    {
        $branch = $this->branchService->store($this->localizedPayload($request->validated()));

        toastr()->success(__('branches.success_add'));

        if ($request->has('redirect_to_clinic')) {
            $branch->loadMissing('clinic:id,slug');

            return redirect()->route('admin.clinics.show', $branch->clinic);
        }

        return redirect()->route('admin.branches.index');
    }

    /**
     * Display the specified branch details with its appointments.
     */
    public function show(Branch $branch)
    {
        $branch->load('clinic:id,name,slug');

        app(TenantManager::class)->runForClinicId((int) $branch->clinic_id, function () use ($branch): void {
            $branch->load([
                'appointments' => function ($query) {
                    $query->select(['id', 'branch_id', 'patient_id', 'appointment_date', 'start_time', 'end_time', 'status', 'notes'])
                        ->with(['patient:id,name,phone'])
                        ->latest('id')
                        ->limit(50);
                },
            ]);

            $branch->loadCount(['appointments', 'staff', 'schedules']);
        });

        return view('admin.branches.show', compact('branch'));
    }

    /**
     * Show the form for editing the specified branch.
     */
    public function edit(Branch $branch)
    {
        $clinics = app(\App\Services\Admin\ClinicService::class)->getDropdownOptions();

        return view('admin.branches.edit', compact('branch', 'clinics'));
    }

    /**
     * Update the specified branch in storage.
     */
    public function update(BranchRequest $request, Branch $branch)
    {
        $this->branchService->update($branch, $this->localizedPayload($request->validated()));

        toastr()->success(__('branches.success_edit'));
        return redirect()->route('admin.branches.index');
    }

    /**
     * Remove the specified branch from storage.
     */
    public function destroy(Branch $branch)
    {
        $deleted = $this->branchService->delete($branch);

        if (!$deleted) {
            toastr()->error(__('branches.cannot_delete_has_data'));
            return redirect()->back();
        }

        toastr()->success(__('branches.success_delete'));
        return redirect()->route('admin.branches.index');
    }

    /**
     * Toggle active/inactive status via AJAX.
     */
    public function toggleStatus(Request $request, Branch $branch)
    {
        $status = $request->status === 'active' ? 'active' : 'inactive';
        $updatedBranch = $this->branchService->toggleStatus($branch, $status);

        return response()->json([
            'success' => true,
            'message' => __('branches.status_updated'),
            'status'  => $updatedBranch->status,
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
        foreach (['name_en', 'address_en'] as $englishField) {
            if (array_key_exists($englishField, $data)) {
                $data[$englishField] = LocalizationSanitizer::nullableString($data[$englishField]);
            }
        }

        return $data;
    }
}
