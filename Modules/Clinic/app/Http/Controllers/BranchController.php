<?php

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Resources\Api\BranchResource;
use App\Models\Clinic;
use App\Models\Patient;
use Modules\Clinic\Http\Resources\PatientBranchResource;
use Modules\Clinic\Services\ClinicBranchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BranchController extends Controller
{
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
            return response()->json([
                'success' => false,
                'message' => 'يرجى تحديد العيادة عبر Header X-Clinic-ID أو المعامل clinic_id.',
            ], 400);
        }

        try {
            $this->branchService->authorizeClinicAccess($user, (int) $clinicId);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 403);
        }

        $clinic = Clinic::where('id', $clinicId)->where('status', 'active')->first();

        if (!$clinic) {
            return response()->json([
                'success' => false,
                'message' => 'العيادة المطلوبة غير موجودة أو غير نشطة.',
            ], 404);
        }

        $branches = $this->branchService->getActiveBranches((int) $clinic->id);

        return response()->json([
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
            return response()->json([
                'success' => false,
                'message' => 'يرجى تحديد العيادة عبر Header X-Clinic-ID أو المعامل clinic_id.',
            ], 400);
        }

        try {
            $this->branchService->authorizeClinicAccess($user, $clinicId);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 403);
        }

        $clinic = Clinic::where('id', $clinicId)->where('status', 'active')->first();

        if (!$clinic) {
            return response()->json([
                'success' => false,
                'message' => 'العيادة المطلوبة غير موجودة أو غير نشطة.',
            ], 404);
        }

        $doctorId = $request->filled('doctor_id') ? $request->integer('doctor_id') : null;
        $branches = $this->branchService->getActiveBranchesForPatient((int) $clinic->id, $doctorId);

        return response()->json([
            'success'   => true,
            'clinic_id' => (int) $clinic->id,
            'count'     => $branches->count(),
            'data'      => PatientBranchResource::collection($branches),
        ]);
    }
}

