<?php

declare(strict_types=1);

namespace App\Http\Controllers\ClinicWeb;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Services\Mobile\DoctorAdminHubService;
use App\Services\Patient\ClinicPatientService;
use App\Support\DoctorAdminAccess;
use App\Support\Family\FamilyAccess;
use App\Support\MedicalRecordsPermission;
use App\Support\TableCheck;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Notification\Models\MobilePatientNotification;
use Modules\Patient\Models\LabReport;
use Modules\Patient\Services\DoctorPatientAccessService;

class PatientsController extends Controller
{
    public function __construct(
        protected DoctorAdminHubService $adminHubService
    ) {}

    public function patients(Request $request): View
    {
        $filters = $request->only(['search', 'filter', 'sort_by', 'sort_dir', 'page', 'per_page']);
        $data = $this->adminHubService->getPatientDirectoryData($filters);

        return view('clinic.patients.index', compact('data'));
    }

    public function patientDetails(Request $request, int $id): JsonResponse
    {
        $staff = auth('clinic_web')->user() ?? auth('staff')->user();
        if (! $staff instanceof ClinicStaff) {
            return response()->json(['success' => false, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة.')], 403);
        }

        $result = app(ClinicPatientService::class)->getPatientFile($staff, $id);

        return response()->json($result, $result['status_code'] ?? 200);
    }

    public function confirmFamilyFile(Request $request, int $patient): JsonResponse
    {
        $validated = $request->validate(['same' => 'required|boolean']);
        $clinicId = (int) ($this->adminHubService->getActiveClinic()?->id ?? 0);
        $file = Patient::withoutGlobalScopes()->where('clinic_id', $clinicId)->whereKey($patient)->firstOrFail();
        abort_unless(FamilyAccess::waitingForClinicConfirmation($file), 404);

        $notes = is_array($file->notes) ? $file->notes : (json_decode((string) $file->notes, true) ?: []);
        unset($notes['family_confirm_pending']);
        if (filter_var($validated['same'], FILTER_VALIDATE_BOOLEAN)) {
            $file->forceFill(['notes' => $notes])->save();

            return response()->json(['success' => true, 'message' => __('تم التأكيد. العائلة يمكنها متابعة الملف الآن.')]);
        }

        $file->forceFill(['notes' => $notes, 'global_profile_id' => null])->save();

        return response()->json(['success' => true, 'message' => __('تم فصل الملف عن حساب العائلة.')]);
    }

    public function patientEmr(int $id): View
    {
        $data = $this->adminHubService->getPatientEmrData($id);
        if (! ($data['success'] ?? false)) {
            abort($data['status_code'] ?? 404, $data['message'] ?? __('الملف الطبي غير متاح.'));
        }

        return view('clinic.patients.emr', compact('data'));
    }

    public function patientEmrQuick(int $id): JsonResponse
    {
        $data = $this->adminHubService->getPatientEmrData($id);

        return response()->json($data, $data['status_code'] ?? 200);
    }

    public function incomingLabReports(): View
    {
        $clinicId = $this->adminHubService->getActiveClinic()?->id;
        $staff = auth('clinic_web')->user() ?? auth('staff')->user();
        $doctor = $staff?->staff_type === 'doctor' ? $staff : null;
        $access = app(DoctorPatientAccessService::class);
        $reports = collect();

        if ($clinicId && TableCheck::exists('lab_reports')) {
            $query = LabReport::query()
                ->with('patient:id,name,phone')
                ->where('clinic_id', $clinicId);

            if ($doctor) {
                $access->scopeLabReportsForDoctor($query, $doctor, (int) $clinicId);
                $query->whereHas('patient', fn ($patients) => $access->scopePatientsForDoctor($patients, $doctor, (int) $clinicId));
            } elseif (! $staff || ! $staff->hasPermission(MedicalRecordsPermission::KEY)) {
                $query->whereRaw('1 = 0');
            }

            $reports = $query->latest()->paginate(20);
        }

        return view('clinic.lab-reports.index', compact('reports'));
    }

    public function reviewLabReport(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $staff = auth('clinic_web')->user() ?? auth('staff')->user();

        abort_unless(
            $staff instanceof ClinicStaff && (
                $staff->staff_type === 'doctor' ||
                $staff->hasPermission('manage_patients') ||
                $staff->hasPermission('view_patients')
            ),
            403,
            __('غير مصرح: ليس لديك الصلاحية لمراجعة تقارير وتحاليل المرضى.')
        );

        $clinicId = (int) ($clinic?->id ?? $staff->clinic_id);
        $report = LabReport::where('clinic_id', $clinicId)->find($id);
        if (! $report) {
            abort(404, __('التقرير الطبي المطلوب غير موجود في هذه العيادة.'));
        }

        if ($staff->staff_type === 'doctor') {
            $access = app(DoctorPatientAccessService::class);
            if (($report->doctor_id !== null && (int) $report->doctor_id !== (int) $staff->id)
                || ! $access->canAccessPatient($staff, $clinicId, (int) $report->patient_id)) {
                abort(404, __('التقرير الطبي المطلوب غير متاح.'));
            }
        } elseif (! $staff->hasPermission('manage_patients')) {
            abort(403, __('غير مصرح بمراجعة هذا التقرير الطبي.'));
        }

        $validated = $request->validate([
            'doctor_notes' => ['required', 'string', 'max:1000'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        $doctorNotes = trim($validated['doctor_notes']);
        $newStatus = $validated['status'] ?? 'تمت المراجعة والتقييم';
        $updatedNotes = $report->notes
            ? ($report->notes."\n[تقييم الطبيب]: ".$doctorNotes)
            : '[تقييم الطبيب]: '.$doctorNotes;

        $report->update([
            'doctor_id' => $staff->id,
            'status' => $newStatus,
            'notes' => $updatedNotes,
        ]);

        try {
            if (TableCheck::exists('mobile_patient_notifications')) {
                MobilePatientNotification::create([
                    'clinic_id' => $clinicId,
                    'patient_id' => $report->patient_id,
                    'type' => 'lab_report_reviewed',
                    'reference_type' => 'lab_report',
                    'reference_id' => $report->id,
                    'title' => 'تمت مراجعة نتائج التحاليل والأشعة 📋',
                    'title_en' => 'Your lab and imaging results were reviewed 📋',
                    'message' => 'قام الطبيب بمراجعة تقرير ('.$report->title.') وأضاف التقييم الطبي: '.$doctorNotes,
                    'message_en' => 'The doctor reviewed the report ('.$report->title.') and added: '.$doctorNotes,
                    'action_url' => route('mobile.profile.lab-reports'),
                    'action_label' => 'عرض التقرير',
                    'action_label_en' => 'View report',
                    'icon' => 'assignment_turned_in',
                    'color' => 'emerald',
                ]);
            }
        } catch (\Throwable) {
        }

        $msg = __('تم تسجيل التقييم الطبي وإشعار المريض بنجاح.');
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => [
                    'id' => $report->id,
                    'status' => $report->status,
                    'notes' => $report->notes,
                ],
            ]);
        }

        return redirect()->route('clinic.lab-reports')->with('status', $msg);
    }

    public function patientDietInstructions(int $id): View
    {
        $data = $this->adminHubService->getPatientDietInstructionsData($id);
        if (! ($data['success'] ?? false)) {
            abort($data['status_code'] ?? 404, $data['message'] ?? __('المريض غير مسجل.'));
        }

        return view('clinic.patients.diet', compact('data'));
    }

    public function storePatientDietInstruction(Request $request, int $id): JsonResponse|RedirectResponse
    {
        if (! DoctorAdminAccess::canWriteDietInstructions(auth('clinic_web')->user())) {
            abort(403, __('ليس لديك صلاحية تعديل الملف الطبي للمريض.'));
        }

        $validated = $request->validate([
            'category' => 'required|string|max:100',
            'category_en' => 'nullable|string|max:100',
            'title' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'summary' => 'nullable|string|max:1000',
            'summary_en' => 'nullable|string|max:1000',
            'tips' => 'nullable',
            'tips_en' => 'nullable',
            'color' => 'nullable|string|in:emerald,blue,purple,amber,rose',
            'icon' => 'nullable|string|max:50',
        ]);

        $result = $this->adminHubService->storePatientDietInstruction($id, $validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشل إضافة التوجيه الطبي.'));
        }

        return redirect()->route('clinic.patients.diet-instructions', $id)->with('status', $result['message']);
    }

    public function destroyPatientDietInstruction(Request $request, int $id, string $instructionId): JsonResponse|RedirectResponse
    {
        if (! DoctorAdminAccess::canWriteDietInstructions(auth('clinic_web')->user())) {
            abort(403, __('ليس لديك صلاحية تعديل الملف الطبي للمريض.'));
        }

        $result = $this->adminHubService->deletePatientDietInstruction($id, $instructionId);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشل حذف التوجيه الطبي.'));
        }

        return redirect()->route('clinic.patients.diet-instructions', $id)->with('status', $result['message']);
    }

    public function prescriptions(Request $request): View
    {
        try {
            $data = $this->adminHubService->getPrescriptionsListData($request);
        } catch (\Illuminate\Database\QueryException $e) {
            if (! str_contains($e->getMessage(), 'patient_family_links')) {
                throw $e;
            }
            $clinic = $this->adminHubService->getActiveClinic();
            $clinicId = (int) ($clinic?->id ?? 0);
            $rows = \App\Models\Prescription::query()
                ->with(['patient', 'doctor'])
                ->where('clinic_id', $clinicId)
                ->latest('prescription_date')
                ->latest('id')
                ->limit(100)
                ->get()
                ->map(fn ($rx) => [
                    'id' => $rx->id,
                    'code' => 'RX-'.$rx->id,
                    'title' => $rx->title,
                    'patient_id' => $rx->patient_id,
                    'patient_name' => $rx->patient?->name ?? __('مريض غير محدد'),
                    'patient_phone' => $rx->patient?->phone ?? '',
                    'doctor_name' => $rx->doctor?->name ?? __('طبيب العيادة'),
                    'date' => $rx->prescription_date ? \Carbon\Carbon::parse($rx->prescription_date)->translatedFormat('d F Y') : __('غير محدد'),
                    'notes' => $rx->readableNotes(),
                    'file_url' => $rx->file_url,
                ]);
            $data = [
                'clinic_name' => $clinic?->name ?? __('العيادة'),
                'prescriptions' => $rows,
                'summary' => ['total' => $rows->count(), 'this_month' => $rows->count()],
                'search' => $request->query('search'),
            ];
        }

        return view('clinic.prescriptions.index', compact('data'));
    }

    public function createPrescription(Request $request): View
    {
        $patientId = $request->query('patient_id') ? (int) $request->query('patient_id') : null;
        $data = $this->adminHubService->getCreatePrescriptionData($patientId);

        return view('clinic.prescriptions.create', compact('data'));
    }

    public function storePrescription(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'patient_id' => 'required|integer',
            'title' => 'required|string|max:255',
            'prescription_date' => 'nullable|date',
            'general_notes' => 'nullable|string|max:2000',
            'medications' => 'nullable|array',
            'medications.*.name' => 'nullable|string|max:255',
            'medications.*.dose' => 'nullable|string|max:100',
            'medications.*.frequency' => 'nullable|string|max:100',
            'medications.*.duration' => 'nullable|string|max:100',
            'medications.*.instructions' => 'nullable|string|max:255',
        ]);

        $result = $this->adminHubService->storePrescription($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشل إصدار الروشتة الطبية.'))->withInput();
        }

        return redirect()->route('clinic.prescriptions')->with('status', $result['message']);
    }
}
