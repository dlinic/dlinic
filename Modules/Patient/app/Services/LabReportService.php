<?php

declare(strict_types=1);

namespace Modules\Patient\Services;

use App\Services\FileService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Modules\Patient\Models\LabReport;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LabReportService
{
    public function __construct(
        protected FileService $fileService
    ) {}

    /**
     * جلب قائمة تحاليل وفحوصات المريض لعيادة محددة
     *
     * @param int $clinicId
     * @param int $patientId
     * @param string|null $search
     * @return Collection<int, LabReport>
     */
    public function getPatientLabReports(int $clinicId, int $patientId, ?string $search = null): Collection
    {
        $query = LabReport::query()
            ->with(['doctor:id,name,title', 'clinic:id,name'])
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId);

        if ($search && trim($search) !== '') {
            $term = trim($search);
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                  ->orWhere('lab_name', 'like', "%{$term}%");
            });
        }

        return $query->latest('report_date')->latest('id')->get();
    }

    /**
     * جلب تفاصيل تقرير محدد مع التحقق من صلاحية المريض والعيادة
     *
     * @param int $id
     * @param int|null $patientId
     * @param int|null $clinicId
     * @return LabReport
     */
    public function getLabReportDetails(int $id, ?int $patientId = null, ?int $clinicId = null): LabReport
    {
        $report = LabReport::with(['doctor:id,name,title', 'patient:id,name,phone', 'clinic:id,name'])
            ->findOrFail($id);

        if ($patientId !== null && (int) $report->patient_id !== $patientId) {
            abort(403, 'غير مصرح لك بالوصول إلى هذا التقرير.');
        }

        if ($clinicId !== null && (int) $report->clinic_id !== $clinicId) {
            abort(403, 'غير مصرح لك بالوصول إلى بيانات عيادة أخرى.');
        }

        return $report;
    }

    /**
     * رفع وحفظ تقرير طبي جديد
     *
     * @param UploadedFile $file
     * @param array $data
     * @param int $clinicId
     * @param int $patientId
     * @return LabReport
     */
    public function uploadLabReport(UploadedFile $file, array $data, int $clinicId, int $patientId): LabReport
    {
        // 1. رفع الملف الفعلي عبر الـ FileService إلى التخزين الخاص الآمن
        $uploaded = $this->fileService->upload(
            file: $file,
            directory: "lab_reports/{$clinicId}/{$patientId}",
            disk: 'local'
        );

        // 2. إنشاء وتخزين سجل التقرير في قاعدة البيانات
        $report = LabReport::create([
            'clinic_id'   => $clinicId,
            'patient_id'  => $patientId,
            'doctor_id'   => $data['doctor_id'] ?? null,
            'source'      => $data['source'] ?? 'patient_upload',
            'title'       => $data['title'],
            'lab_name'    => $data['lab_name'] ?? null,
            'report_date' => $data['report_date'] ?? now()->toDateString(),
            'status'      => $data['status'] ?? 'طبيعي',
            'notes'       => $data['notes'] ?? null,
            'file_path'   => $uploaded['file_path'],
            'file_name'   => $uploaded['file_name'],
            'file_type'   => $uploaded['file_type'],
            'file_size'   => $uploaded['file_size'],
        ]);

        app(MedicalDocumentAuditService::class)->record('lab_report', $report, 'created');

        return $report->load(['doctor:id,name,title', 'clinic:id,name']);
    }

    /**
     * تحميل ملف التقرير الطبي
     *
     * @param int $id
     * @param int|null $patientId
     * @param int|null $clinicId
     * @return StreamedResponse
     */
    public function downloadLabReport(int $id, ?int $patientId = null, ?int $clinicId = null): StreamedResponse
    {
        $report = $this->getLabReportDetails($id, $patientId, $clinicId);

        return $this->fileService->download(
            filePath: $report->file_path,
            downloadName: $report->file_name ?: ($report->title . '.' . ($report->file_type ?: 'pdf')),
            disk: 'local'
        );
    }

    /**
     * حذف تقرير طبي وملفه المخزن
     *
     * @param int $id
     * @param int|null $patientId
     * @param int|null $clinicId
     * @return bool
     */
    public function deleteLabReport(int $id, ?int $patientId = null, ?int $clinicId = null): bool
    {
        $report = $this->getLabReportDetails($id, $patientId, $clinicId);

        app(MedicalDocumentAuditService::class)->record('lab_report', $report, 'delete_requested');
        $this->fileService->delete($report->file_path, 'local');

        $deleted = (bool) $report->delete();
        if ($deleted) {
            app(MedicalDocumentAuditService::class)->record('lab_report', $report, 'deleted');
        }

        return $deleted;
    }
}
