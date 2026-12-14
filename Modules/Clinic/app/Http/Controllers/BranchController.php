<?php

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use Modules\Clinic\Http\Resources\BranchResource;
use App\Models\Clinic;
use Modules\Patient\Models\Patient;
use Modules\Clinic\Http\Requests\StoreBranchRequest;
use Modules\Clinic\Http\Requests\UpdateBranchScheduleRequest;
use Modules\Clinic\Http\Resources\PatientBranchResource;
use Modules\Clinic\Services\ClinicBranchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BranchController extends Controller
{
    use SerializesModuleApiPayload;

    use ResolvesActingClinicContext;

    public function __construct(
        protected ClinicBranchService $branchService
    ) {}

    /**
     * List active branches for a specific clinic.
     * Resolved via X-Clinic-ID header, clinic_id query/body, or authenticated user.
     *
     * GET /api/v1/branches
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $clinicId = $request->route('clinic_id')
            ?? $request->header('X-Clinic-ID')
            ?? $request->input('clinic_id')
            ?? optional($user)->clinic_id;

        if (!$clinicId) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('يرجى تحديد العيادة عبر Header X-Clinic-ID أو المعامل clinic_id.'),
            ], 400);
        }

        try {
            $this->branchService->authorizeClinicAccess($user, (int) $clinicId);
        } catch (ValidationException $e) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 403);
        }

        $clinic = Clinic::where('id', $clinicId)->where('status', 'active')->first();

        if (!$clinic) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('العيادة المطلوبة غير موجودة أو غير نشطة.'),
            ], 404);
        }

        try {
            app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
        } catch (\Throwable $e) {}

        $branches = $this->branchService->getActiveBranches((int) $clinic->id);

        return $this->moduleApiResponse([
            'success'   => true,
            'clinic_id' => (int) $clinic->id,
            'count'     => $branches->count(),
            'data'      => BranchResource::collection($branches),
        ]);
    }

    /**
     * Dedicated patient endpoint: List active branches for booking with working days & hours.
     *
     * GET /api/v1/patient/branches
     */
    public function patientIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $clinicId = (int) (
            $request->header('X-Clinic-ID')
            ?? $request->input('clinic_id')
            ?? $request->route('clinic_id')
            ?? $this->resolveActingClinicId($request, $user)
        );

        if (!$clinicId) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('يرجى تحديد العيادة عبر Header X-Clinic-ID أو المعامل clinic_id.'),
            ], 400);
        }

        try {
            $this->branchService->authorizeClinicAccess($user, $clinicId);
        } catch (ValidationException $e) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 403);
        }

        $clinic = Clinic::where('id', $clinicId)->where('status', 'active')->first();

        if (!$clinic) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('العيادة المطلوبة غير موجودة أو غير نشطة.'),
            ], 404);
        }

        try {
            app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
        } catch (\Throwable $e) {}

        $doctorId = $request->filled('doctor_id') ? $request->integer('doctor_id') : null;
        $branches = $this->branchService->getActiveBranchesForPatient((int) $clinic->id, $doctorId);

        return $this->moduleApiResponse([
            'success'   => true,
            'clinic_id' => (int) $clinic->id,
            'count'     => $branches->count(),
            'data'      => PatientBranchResource::collection($branches),
        ]);
    }

    /**
     * Create a new branch for the clinic.
     * Allowed for: Doctor or Clinic Staff with 'manage_branch_schedule' or 'manage_clinic_settings' permission.
     *
     * POST /api/v1/branches
     * Header: X-Clinic-ID: {clinic_id}
     */
    public function store(StoreBranchRequest $request): JsonResponse
    {
        $user = $request->user();

        $clinicId = $request->header('X-Clinic-ID')
            ?? $request->route('clinic_id')
            ?? $request->input('clinic_id')
            ?? optional($user)->clinic_id;

        if (!$clinicId) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('يرجى تحديد العيادة عبر Header X-Clinic-ID أو المعامل clinic_id.'),
            ], 400);
        }

        try {
            $this->branchService->authorizeClinicAccess($user, (int) $clinicId);
        } catch (ValidationException $e) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 403);
        }

        $clinic = Clinic::where('id', $clinicId)->where('status', 'active')->first();

        if (!$clinic) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('العيادة المطلوبة غير موجودة أو غير نشطة.'),
            ], 404);
        }

        try {
            app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
        } catch (\Throwable $e) {}

        if ($limit = \App\Support\ClinicLimits::branchLimitMessage((int) $clinic->id)) {
            return $this->moduleApiResponse(['success' => false, 'message' => $limit], 422);
        }

        $branch = $this->branchService->createBranch((int) $clinic->id, $request->validated(), $user);

        return $this->moduleApiResponse([
            'success' => true,
            'message' => __('تم إنشاء وإضافة الفرع بنجاح.'),
            'data'    => new BranchResource($branch),
        ], 201);
    }

    /**
     * Get all clinic branches with their weekly schedules formatted for tabs.
     * Reads directly from 'branches' and 'schedules' tables.
     *
     * GET /api/v1/doctor/branches-schedules
     * GET /api/v1/branches/schedules
     * Header: X-Clinic-ID: {clinic_id}
     */
    public function schedules(Request $request): JsonResponse
    {
        $user = $request->user();

        $clinicId = $request->header('X-Clinic-ID')
            ?? $request->route('clinic_id')
            ?? $request->input('clinic_id')
            ?? optional($user)->clinic_id;

        if (!$clinicId) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('يرجى تحديد العيادة عبر Header X-Clinic-ID أو المعامل clinic_id.'),
            ], 400);
        }

        try {
            $this->branchService->authorizeClinicAccess($user, (int) $clinicId);
        } catch (ValidationException $e) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 403);
        }

        $clinic = Clinic::where('id', $clinicId)->where('status', 'active')->first();

        if (!$clinic) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('العيادة المطلوبة غير موجودة أو غير نشطة.'),
            ], 404);
        }

        try {
            app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
        } catch (\Throwable $e) {}

        $doctorId = $request->filled('doctor_id') ? (int) $request->input('doctor_id') : null;
        $branchesData = $this->branchService->getBranchesWithSchedules((int) $clinic->id, $doctorId);

        return $this->moduleApiResponse([
            'success'   => true,
            'clinic_id' => (int) $clinic->id,
            'count'     => count($branchesData),
            'data'      => [
                'branches' => $branchesData,
            ],
        ]);
    }

    /**
     * Update the weekly schedule for a specific branch.
     * Updates rows in 'schedules' table for this branch.
     *
     * PUT /api/v1/branches/{branch}/schedules
     * PUT /api/v1/doctor/branches/{branch}/schedules
     * Header: X-Clinic-ID: {clinic_id}
     */
    public function updateSchedule(UpdateBranchScheduleRequest $request, int $branchId): JsonResponse
    {
        $user = $request->user();

        $clinicId = $request->header('X-Clinic-ID')
            ?? $request->route('clinic_id')
            ?? $request->input('clinic_id')
            ?? optional($user)->clinic_id;

        if (!$clinicId) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('يرجى تحديد العيادة عبر Header X-Clinic-ID أو المعامل clinic_id.'),
            ], 400);
        }

        try {
            $this->branchService->authorizeClinicAccess($user, (int) $clinicId);
        } catch (ValidationException $e) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 403);
        }

        $clinic = Clinic::where('id', $clinicId)->where('status', 'active')->first();

        if (!$clinic) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('العيادة المطلوبة غير موجودة أو غير نشطة.'),
            ], 404);
        }

        try {
            app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
        } catch (\Throwable $e) {}

        $doctorId = $request->filled('clinic_staff_id') ? (int) $request->input('clinic_staff_id') : null;

        try {
            $updatedBranches = $this->branchService->updateBranchSchedule(
                (int) $clinic->id,
                $branchId,
                $request->validated(),
                $doctorId
            );
        } catch (ValidationException $e) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        $updatedBranch = collect($updatedBranches)->firstWhere('id', $branchId);

        return $this->moduleApiResponse([
            'success' => true,
            'message' => __('تم حفظ وتحديث جدول مواعيد العمل الأسبوعي للفرع بنجاح.'),
            'data'    => $updatedBranch ?? $updatedBranches,
        ]);
    }
}

