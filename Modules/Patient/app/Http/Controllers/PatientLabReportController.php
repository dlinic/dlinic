<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Models\Patient;
use App\Services\Patient\LabReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Patient\Http\Requests\UploadLabReportRequest;
use Modules\Patient\Http\Resources\LabReportResource;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PatientLabReportController
 * ────────────────────────────
 * Thin Controller: يتعامل فقط مع الطلب والرد، وكافة العمليات والمنطق في LabReportService.
 */
class PatientLabReportController extends Controller
{
    use ResolvesActingClinicContext;

    public function __construct(
        protected LabReportService $labReportService
    ) {}

    /**
     * 1/ عرض كل تحاليلي وتقاريري الطبية
     * GET /api/v1/patient/lab-reports
     */
    public function index(Request $request): JsonResponse
    {
        $patient = $this->resolveActingUserPatient($request);
        $clinicId = $this->resolveActingClinicId($request, $request->user());
        $patientId = $patient ? $patient->id : (int) $request->input('patient_id');

        $reports = $this->labReportService->getPatientLabReports(
            clinicId: $clinicId,
            patientId: $patientId,
            search: $request->input('search')
        );

        return response()->json([
            'success' => true,
            'message' => 'تم استرجاع التقارير والتحاليل بنجاح.',
            'count'   => $reports->count(),
            'data'    => LabReportResource::collection($reports),
        ]);
    }

    /**
     * 2/ عرض تفاصيل تقرير أو تحليل محدد
     * GET /api/v1/patient/lab-reports/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $patient = $this->resolveActingUserPatient($request);
        $user = $request->user();
        $clinicId = $user instanceof ClinicStaff ? (int) $user->clinic_id : ($patient ? (int) $patient->clinic_id : null);

        $report = $this->labReportService->getLabReportDetails($id, $patient?->id, $clinicId);

        return response()->json([
            'success' => true,
            'data'    => new LabReportResource($report),
        ]);
    }

    /**
     * 3/ تحميل ملف التقرير الطبي
     * GET /api/v1/patient/lab-reports/{id}/download
     */
    public function download(Request $request, int $id): StreamedResponse
    {
        $patient = $this->resolveActingUserPatient($request);
        $user = $request->user();
        $clinicId = $user instanceof ClinicStaff ? (int) $user->clinic_id : ($patient ? (int) $patient->clinic_id : null);

        return $this->labReportService->downloadLabReport($id, $patient?->id, $clinicId);
    }

    /**
     * 4/ رفع تقرير أو تحليل طبي جديد
     * POST /api/v1/patient/lab-reports
     * POST /api/v1/patient/lab-reports/upload
     */
    public function upload(UploadLabReportRequest $request): JsonResponse
    {
        $patient = $this->resolveActingUserPatient($request);
        $clinicId = $this->resolveActingClinicId($request, $request->user());
        $patientId = $patient ? $patient->id : (int) $request->input('patient_id');

        if (!$patientId) {
            return response()->json([
                'success' => false,
                'message' => 'يجب تحديد معرف المريض.',
            ], 422);
        }

        $report = $this->labReportService->uploadLabReport(
            file: $request->file('file'),
            data: $request->validated(),
            clinicId: $clinicId,
            patientId: $patientId
        );

        return response()->json([
            'success' => true,
            'message' => 'تم رفع وحفظ التقرير الطبي بنجاح.',
            'data'    => new LabReportResource($report),
        ], 201);
    }

    /**
     * مساعدة في تحديد المريض الحالي
     */
    protected function resolveActingUserPatient(Request $request): ?Patient
    {
        $user = $request->user();
        return $user instanceof Patient ? $this->resolveActingPatient($request, $user) : null;
    }
}
