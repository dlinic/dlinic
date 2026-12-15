<?php

declare(strict_types=1);

namespace Modules\Patient\Services;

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
     * @return Collection<int, Prescription>
     */
    public function getPatientPrescriptions(int $clinicId, int $patientId, ?string $search = null, ?int $doctorId = null): Collection
    {
        $query = Prescription::query()
            ->with(['doctor:id,name,title', 'clinic:id,name'])
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId);

        if ($doctorId !== null) {
            $query->where(function ($doctorQuery) use ($doctorId) {
                $doctorQuery->where('doctor_id', $doctorId)->orWhereNull('doctor_id');
            });
        }

        if ($search && trim($search) !== '') {
            $term = trim($search);
            $query->where(function ($q) use ($term) {
                // Notes are encrypted at rest, so the search covers the title only.
                $q->where('title', 'like', "%{$term}%");
            });
        }

        return $query->latest('prescription_date')->latest('id')->get();
    }

    /**
     * جلب تفاصيل روشتة محددة مع التحقق من ملكيتها للمريض والعيادة
     */
    public function getPrescriptionDetails(int $id, ?int $patientId = null, ?int $clinicId = null, ?int $doctorId = null): Prescription
    {
        $prescription = Prescription::with(['doctor:id,name,title', 'patient:id,name,phone', 'clinic:id,name'])
            ->findOrFail($id);

        if ($patientId !== null && (int) $prescription->patient_id !== $patientId) {
            abort(403, __('غير مصرح لك بالوصول إلى هذه الروشتة.'));
        }

        if ($clinicId !== null && (int) $prescription->clinic_id !== $clinicId) {
            abort(403, __('غير مصرح لك بالوصول إلى بيانات عيادة أخرى.'));
        }

        if ($doctorId !== null && $prescription->doctor_id !== null && (int) $prescription->doctor_id !== $doctorId) {
            abort(403, __('غير مصرح لك بتحميل روشتة لم يصدرها حسابك الطبي.'));
        }

        return $prescription;
    }

    /**
     * رفع وحفظ روشتة طبية جديدة
     * يتم إسناد doctor_id تلقائياً لطبيب العيادة الوحيد في حال لم يتم إرساله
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
            disk: 'local',
            compressionProfile: 'medical',
            ledgerCategory: 'medical',
            clinicId: $clinicId
        );

        // 3. تخزين بيانات الروشتة في قاعدة البيانات
        $prescription = Prescription::create([
            'clinic_id' => $clinicId,
            'patient_id' => $patientId,
            'doctor_id' => $resolvedDoctorId,
            'source' => $data['source'] ?? 'patient_upload',
            'title' => $data['title'],
            'prescription_date' => $data['prescription_date'] ?? $data['date'] ?? now()->toDateString(),
            'notes' => $data['notes'] ?? null,
            'file_path' => $uploaded['file_path'],
            'file_name' => $uploaded['file_name'],
            'file_type' => $uploaded['file_type'],
            'file_size' => $uploaded['file_size'],
        ]);

        app(MedicalDocumentAuditService::class)->record('prescription', $prescription, 'created');

        return $prescription->load(['doctor:id,name,title', 'clinic:id,name']);
    }

    /**
     * تحميل ملف الروشتة الطبية
     */
    public function downloadPrescription(int $id, ?int $patientId = null, ?int $clinicId = null, ?int $doctorId = null): StreamedResponse
    {
        $prescription = $this->getPrescriptionDetails($id, $patientId, $clinicId, $doctorId);

        // A clinic-written prescription downloads as a real PDF built from its data;
        // the stored HTML copy is the fallback if the PDF cannot be made.
        if ($prescription->source === 'doctor_issued') {
            try {
                $prescription->loadMissing(['doctor:id,name', 'patient:id,name', 'clinic:id,name']);

                return app(\App\Services\Pdf\PdfRenderer::class)->download(
                    'pdf.prescription',
                    ['rx' => $prescription],
                    'Prescription-RX-'.$prescription->id.'.pdf'
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $this->fileService->download(
            filePath: $prescription->file_path,
            // A clinic-written prescription is stored under a technical name; the patient gets
            // "Prescription-RX-<id>". A patient's own upload keeps its original name.
            downloadName: $prescription->source === 'doctor_issued'
                ? 'Prescription-RX-'.$prescription->id.'.'.(pathinfo((string) $prescription->file_path, PATHINFO_EXTENSION) ?: 'html')
                : ($prescription->file_name ?: ($prescription->title.'.'.($prescription->file_type ?: 'pdf'))),
            disk: 'local'
        );
    }

    /**
     * حذف روشتة طبية وملفها من التخزين
     */
    public function deletePrescription(int $id, ?int $patientId = null, ?int $clinicId = null, ?int $doctorId = null): bool
    {
        $prescription = $this->getPrescriptionDetails($id, $patientId, $clinicId, $doctorId);

        if ($doctorId !== null && (int) $prescription->doctor_id !== $doctorId) {
            abort(403, __('غير مصرح لك بحذف روشتة لم يصدرها حسابك الطبي.'));
        }

        app(MedicalDocumentAuditService::class)->record('prescription', $prescription, 'delete_requested');
        $this->fileService->delete($prescription->file_path, 'local');

        $deleted = (bool) $prescription->delete();
        if ($deleted) {
            app(MedicalDocumentAuditService::class)->record('prescription', $prescription, 'deleted');
        }

        return $deleted;
    }
}
