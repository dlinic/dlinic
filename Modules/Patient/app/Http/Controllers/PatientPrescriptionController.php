<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Services\Patient\PrescriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Patient\Http\Requests\UploadPrescriptionRequest;
use Modules\Patient\Http\Resources\PrescriptionResource;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PatientPrescriptionController
 * ─────────────────────────────
 * Thin Controller: إدارة الروشتات الطبية للمرضى ورفعها وعرضها وتحميلها.
 */
class PatientPrescriptionController extends Controller
{
    use ResolvesActingClinicContext;

    public function __construct(
        protected PrescriptionService $prescriptionService
    ) {}

    /**
     * 1/ عرض قائمة الروشتات الطبية للمريض
     * GET /api/v1/patient/prescriptions
     */
    public function index(Request $request): JsonResponse
    {
        $patient = $this->resolveActingUserPatient($request);
        $clinicId = $this->resolveActingClinicId($request, $request->user());
        $patientId = $patient ? $patient->id : (int) $request->input('patient_id');

        $prescriptions = $this->prescriptionService->getPatientPrescriptions(
            clinicId: $clinicId,
            patientId: $patientId,
            search: $request->input('search')
        );

        return response()->json([
            'success' => true,
            'message' => 'تم استرجاع الروشتات الطبية بنجاح.',
            'count'   => $prescriptions->count(),
            'data'    => PrescriptionResource::collection($prescriptions),
        ]);
    }

    /**
     * 2/ عرض تفاصيل روشتة طبية محددة
     * GET /api/v1/patient/prescriptions/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $patient = $this->resolveActingUserPatient($request);
        $user = $request->user();
        $clinicId = $user instanceof ClinicStaff ? (int) $user->clinic_id : ($patient ? (int) $patient->clinic_id : null);

        $prescription = $this->prescriptionService->getPrescriptionDetails($id, $patient?->id, $clinicId);

        return response()->json([
            'success' => true,
            'data'    => new PrescriptionResource($prescription),
        ]);
    }

    /**
     * 3/ تحميل ملف الروشتة الطبية
     * GET /api/v1/patient/prescriptions/{id}/download
     */
    public function download(Request $request, int $id): StreamedResponse
    {
        $patient = $this->resolveActingUserPatient($request);
        $user = $request->user();
        $clinicId = $user instanceof ClinicStaff ? (int) $user->clinic_id : ($patient ? (int) $patient->clinic_id : null);

        return $this->prescriptionService->downloadPrescription($id, $patient?->id, $clinicId);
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

        if (!$patientId) {
            return response()->json([
                'success' => false,
                'message' => 'يجب تحديد معرف المريض.',
            ], 422);
        }

        $actingUser = $request->user();
        $doctorId = $request->input('doctor_id') ? (int) $request->input('doctor_id') : null;
        if (!$doctorId && $actingUser instanceof ClinicStaff && $actingUser->staff_type === 'doctor') {
            $doctorId = $actingUser->id;
        }

        $prescription = $this->prescriptionService->uploadPrescription(
            file: $request->file('file'),
            data: $request->validated(),
            clinicId: $clinicId,
            patientId: $patientId,
            doctorId: $doctorId
        );

        return response()->json([
            'success' => true,
            'message' => 'تم رفع وحفظ الروشتة الطبية بنجاح.',
            'data'    => new PrescriptionResource($prescription),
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
            $canDelete = method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('delete_prescriptions');

            if (! $isDoctor && ! $canDelete) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بحذف الروشتات الطبية. هذه الصلاحية مخصصة للأطباء أو الموظفين المصرح لهم فقط.',
                ], 403);
            }
        } elseif ($user instanceof Patient) {
            $prescription = \Modules\Patient\Models\Prescription::whereKey($id)->first();
            if ($prescription && $prescription->doctor_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن للمريض حذف روشتة رسمية صادرة من الطبيب.',
                ], 403);
            }
        }

        $clinicId = $user instanceof ClinicStaff ? (int) $user->clinic_id : ($patient ? (int) $patient->clinic_id : null);

        $this->prescriptionService->deletePrescription($id, $patient?->id, $clinicId);

        return response()->json([
            'success' => true,
            'message' => 'تم حذف الروشتة الطبية بنجاح.',
        ]);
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
