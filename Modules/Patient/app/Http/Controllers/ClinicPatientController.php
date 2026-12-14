<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use Modules\Patient\Http\Requests\UpdatePatientRequest;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Services\ClinicPatientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

use Modules\Patient\Http\Resources\ClinicPatientDetailResource;
use Modules\Patient\Http\Resources\ClinicPatientResource;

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
    use SerializesModuleApiPayload;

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
        $perPage = max(1, min(100, $request->integer('per_page', 15)));

        $result = $this->patientService->listPatients($staff, $filters, $perPage);

        return $this->moduleApiResponse($result, 200);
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

        if (isset($result['data']) && is_array($result['data'])) {
            $result['data'] = new ClinicPatientDetailResource($result['data']);
        }

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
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

        if (isset($result['data']) && is_object($result['data'])) {
            $result['data'] = new ClinicPatientResource($result['data']);
        }

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }
}
