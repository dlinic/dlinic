<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Controllers\Concerns\SerializesModuleApiPayload;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Http\Requests\UploadLabReportRequest;
use Modules\Patient\Http\Resources\LabReportResource;
use Modules\Patient\Models\Patient;
use Modules\Patient\Services\LabReportService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PatientLabReportController
 * ────────────────────────────
 * Thin Controller: يتعامل فقط مع الطلب والرد، وكافة العمليات والمنطق في LabReportService.
 */
class PatientLabReportController extends Controller
{
    use ResolvesActingClinicContext;
    use SerializesModuleApiPayload;

    public function __construct(
        protected LabReportService $labReportService
    ) {}

    /**
     * 1/ عرض كل تحاليلي وتقاريري الطبية
     * GET /api/v1/patient/lab-reports
     */
    public function index(Request $request): JsonResponse
    {
        if (! $this->canReadMedicalFiles($request)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('ليس لديك صلاحية الاطلاع على التقارير الطبية.')], 403);
        }
        $patient = $this->resolveActingUserPatient($request);
        $clinicId = $this->resolveActingClinicId($request, $request->user());
        $patientId = $patient ? $patient->id : (int) $request->input('patient_id');
        $user = $request->user();
        $doctorId = $user instanceof ClinicStaff && $user->staff_type === 'doctor' ? (int) $user->id : null;

        $reports = $this->labReportService->getPatientLabReports(
            clinicId: $clinicId,
            patientId: $patientId,
            search: $request->input('search'),
            doctorId: $doctorId
        );

        return $this->moduleApiResponse([
            'success' => true,
            'message' => __('تم استرجاع التقارير والتحاليل بنجاح.'),
            'count' => $reports->count(),
            'data' => LabReportResource::collection($reports),
        ]);
    }

    /**
     * 2/ عرض تفاصيل تقرير أو تحليل محدد
     * GET /api/v1/patient/lab-reports/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        if (! $this->canReadMedicalFiles($request)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('ليس لديك صلاحية الاطلاع على التقارير الطبية.')], 403);
        }
        $patient = $this->resolveActingUserPatient($request);
        $user = $request->user();
        $clinicId = $user instanceof ClinicStaff ? (int) $user->clinic_id : ($patient ? (int) $patient->clinic_id : null);
        $doctorId = $user instanceof ClinicStaff && $user->staff_type === 'doctor' ? (int) $user->id : null;

        $report = $this->labReportService->getLabReportDetails($id, $patient?->id, $clinicId, $doctorId);

        return $this->moduleApiResponse([
            'success' => true,
            'data' => new LabReportResource($report),
        ]);
    }

    /**
     * 3/ تحميل ملف التقرير الطبي
     * GET /api/v1/patient/lab-reports/{id}/download
     */
    public function download(Request $request, int $id): StreamedResponse
    {
        abort_unless($this->canReadMedicalFiles($request), 403, __('ليس لديك صلاحية تحميل التقارير الطبية.'));
        $patient = $this->resolveActingUserPatient($request);
        $user = $request->user();
        $clinicId = $user instanceof ClinicStaff ? (int) $user->clinic_id : ($patient ? (int) $patient->clinic_id : null);
        $doctorId = $user instanceof ClinicStaff && $user->staff_type === 'doctor' ? (int) $user->id : null;

        return $this->labReportService->downloadLabReport($id, $patient?->id, $clinicId, $doctorId);
    }

    private function canReadMedicalFiles(Request $request): bool
    {
        $user = $request->user();
        if ($user instanceof Patient) {
            return true;
        }
        if (! $user instanceof ClinicStaff || ! $user->is_active) {
            return false;
        }
        if ($user->staff_type === 'doctor') {
            return true;
        }

        // Reading medical files needs the medical-records permission, not the patient directory.
        return $user->hasPermission(\App\Support\MedicalRecordsPermission::KEY);
    }

    /**
     * 4/ رفع تقرير أو تحليل طبي جديد
     * POST /api/v1/patient/lab-reports
     * POST /api/v1/patient/lab-reports/upload
     */
    public function upload(UploadLabReportRequest $request): JsonResponse
    {
        $actingUser = $request->user();
        if ($actingUser instanceof \Modules\Clinic\Models\ClinicStaff
            && $actingUser->staff_type !== 'doctor'
            && ! ($actingUser->role?->permissions()
                ->whereIn('key', ['manage_patients', 'manage_prescriptions'])
                ->where('is_active', true)
                ->exists() ?? false)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('ليس لديك صلاحية رفع تقرير طبي للمريض.')], 403);
        }

        $patient = $this->resolveActingUserPatient($request);
        $clinicId = $this->resolveActingClinicId($request, $request->user());
        $patientId = $patient ? $patient->id : (int) $request->input('patient_id');

        if (! $patientId) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('يجب تحديد معرف المريض.'),
            ], 422);
        }
        if (! Patient::where('clinic_id', $clinicId)->whereKey($patientId)->exists()) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('المريض المحدد غير مسجل في هذه العيادة.')], 404);
        }

        $data = $request->validated();
        $data['doctor_id'] = $actingUser instanceof \Modules\Clinic\Models\ClinicStaff && $actingUser->staff_type === 'doctor'
            ? $actingUser->id
            : null;
        $data['source'] = $actingUser instanceof \Modules\Clinic\Models\ClinicStaff
            ? ($actingUser->staff_type === 'doctor' ? 'doctor_issued' : 'staff_upload')
            : 'patient_upload';

        $report = $this->labReportService->uploadLabReport(
            file: $request->file('file'),
            data: $data,
            clinicId: $clinicId,
            patientId: $patientId
        );

        return $this->moduleApiResponse([
            'success' => true,
            'message' => __('تم رفع وحفظ التقرير الطبي بنجاح.'),
            'data' => new LabReportResource($report),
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
