<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Controllers\Concerns\SerializesModuleApiPayload;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Http\Requests\UploadPrescriptionRequest;
use Modules\Patient\Http\Resources\PrescriptionResource;
use Modules\Patient\Models\Patient;
use Modules\Patient\Services\PrescriptionService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PatientPrescriptionController
 * ─────────────────────────────
 * Thin Controller: إدارة الروشتات الطبية للمرضى ورفعها وعرضها وتحميلها.
 */
class PatientPrescriptionController extends Controller
{
    use ResolvesActingClinicContext;
    use SerializesModuleApiPayload;

    public function __construct(
        protected PrescriptionService $prescriptionService
    ) {}

    /**
     * 1/ عرض قائمة الروشتات الطبية للمريض
     * GET /api/v1/patient/prescriptions
     */
    public function index(Request $request): JsonResponse
    {
        if (! $this->canReadMedicalFiles($request)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('ليس لديك صلاحية الاطلاع على الروشتات الطبية.')], 403);
        }
        $patient = $this->resolveActingUserPatient($request);
        $clinicId = $this->resolveActingClinicId($request, $request->user());
        $patientId = $patient ? $patient->id : (int) $request->input('patient_id');
        $user = $request->user();
        $doctorId = $user instanceof ClinicStaff && $user->staff_type === 'doctor' ? (int) $user->id : null;

        $prescriptions = $this->prescriptionService->getPatientPrescriptions(
            clinicId: $clinicId,
            patientId: $patientId,
            search: $request->input('search'),
            doctorId: $doctorId
        );

        return $this->moduleApiResponse([
            'success' => true,
            'message' => __('تم استرجاع الروشتات الطبية بنجاح.'),
            'count' => $prescriptions->count(),
            'data' => PrescriptionResource::collection($prescriptions),
        ]);
    }

    /**
     * 2/ عرض تفاصيل روشتة طبية محددة
     * GET /api/v1/patient/prescriptions/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        if (! $this->canReadMedicalFiles($request)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('ليس لديك صلاحية الاطلاع على الروشتات الطبية.')], 403);
        }
        $patient = $this->resolveActingUserPatient($request);
        $user = $request->user();
        $clinicId = $user instanceof ClinicStaff ? (int) $user->clinic_id : ($patient ? (int) $patient->clinic_id : null);
        $doctorId = $user instanceof ClinicStaff && $user->staff_type === 'doctor' ? (int) $user->id : null;

        $prescription = $this->prescriptionService->getPrescriptionDetails($id, $patient?->id, $clinicId, $doctorId);

        return $this->moduleApiResponse([
            'success' => true,
            'data' => new PrescriptionResource($prescription),
        ]);
    }

    /**
     * 3/ تحميل ملف الروشتة الطبية
     * GET /api/v1/patient/prescriptions/{id}/download
     */
    public function download(Request $request, int $id): StreamedResponse
    {
        abort_unless($this->canReadMedicalFiles($request), 403, __('ليس لديك صلاحية تحميل الروشتات الطبية.'));
        $patient = $this->resolveActingUserPatient($request);
        $user = $request->user();
        $clinicId = $user instanceof ClinicStaff ? (int) $user->clinic_id : ($patient ? (int) $patient->clinic_id : null);
        $doctorId = $user instanceof ClinicStaff && $user->staff_type === 'doctor' ? (int) $user->id : null;

        return $this->prescriptionService->downloadPrescription($id, $patient?->id, $clinicId, $doctorId);
    }

    /**
     * 4/ رفع وحفظ روشتة طبية جديدة
     * POST /api/v1/patient/prescriptions
     * POST /api/v1/patient/prescriptions/upload
     */
    public function upload(UploadPrescriptionRequest $request): JsonResponse
    {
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

        $actingUser = $request->user();
        if ($actingUser instanceof ClinicStaff
            && $actingUser->staff_type !== 'doctor'
            && ! ($actingUser->role?->permissions()
                ->whereIn('key', ['manage_prescriptions', 'manage_patients'])
                ->where('is_active', true)
                ->exists() ?? false)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('ليس لديك صلاحية رفع روشتة للمريض.')], 403);
        }
        $doctorId = null;
        if ($actingUser instanceof ClinicStaff && $actingUser->staff_type === 'doctor') {
            $doctorId = $actingUser->id;
        }
        $data = $request->validated();
        $data['source'] = $actingUser instanceof ClinicStaff
            ? ($actingUser->staff_type === 'doctor' ? 'doctor_issued' : 'staff_upload')
            : 'patient_upload';

        $prescription = $this->prescriptionService->uploadPrescription(
            file: $request->file('file'),
            data: $data,
            clinicId: $clinicId,
            patientId: $patientId,
            doctorId: $doctorId
        );

        return $this->moduleApiResponse([
            'success' => true,
            'message' => __('تم رفع وحفظ الروشتة الطبية بنجاح.'),
            'data' => new PrescriptionResource($prescription),
        ], 201);
    }

    /**
     * 5/ حذف روشتة طبية
     * DELETE /api/v1/patient/prescriptions/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $patient = $this->resolveActingUserPatient($request);
        $user = $request->user();

        if ($user instanceof ClinicStaff) {
            $isDoctor = ($user->staff_type === 'doctor');
            $canDelete = $user->hasPermission('delete_prescriptions') || $user->hasPermission('manage_prescriptions');

            if (! $isDoctor && ! $canDelete) {
                return $this->moduleApiResponse([
                    'success' => false,
                    'message' => __('غير مصرح لك بحذف الروشتات الطبية. هذه الصلاحية مخصصة للأطباء أو الموظفين المصرح لهم فقط.'),
                ], 403);
            }
        } elseif ($user instanceof Patient) {
            $prescription = \Modules\Patient\Models\Prescription::whereKey($id)->first();
            if ($prescription && $prescription->doctor_id) {
                return $this->moduleApiResponse([
                    'success' => false,
                    'message' => __('لا يمكن للمريض حذف روشتة رسمية صادرة من الطبيب.'),
                ], 403);
            }
        }

        $clinicId = $user instanceof ClinicStaff ? (int) $user->clinic_id : ($patient ? (int) $patient->clinic_id : null);

        $doctorId = $user instanceof ClinicStaff && $user->staff_type === 'doctor' ? (int) $user->id : null;
        $this->prescriptionService->deletePrescription($id, $patient?->id, $clinicId, $doctorId);

        return $this->moduleApiResponse([
            'success' => true,
            'message' => __('تم حذف الروشتة الطبية بنجاح.'),
        ]);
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
     * مساعدة في تحديد المريض الحالي
     */
    protected function resolveActingUserPatient(Request $request): ?Patient
    {
        $user = $request->user();

        return $user instanceof Patient ? $this->resolveActingPatient($request, $user) : null;
    }
}
