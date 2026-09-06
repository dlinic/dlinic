<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Staff\UpdatePatientRequest;
use App\Models\ClinicStaff;
use App\Services\Patient\ClinicPatientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class ClinicPatientController
 *
 * Handles operational clinic patient management (Section 2.4):
 * - List and search patients
 * - View patient file and visit history
 * - Update simple contact details and operational notes
 */
class ClinicPatientController extends Controller
{
    public function __construct(
        protected ClinicPatientService $patientService
    ) {}

    /**
     * List clinic patients with search and pagination.
     *
     * GET /api/v1/staff/patients
     */
    public function index(Request $request): JsonResponse
    {
        /** @var ClinicStaff $staff */
        $staff = $request->user();

        $filters = $request->only(['search', 'sort_by', 'sort_dir']);
        $perPage = $request->integer('per_page', 15);

        $result = $this->patientService->listPatients($staff, $filters, $perPage);

        return response()->json($result, 200);
    }

    /**
     * Open patient file: personal info, operational statistics, and appointment history.
     *
     * GET /api/v1/staff/patients/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        /** @var ClinicStaff $staff */
        $staff = $request->user();

        $result = $this->patientService->getPatientFile($staff, $id);

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Update simple contact info and operational notes for a patient.
     *
     * PUT/PATCH /api/v1/staff/patients/{id}
     */
    public function update(UpdatePatientRequest $request, int $id): JsonResponse
    {
        /** @var ClinicStaff $staff */
        $staff = $request->user();

        $result = $this->patientService->updatePatientContact(
            $staff,
            $id,
            $request->validated()
        );

        return response()->json($result, $result['status_code'] ?? 200);
    }
}
