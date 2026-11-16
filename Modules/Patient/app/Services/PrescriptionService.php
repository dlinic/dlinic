<?php

declare(strict_types=1);

namespace Modules\Patient\Services;

use Modules\Clinic\Models\ClinicStaff;
use App\Services\FileService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Modules\Patient\Models\Prescription;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrescriptionService
{
    public function __construct(
        protected FileService $fileService
    ) {}

    /**
     * جلب قائمة الروشتات الطبية للمريض في عيادة محددة
     *
     * @param int $clinicId
     * @param int $patientId
     * @param string|null $search
     * @return Collection<int, Prescription>
     */
    public function getPatientPrescriptions(int $clinicId, int $patientId, ?string $search = null): Collection
    {
        $query = Prescription::query()
            ->with(['doctor:id,name,title', 'clinic:id,name'])
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId);

        if ($search && trim($search) !== '') {
            $term = trim($search);
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                  ->orWhere('notes', 'like', "%{$term}%");
            });
        }

        return $query->latest('prescription_date')->latest('id')->get();
    }

    /**
     * جلب تفاصيل روشتة محددة مع التحقق من ملكيتها للمريض والعيادة
     *
     * @param int $id
     * @param int|null $patientId
     * @param int|null $clinicId
     * @return Prescription
     */
    public function getPrescriptionDetails(int $id, ?int $patientId = null, ?int $clinicId = null): Prescription
    {
        $prescription = Prescription::with(['doctor:id,name,title', 'patient:id,name,phone', 'clinic:id,name'])
            ->findOrFail($id);

        if ($patientId !== null && (int) $prescription->patient_id !== $patientId) {
            abort(403, 'غير مصرح لك بالوصول إلى هذه الروشتة.');
        }

        if ($clinicId !== null && (int) $prescription->clinic_id !== $clinicId) {
            abort(403, 'غير مصرح لك بالوصول إلى بيانات عيادة أخرى.');
        }

        return $prescription;
    }

    /**
     * رفع وحفظ روشتة طبية جديدة
     * يتم إسناد doctor_id تلقائياً لطبيب العيادة الوحيد في حال لم يتم إرساله
     *
     * @param UploadedFile $file
     * @param array $data
     * @param int $clinicId
     * @param int $patientId
     * @param int|null $doctorId
     * @return Prescription
     */
    public function uploadPrescription(
        UploadedFile $file,
        array $data,
        int $clinicId,
        int $patientId,
        ?int $doctorId = null
    ): Prescription {
        // Patient-uploaded files must not be attributed to a doctor implicitly.
        $resolvedDoctorId = $doctorId;

        // 2. رفع الملف عبر خدمة الملفات العامة
        $uploaded = $this->fileService->upload(
            file: $file,
            directory: "prescriptions/{$clinicId}/{$patientId}",
            disk: 'local'
        );

        // 3. تخزين بيانات الروشتة في قاعدة البيانات
        $prescription = Prescription::create([
            'clinic_id'         => $clinicId,
            'patient_id'        => $patientId,
            'doctor_id'         => $resolvedDoctorId,
            'source'            => $data['source'] ?? 'patient_upload',
            'title'             => $data['title'],
            'prescription_date' => $data['prescription_date'] ?? $data['date'] ?? now()->toDateString(),
            'notes'             => $data['notes'] ?? null,
            'file_path'         => $uploaded['file_path'],
            'file_name'         => $uploaded['file_name'],
            'file_type'         => $uploaded['file_type'],
            'file_size'         => $uploaded['file_size'],
        ]);

        app(MedicalDocumentAuditService::class)->record('prescription', $prescription, 'created');

        return $prescription->load(['doctor:id,name,title', 'clinic:id,name']);
    }

    /**
     * تحميل ملف الروشتة الطبية
     *
     * @param int $id
     * @param int|null $patientId
     * @param int|null $clinicId
     * @return StreamedResponse
     */
    public function downloadPrescription(int $id, ?int $patientId = null, ?int $clinicId = null): StreamedResponse
    {
        $prescription = $this->getPrescriptionDetails($id, $patientId, $clinicId);

        return $this->fileService->download(
            filePath: $prescription->file_path,
            downloadName: $prescription->file_name ?: ($prescription->title . '.' . ($prescription->file_type ?: 'pdf')),
            disk: 'local'
        );
    }

    /**
     * حذف روشتة طبية وملفها من التخزين
     *
     * @param int $id
     * @param int|null $patientId
     * @param int|null $clinicId
     * @return bool
     */
    public function deletePrescription(int $id, ?int $patientId = null, ?int $clinicId = null): bool
    {
        $prescription = $this->getPrescriptionDetails($id, $patientId, $clinicId);

        app(MedicalDocumentAuditService::class)->record('prescription', $prescription, 'delete_requested');
        $this->fileService->delete($prescription->file_path, 'local');

        $deleted = (bool) $prescription->delete();
        if ($deleted) {
            app(MedicalDocumentAuditService::class)->record('prescription', $prescription, 'deleted');
        }

        return $deleted;
    }
}
