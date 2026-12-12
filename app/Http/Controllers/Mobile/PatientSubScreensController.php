<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Concerns\SerializesMobileApiPayload;
use App\Http\Controllers\Controller;
use App\Services\Mobile\PatientSubScreensService;
use Illuminate\View\View;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Modules\Patient\Services\LabReportService;
use Modules\Patient\Services\PrescriptionService;

class PatientSubScreensController extends Controller
{
    use SerializesMobileApiPayload;

    public function __construct(
        protected PatientSubScreensService $subScreensService,
        protected PrescriptionService $prescriptionService,
        protected LabReportService $labReportService
    ) {}

    /**
     * 1. Edit Profile Screen
     */
    public function editProfile(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getEditProfileData($request);

        return view('mobile.profile.edit', compact('data'));
    }

    /**
     * 2. Comprehensive Medical History & Allergies Screen
     */
    public function medicalHistory(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getMedicalHistoryData($request);

        return view('mobile.profile.medical-history', compact('data'));
    }

    /**
     * 3. Prescriptions & Medications Archive Screen
     */
    public function prescriptions(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getPrescriptionsData($request);

        return view('mobile.profile.prescriptions', compact('data'));
    }

    /**
     * 4. Lab Tests & Radiology Reports Screen
     */
    public function labReports(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getLabReportsData($request);

        return view('mobile.profile.lab-reports', compact('data'));
    }

    /**
     * 5. Care Instructions & Diet Nutrition Screen
     */
    public function dietInstructions(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getDietInstructionsData($request);

        return view('mobile.profile.diet-instructions', compact('data'));
    }

    /**
     * 6. Family Members & Dependents Screen (Excluded from MVP)
     */
    /**
     * 7. Medication Refill Request Screen (Excluded from MVP)
     */
    public function refillRequest(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('mobile.profile.prescriptions')->with('info', __('mobile.backend.profile.refill_mvp_disabled'));
    }

    /**
     * 8. Payment Methods & Wallets Screen
     */
    public function paymentMethods(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getPaymentMethodsData($request);

        return view('mobile.profile.payment-methods', compact('data'));
    }


    /**
     * Handle updating patient profile.
     */
    public function updateProfile(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
    {
        $patient = $this->currentPatient($request);
        abort_unless($patient instanceof \App\Models\Patient, 401);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'blood_type' => ['nullable', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'in:male,female,ذكر,أنثى'],
            'national_id' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
        ]);
        // National ID: added once (valid, not someone else's account), then locked.
        $account = $patient->globalProfile;
        $idNumber = \App\Support\NationalId::normalize($validated['national_id'] ?? null);
        $identity = [];
        if ($idNumber !== '' && ! $patient->hasIdentityDocument() && ! $account?->hasIdentityDocument()) {
            $parsed = \App\Support\NationalId::parse($idNumber);
            if (! $parsed) {
                return back()->withErrors(['national_id' => __('الرقم القومي غير صحيح (14 رقماً).')])->withInput($request->except('national_id'));
            }
            $hash = \App\Support\NationalId::hash(\App\Support\NationalId::TYPE_NATIONAL_ID, $idNumber);
            $takenByAccount = \Modules\Auth\Models\PatientGlobalProfile::where('national_id_hash', $hash)
                ->when($account, fn ($q) => $q->whereKeyNot($account->id))->exists();
            $takenInClinic = \App\Models\Patient::withoutGlobalScopes()->where('clinic_id', $patient->clinic_id)
                ->where('national_id_hash', $hash)->whereKeyNot($patient->id)->exists();
            if ($takenByAccount || $takenInClinic) {
                return back()->withErrors(['national_id' => __('الرقم القومي مسجل لشخص آخر. تواصل مع الدعم.')])->withInput($request->except('national_id'));
            }
            $identity = \App\Models\Patient::identityAttributes(\App\Support\NationalId::TYPE_NATIONAL_ID, $idNumber);
            $validated['birth_date'] = $parsed['birth_date']->toDateString();
            $validated['gender'] = $parsed['gender'];
            if ($account) {
                $account->forceFill($identity + ['birth_date' => $validated['birth_date'], 'gender' => $validated['gender']])->save();
            }
        }

