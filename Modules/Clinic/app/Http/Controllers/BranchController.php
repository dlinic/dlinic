<?php

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\BranchResource;
use App\Models\Clinic;
use Modules\Clinic\Services\ClinicBranchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BranchController extends Controller
{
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
}