        $patient->update($identity + [
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'],
            'birth_date' => $validated['birth_date'] ?? null,
            'gender' => $validated['gender'] ?? null,
        ]);
        $notes = is_array($patient->notes) ? $patient->notes : [];
        foreach (['blood_type', 'address', 'emergency_contact_name', 'emergency_contact_phone'] as $key) {
            if (array_key_exists($key, $validated)) {
                $notes[$key] = $validated[$key];
            }
        }
        $patient->notes = $notes;
        $patient->save();

        return back()->with('success', __('mobile.backend.profile.profile_updated'));
    }

    /**
     * Handle uploading a new lab report or radiology file from patient mobile.
     */
    public function uploadLabReport(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        abort_if($request->attributes->get('clinicflows_preview_patient'), 401, __('mobile.backend.common.login_patient_required'));

        $patient = $this->currentPatient($request);
        if (! $patient instanceof \App\Models\Patient && $request->user() instanceof \App\Models\Patient) {
            $patient = $request->user();
        }

        abort_unless($patient instanceof \App\Models\Patient, 401, __('mobile.backend.common.login_patient_required'));

        $clinicId = $patient->clinic_id ?? $request->query('clinic_id') ?? session('active_clinic_id');
        abort_unless($clinicId, 422, __('mobile.backend.common.no_linked_clinic'));

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpeg,png,jpg,webp', 'max:15360'],
            'title' => ['required', 'string', 'max:150'],
            'lab_name' => ['required', 'string', 'max:150'],
            'report_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $fileService = app(\App\Services\FileService::class);
        $uploaded = $fileService->upload(
            file: $request->file('file'),
            directory: "lab_reports/{$clinicId}/{$patient->id}",
            disk: 'local',
            compressionProfile: 'medical',
            ledgerCategory: 'medical',
            clinicId: (int) $clinicId
        );

        $report = \Modules\Patient\Models\LabReport::create([
            'clinic_id' => $clinicId,
            'patient_id' => $patient->id,
            'doctor_id' => null,
            'source' => 'patient_upload',
            'title' => $validated['title'],
            'lab_name' => $validated['lab_name'],
            'report_date' => $validated['report_date'],
            'status' => __('mobile.backend.profile.lab_pending_review'),
            'notes' => $validated['notes'] ?? null,
            'file_path' => $uploaded['file_path'],
            'file_name' => $uploaded['file_name'],
            'file_type' => $uploaded['file_type'],
            'file_size' => $uploaded['file_size'],
        ]);
        app(\App\Services\Patient\MedicalDocumentAuditService::class)
            ->record('lab_report', $report, 'created');

        $msg = __('mobile.backend.profile.lab_uploaded');

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse([
                'success' => true,
                'message' => $msg,
                'data' => [
                    'id' => 'LAB-'.$report->id,
                    'title' => $report->title,
                    'lab_name' => $report->lab_name,
                    'file_url' => $report->file_url,
                    'report_date' => $report->report_date?->toDateString(),
                ],
            ], 201);
        }

        return redirect()->route('mobile.profile.lab-reports')->with('success', $msg);
    }

    /**
     * Handle uploading a new prescription file/image from patient mobile.
     */
    public function uploadPrescription(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        abort_if($request->attributes->get('clinicflows_preview_patient'), 401, __('mobile.backend.common.login_patient_required'));

        $patient = $this->currentPatient($request);
        if (! $patient instanceof \App\Models\Patient && $request->user() instanceof \App\Models\Patient) {
            $patient = $request->user();
        }

        abort_unless($patient instanceof \App\Models\Patient, 401, __('mobile.backend.common.login_patient_required'));

        $clinicId = $patient->clinic_id ?? $request->query('clinic_id') ?? session('active_clinic_id');
        abort_unless($clinicId, 422, __('mobile.backend.common.no_linked_clinic'));

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpeg,png,jpg,webp', 'max:15360'],
            'title' => ['required', 'string', 'max:150'],
            'prescription_date' => ['nullable', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $fileService = app(\App\Services\FileService::class);
        $uploaded = $fileService->upload(
            file: $request->file('file'),
            directory: "prescriptions/{$clinicId}/{$patient->id}",
            disk: 'local',
            compressionProfile: 'medical',
            ledgerCategory: 'medical',
            clinicId: (int) $clinicId
        );

        $prescription = \Modules\Patient\Models\Prescription::create([
            'clinic_id' => $clinicId,
            'patient_id' => $patient->id,
            'doctor_id' => null,
            'source' => 'patient_upload',
            'title' => $validated['title'],
            'prescription_date' => $validated['prescription_date'] ?? now()->toDateString(),
            'notes' => $validated['notes'] ?? null,
            'file_path' => $uploaded['file_path'],
            'file_name' => $uploaded['file_name'],
            'file_type' => $uploaded['file_type'],
            'file_size' => $uploaded['file_size'],
            'is_refillable' => false,
        ]);
        app(\App\Services\Patient\MedicalDocumentAuditService::class)
            ->record('prescription', $prescription, 'created');

        $msg = __('mobile.backend.profile.rx_uploaded');

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse([
                'success' => true,
                'message' => $msg,
                'data' => [
                    'id' => 'RX-'.$prescription->id,
                    'title' => $prescription->title,
                    'file_url' => $prescription->file_url,
                    'prescription_date' => $prescription->prescription_date?->toDateString(),
                ],
            ], 201);
        }

        return redirect()->route('mobile.profile.prescriptions')->with('success', $msg);
    }

    /**
     * Secure download for Prescription files with strict tenant & ownership authorization.
     */
    public function downloadPrescription(\Illuminate\Http\Request $request, int $id): \Symfony\Component\HttpFoundation\Response
    {
        [$patient, $staff] = $this->resolveMedicalFilePrincipal($request);
        $owner = $patient ? $this->familyFileOwner($patient, \Modules\Patient\Models\Prescription::class, $id) : null;

        return $this->prescriptionService->downloadPrescription(
            $id,
            $owner ? (int) $owner->id : ($patient ? (int) $patient->id : null),
            (int) ($owner?->clinic_id ?? $patient?->clinic_id ?? $staff?->clinic_id),
            $staff?->staff_type === 'doctor' ? (int) $staff->id : null
        );
    }

    /**
     * Secure download for Lab Reports with strict tenant & ownership authorization.
     */
    public function downloadLabReport(\Illuminate\Http\Request $request, int $id): \Symfony\Component\HttpFoundation\Response
    {
        [$patient, $staff] = $this->resolveMedicalFilePrincipal($request);
        $owner = $patient ? $this->familyFileOwner($patient, \Modules\Patient\Models\LabReport::class, $id) : null;

        return $this->labReportService->downloadLabReport(
            $id,
            $owner ? (int) $owner->id : ($patient ? (int) $patient->id : null),
            (int) ($owner?->clinic_id ?? $patient?->clinic_id ?? $staff?->clinic_id),
            $staff?->staff_type === 'doctor' ? (int) $staff->id : null
        );
    }

    /**
     * A file in a family member's record that this account may open (null otherwise, and for its own files).
     */
    private function familyFileOwner($patient, string $modelClass, int $id): ?\Modules\Patient\Models\Patient
    {
        $ownerId = (int) ($modelClass::withoutGlobalScopes()->whereKey($id)->value('patient_id') ?? 0);
        if (! $ownerId || in_array($ownerId, \App\Support\Family\FamilyAccess::ownPatientIds($patient), true)) {
            return null;
        }
        if (! in_array($ownerId, \App\Support\Family\FamilyAccess::medicalPatientIds($patient), true)) {
            return null;
        }

        return \Modules\Patient\Models\Patient::withoutGlobalScopes()->find($ownerId);
    }

    /** Resolve the authenticated patient or a permissioned clinic staff member for private-file delivery. */
    /**
     * The signed-in patient, whether they came in through the website login or the
     * app's own login (token/session). Saving used to read only the website login,
     * so from the app it failed with 401.
     */
    private function currentPatient(\Illuminate\Http\Request $request): ?\App\Models\Patient
    {
        foreach ([auth('patient')->user(), auth()->user(), $request->user()] as $candidate) {
            if ($candidate instanceof \App\Models\Patient) {
                return $candidate;
            }
        }

        $resolved = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient($request);
        if ($resolved instanceof \App\Models\Patient) {
            return $resolved;
        }

        return $resolved ? \App\Models\Patient::withoutGlobalScopes()->find($resolved->getKey()) : null;
    }

    private function resolveMedicalFilePrincipal(\Illuminate\Http\Request $request): array
    {
        $patient = auth('patient')->user();
        if (! $patient instanceof Patient) {
            $patient = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient($request);
        }
        if (! $patient instanceof Patient && $request->user() instanceof Patient) {
            $patient = $request->user();
        }

        if ($patient instanceof Patient) {
            abort_unless($patient->clinic_id, 403, __('mobile.backend.profile.account_no_clinic'));
            abort_if(\App\Models\BlockedPhone::isBlocked((string) $patient->phone), 403, __('mobile.backend.profile.phone_blocked'));
            $this->scopeDownloadToClinic((int) $patient->clinic_id);

            return [$patient, null];
        }

        $staff = auth('staff')->user();
        if (! $staff instanceof ClinicStaff) {
            $staff = app(\App\Services\Mobile\MobileBrowserSession::class)->resolveStaff($request);
        }
        if (! $staff instanceof ClinicStaff && $request->user() instanceof ClinicStaff) {
            $staff = $request->user();
        }

        abort_unless($staff instanceof ClinicStaff && $staff->is_active && $staff->clinic_id, 401, __('mobile.backend.profile.login_to_download_file'));

        $canReadClinicFiles = $staff->staff_type === 'doctor'
            || $staff->hasPermission('view_patients')
            || $staff->hasPermission('manage_patients')
            || $staff->hasPermission('manage_prescriptions');
        abort_unless($canReadClinicFiles, 403, __('mobile.backend.profile.no_medical_download_permission'));
        $this->scopeDownloadToClinic((int) $staff->clinic_id);

        return [null, $staff];
    }

    /**
     * The download links sit outside the patient/staff route groups, so nothing has picked
     * the clinic yet and the tenant scope hides every record (a 404). Use the signed-in
     * person's own clinic; the ownership checks in the services still apply.
     */
    private function scopeDownloadToClinic(int $clinicId): void
    {
        $tenants = app(\App\Services\Tenancy\TenantManager::class);
        if ($tenants->getTenantId() !== $clinicId) {
            $tenants->setTenantById($clinicId);
        }
    }

    /**
     * Handle submitting medication refill request.
     */
    public function submitRefillRequest(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        // Medication refills are switched off: doctors aren't linked to a pharmacy.
        abort(404);

        $patient = auth('patient')->user() ?? $request->user();
        abort_unless($patient instanceof \App\Models\Patient && $patient->clinic_id, 401, __('mobile.backend.profile.login_patient_linked_clinic'));
        $validated = $request->validate([
            'medications' => ['required', 'array', 'min:1'],
            'medications.*' => ['required', 'integer', 'distinct'],
            'delivery_method' => ['required', 'in:pickup,delivery'],
            'delivery_address' => ['required_if:delivery_method,delivery', 'nullable', 'string', 'max:1000'],
            'patient_note' => ['nullable', 'string', 'max:1000'],
        ]);
        abort_unless(\Illuminate\Support\Facades\Schema::hasTable('medication_refill_requests'), 503, __('mobile.backend.profile.refill_migration_pending'));

        $connectionName = config('tenancy.tenant_connection');
        $connection = ($connectionName && config("database.connections.{$connectionName}") && ! app()->runningUnitTests() && \Illuminate\Support\Facades\DB::connection()->getDriverName() !== 'sqlite')
            ? $connectionName
            : null;

        \Illuminate\Support\Facades\DB::connection($connection)->transaction(function () use ($patient, $validated) {
            $prescriptions = \Modules\Patient\Models\Prescription::query()
                ->where('clinic_id', $patient->clinic_id)->where('patient_id', $patient->id)
                ->where('is_refillable', true)->whereColumn('refills_used', '<', 'refills_allowed')
                ->whereIn('id', $validated['medications'])->lockForUpdate()->get();
            abort_if($prescriptions->count() !== count($validated['medications']), 422, __('mobile.backend.profile.rx_not_refillable'));

            $hasPendingRequest = \Modules\Patient\Models\MedicationRefillRequest::query()
                ->where('clinic_id', $patient->clinic_id)
                ->where('patient_id', $patient->id)
                ->whereIn('prescription_id', $prescriptions->pluck('id'))
                ->where('status', 'pending')
                ->exists();
            abort_if($hasPendingRequest, 409, __('mobile.backend.profile.refill_pending_exists'));

            foreach ($prescriptions as $prescription) {
                \Modules\Patient\Models\MedicationRefillRequest::create([
                    'clinic_id' => $patient->clinic_id,
                    'patient_id' => $patient->id,
                    'prescription_id' => $prescription->id,
                    'delivery_method' => $validated['delivery_method'],
                    'delivery_address' => $validated['delivery_method'] === 'delivery' ? ($validated['delivery_address'] ?? null) : null,
                    'patient_note' => $validated['patient_note'] ?? null,
                    'status' => 'pending',
                ]);
            }
        });

        $message = __('mobile.backend.profile.refill_submitted');

        return $request->wantsJson() || $request->ajax()
            ? $this->mobileApiResponse(['success' => true, 'message' => $message])
            : redirect()->route('mobile.profile.prescriptions')->with('success', $message);
    }

    public function addMedicalRecord(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $patient = $this->currentPatient($request);
        abort_unless($patient instanceof \App\Models\Patient, 401);
        $validated = $request->validate([
            'type' => ['required', 'in:allergy,chronic_disease,surgery,family_history'],
            'name' => ['required', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $notes = is_array($patient->notes) ? $patient->notes : [];
        $key = match ($validated['type']) {
            'allergy' => 'allergies',
            'chronic_disease' => 'chronic_diseases',
            'surgery' => 'surgeries',
            'family_history' => 'family_history',
        };
        $records = is_array($notes[$key] ?? null) ? $notes[$key] : [];
        $records[] = ['name' => $validated['name'], 'notes' => $validated['notes'] ?? null, 'created_at' => now()->toIso8601String()];
        $notes[$key] = $records;
        $patient->notes = $notes;
        $patient->save();

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse(['success' => true, 'message' => __('mobile.backend.profile.medical_record_saved')]);
        }

        return back()->with('success', __('mobile.backend.profile.medical_record_saved'));
    }


    /**
     * 15. Patient Referral & Loyalty Rewards Screen
     */
    public function referral(\Illuminate\Http\Request $request): View
    {
        $patient = $this->currentPatient($request);
        if (! $patient instanceof \App\Models\Patient) {
            $patient = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient($request);
        }

        $adminHubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
        $clinic = $adminHubService->getActiveClinic();
        $settings = $adminHubService->getClinicState('referral_program_settings', [
            'is_enabled' => true,
            'points_per_referral' => 100,
            'point_cash_value' => 0.5,
            'patient_discount_percent' => 15,
            'min_spend_for_reward' => 150,
        ]);

        $notes = is_array($patient?->notes) ? $patient->notes : [];
        $ref = is_array($notes['referral'] ?? null) ? $notes['referral'] : [];
        $points = (int) ($ref['total_points'] ?? ($notes['referral_points'] ?? 0));
        $successCount = (int) ($ref['successful_referrals'] ?? 0);
        $code = $ref['referral_code'] ?? ('REF'.str_pad((string) ($patient?->id ?? 1), 5, '0', STR_PAD_LEFT));
        $cashValue = $points * (float) ($settings['point_cash_value'] ?? 0.5);

        $data = [
            'patient' => $patient,
            'clinic' => $clinic,
            'clinic_name' => $clinic?->name ?? __('mobile.backend.common.medical_clinic_fallback'),
            'referral_code' => $code,
            'points' => $points,
            'cash_value' => $cashValue,
            'cash_value_formatted' => __('mobile.backend.common.egp_amount', ['amount' => number_format($cashValue, 1)]),
            'successful_referrals' => $successCount,
            'settings' => $settings,
            'share_link' => url('/?ref='.$code),
            'history' => is_array($ref['history'] ?? null) ? $ref['history'] : [],
        ];

        return view('mobile.profile.referral', compact('data'));
    }
}
