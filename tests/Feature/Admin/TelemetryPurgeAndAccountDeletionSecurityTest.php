<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\AccountDeletionRequest;
use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicAppCrashLog;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\Clinic\Models\Branch;
use Modules\Notification\Models\DeviceToken;
use Modules\Patient\Models\MedicationRefillRequest;
use Modules\Patient\Models\PatientDispute;
use Modules\Patient\Models\Patient as ModulePatient;
use Modules\Patient\Models\Prescription;
use Modules\Payment\Models\Payment;
use Tests\TestCase;

class TelemetryPurgeAndAccountDeletionSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Clinic $clinic;

    protected Branch $branch;

    protected ClinicStaff $doctor;

    protected ClinicApp $clinicApp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'password' => Hash::make('SecretPass123!'),
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'name' => 'عيادة الأمان الطبي',
            'doctor_name' => 'د. طارق محمود',
            'doctor_phone' => '01000001111',
            'primary_color' => '#10b981',
            'status' => 'active',
            'app_type' => 'white_label',
        ]);

        $this->branch = Branch::factory()->create([
            'clinic_id' => $this->clinic->id,
        ]);

        $this->doctor = ClinicStaff::factory()->create([
            'clinic_id' => $this->clinic->id,
            'staff_type' => 'doctor',
        ]);

        $this->clinicApp = ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'تطبيق عيادة الأمان',
            'primary_color' => '#10b981',
            'android_package_name' => 'com.aman.clinic',
            'version' => '1.0.0',
            'build_number' => 1,
            'status' => 'published',
            'crash_reports_count' => 2,
        ]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    public function test_telemetry_purge_requires_valid_admin_password(): void
    {
        ClinicAppCrashLog::create([
            'clinic_app_id' => $this->clinicApp->id,
            'clinic_id' => $this->clinic->id,
            'app_version' => '1.0.0',
            'build_id' => '1',
            'platform' => 'android',
            'error_message' => 'Test Crash',
            'status' => 'open',
        ]);

        $missingPassResponse = $this->actingAs($this->admin, 'web')
            ->post(route('admin.clinic-apps.telemetry.purge'), []);

        $missingPassResponse->assertSessionHasErrors('password');
        $this->assertEquals(1, ClinicAppCrashLog::count());
        $this->assertEquals(0, ActivityLog::where('action', 'telemetry.purged')->count());

        $wrongPassResponse = $this->actingAs($this->admin, 'web')
            ->post(route('admin.clinic-apps.telemetry.purge'), [
                'password' => 'WrongPassword!',
            ]);

        $wrongPassResponse->assertSessionHasErrors('password');
        $this->assertEquals(1, ClinicAppCrashLog::count());
        $this->assertEquals(0, ActivityLog::where('action', 'telemetry.purged')->count());
    }

    public function test_telemetry_purge_supports_resolved_scope_and_records_audit_log(): void
    {
        $openCrash = ClinicAppCrashLog::create([
            'clinic_app_id' => $this->clinicApp->id,
            'clinic_id' => $this->clinic->id,
            'app_version' => '1.0.0',
            'build_id' => '1',
            'platform' => 'android',
            'error_message' => 'Open Crash',
            'status' => 'open',
        ]);

        $resolvedCrash = ClinicAppCrashLog::create([
            'clinic_app_id' => $this->clinicApp->id,
            'clinic_id' => $this->clinic->id,
            'app_version' => '1.0.0',
            'build_id' => '1',
            'platform' => 'android',
            'error_message' => 'Resolved Crash',
            'status' => 'resolved',
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->post(route('admin.clinic-apps.telemetry.purge'), [
                'password' => 'SecretPass123!',
                'scope' => 'resolved',
            ]);

        $response->assertRedirect(route('admin.clinic-apps.telemetry'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clinic_app_crash_logs', ['id' => $openCrash->id]);
        $this->assertDatabaseMissing('clinic_app_crash_logs', ['id' => $resolvedCrash->id]);

        $this->clinicApp->refresh();
        $this->assertSame(1, (int) $this->clinicApp->crash_reports_count);

        $log = ActivityLog::where('action', 'telemetry.purged')->first();
        $this->assertNotNull($log);
        $this->assertSame($this->admin->id, (int) $log->causer_id);
        $this->assertSame('resolved', $log->metadata['scope'] ?? null);
        $this->assertSame(1, $log->metadata['purged_count'] ?? null);
    }

    public function test_account_deletion_completes_with_soft_delete_anonymization_token_revocation_and_audit_log(): void
    {
        $patient = Patient::factory()->create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد علي محمد',
            'phone' => '01099887766',
            'email' => 'ahmed@example.com',
            'notes' => ['allergy' => 'penicillin'],
        ]);

        // Create tokens using both App\Models\Patient and Modules\Patient\Models\Patient morph classes
        $patient->createToken('app-patient-token');
        ModulePatient::withoutGlobalScopes()->findOrFail($patient->id)->createToken('module-patient-token');

        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id' => $patient->id,
            'token' => 'fcm-token-app-1',
            'platform' => 'android',
        ]);
        DeviceToken::create([
            'tokenable_type' => ModulePatient::class,
            'tokenable_id' => $patient->id,
            'token' => 'fcm-token-module-2',
            'platform' => 'ios',
        ]);

        // Historical completed appointment and paid payment must remain intact
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => now()->subDays(10)->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'paid_amount' => 300,
            'remaining_amount' => 0,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'amount' => 300,
            'status' => 'paid',
            'payment_method' => 'card',
            'paid_at' => now()->subDays(10),
        ]);

        $deletionRequest = AccountDeletionRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patient->id,
            'patient_name' => $patient->name,
            'patient_phone' => $patient->phone,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->post(route('admin.account-deletion-requests.update', $deletionRequest), ['clinic_id' => $deletionRequest->clinic_id,
                'action' => 'complete',
                'note' => 'تمت الموافقة وتنفيذ طلب المريض.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        // Patient is soft-deleted and PII anonymized
        $this->assertSoftDeleted('patients', ['id' => $patient->id]);
        $trashedPatient = Patient::withoutGlobalScopes()->withTrashed()->findOrFail($patient->id);
        $this->assertSame("حساب محذوف #{$patient->id}", $trashedPatient->name);
        $this->assertStringStartsWith("deleted_{$patient->id}_", $trashedPatient->phone);
        $this->assertNull($trashedPatient->email);
        $this->assertNull($trashedPatient->password);
        $this->assertNull($trashedPatient->notes);

        // Excluded from active Patient queries, allowing re-registration with the freed phone number
        $this->assertNull(Patient::withoutGlobalScopes()->where('phone', '01099887766')->first());
        $newPatient = Patient::factory()->create([
            'clinic_id' => $this->clinic->id,
            'phone' => '01099887766',
        ]);
        $this->assertNotSame($patient->id, $newPatient->id);

        // Sanctum tokens and device tokens are completely revoked
        $this->assertSame(0, DB::table('personal_access_tokens')->where('tokenable_id', $patient->id)->count());
        $this->assertSame(0, DB::table('device_tokens')->where('tokenable_id', $patient->id)->count());

        // Historical appointment and payment remain intact and resolve trashed patient cleanly
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'patient_id' => $patient->id]);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'patient_id' => $patient->id]);
        $this->assertSame($trashedPatient->name, $appointment->fresh()->patient?->name);
        $this->assertSame($trashedPatient->name, $payment->fresh()->patient?->name);

        // Deletion request keeps patient_id link and is marked completed with audit log
        $deletionRequest->refresh();
        $this->assertSame('completed', $deletionRequest->status);
        $this->assertSame($patient->id, (int) $deletionRequest->patient_id);
        $this->assertSame($this->admin->id, (int) $deletionRequest->reviewed_by);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'account_deletion.completed',
            'causer_id' => $this->admin->id,
            'subject_id' => $deletionRequest->id,
        ]);
    }

    public function test_account_deletion_cannot_reprocess_completed_or_rejected_requests(): void
    {
        $patient = Patient::factory()->create(['clinic_id' => $this->clinic->id]);

        $completedRequest = AccountDeletionRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patient->id,
            'patient_name' => $patient->name,
            'patient_phone' => $patient->phone,
            'status' => 'completed',
            'admin_note' => 'إغلاق نهائي',
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now()->subDay(),
        ]);

        foreach (['reject', 'hold', 'complete'] as $action) {
            $res = $this->actingAs($this->admin, 'web')
                ->post(route('admin.account-deletion-requests.update', $completedRequest), ['clinic_id' => $completedRequest->clinic_id,
                    'action' => $action,
                    'note' => 'محاولة إعادة فتح',
                ]);
            $res->assertSessionHasErrors('action');
        }

        $completedRequest->refresh();
        $this->assertSame('completed', $completedRequest->status);
        $this->assertSame('إغلاق نهائي', $completedRequest->admin_note);

        $rejectedRequest = AccountDeletionRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patient->id,
            'patient_name' => $patient->name,
            'patient_phone' => $patient->phone,
            'status' => 'rejected',
            'admin_note' => 'مرفوض مسبقاً',
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now()->subDay(),
        ]);

        $reprocessRejected = $this->actingAs($this->admin, 'web')
            ->post(route('admin.account-deletion-requests.update', $rejectedRequest), ['clinic_id' => $rejectedRequest->clinic_id,
                'action' => 'complete',
            ]);
        $reprocessRejected->assertSessionHasErrors('action');
        $this->assertNull(Patient::withoutGlobalScopes()->find($patient->id)?->deleted_at);

        // UI hides action form for closed requests
        $indexResponse = $this->actingAs($this->admin, 'web')
            ->get(route('admin.account-deletion-requests.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee(__('admin.account_deletion.closed_completed'));
        $indexResponse->assertSee(__('admin.account_deletion.closed_rejected'));
    }

    public function test_account_deletion_is_blocked_when_patient_has_active_appointment_pending_payment_or_dispute(): void
    {
        // 1. Active upcoming appointment blocker
        $patientWithAppt = Patient::factory()->create(['clinic_id' => $this->clinic->id]);
        $patientWithAppt->createToken('active-token');

        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patientWithAppt->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => now()->addDays(2)->format('Y-m-d'),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
        ]);

        $apptRequest = AccountDeletionRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patientWithAppt->id,
            'patient_name' => $patientWithAppt->name,
            'patient_phone' => $patientWithAppt->phone,
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.account-deletion-requests.update', $apptRequest), ['clinic_id' => $apptRequest->clinic_id, 'action' => 'complete'])
            ->assertSessionHasErrors('action');

        $this->assertNull(Patient::withoutGlobalScopes()->find($patientWithAppt->id)?->deleted_at);
        $this->assertSame(1, DB::table('personal_access_tokens')->where('tokenable_id', $patientWithAppt->id)->count());

        // 2. Pending payment blocker
        $patientWithPayment = Patient::factory()->create(['clinic_id' => $this->clinic->id]);
        Payment::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patientWithPayment->id,
            'amount' => 250,
            'status' => 'pending',
            'payment_method' => 'card',
        ]);

        $paymentRequest = AccountDeletionRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patientWithPayment->id,
            'patient_name' => $patientWithPayment->name,
            'patient_phone' => $patientWithPayment->phone,
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.account-deletion-requests.update', $paymentRequest), ['clinic_id' => $paymentRequest->clinic_id, 'action' => 'complete'])
            ->assertSessionHasErrors('action');

        // 3. Open dispute blocker
        $patientWithDispute = Patient::factory()->create(['clinic_id' => $this->clinic->id]);
        PatientDispute::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patientWithDispute->id,
            'dispute_type' => 'refund',
            'subject' => 'نزاع استرداد',
            'description' => 'طلب استرداد قيد التحقيق',
            'status' => 'open',
        ]);

        $disputeRequest = AccountDeletionRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patientWithDispute->id,
            'patient_name' => $patientWithDispute->name,
            'patient_phone' => $patientWithDispute->phone,
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.account-deletion-requests.update', $disputeRequest), ['clinic_id' => $disputeRequest->clinic_id, 'action' => 'complete'])
            ->assertSessionHasErrors('action');

        // 4. Pending medication refill blocker
        $patientWithRefill = Patient::factory()->create(['clinic_id' => $this->clinic->id]);
        $prescription = Prescription::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patientWithRefill->id,
            'doctor_id' => $this->doctor->id,
            'title' => 'روشتة متابعة',
            'prescription_date' => now()->toDateString(),
            'file_path' => 'prescriptions/rx-1.pdf',
            'file_name' => 'rx-1.pdf',
            'is_refillable' => true,
            'refills_allowed' => 2,
            'refills_used' => 0,
        ]);
        MedicationRefillRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patientWithRefill->id,
            'prescription_id' => $prescription->id,
            'delivery_method' => 'clinic_pickup',
            'status' => 'pending',
        ]);

        $refillRequest = AccountDeletionRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patientWithRefill->id,
            'patient_name' => $patientWithRefill->name,
            'patient_phone' => $patientWithRefill->phone,
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.account-deletion-requests.update', $refillRequest), ['clinic_id' => $refillRequest->clinic_id, 'action' => 'complete'])
            ->assertSessionHasErrors('action');

        // Legal hold works when blockers exist, and once cleared can transition to completed
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.account-deletion-requests.update', $disputeRequest), ['clinic_id' => $disputeRequest->clinic_id,
                'action' => 'hold',
                'note' => 'بانتظار حسم النزاع المالي',
            ])
            ->assertSessionHasNoErrors();

        $disputeRequest->refresh();
        $this->assertSame('legal_hold', $disputeRequest->status);

        PatientDispute::where('patient_id', $patientWithDispute->id)->update([
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.account-deletion-requests.update', $disputeRequest), ['clinic_id' => $disputeRequest->clinic_id,
                'action' => 'complete',
                'note' => 'تم حل النزاع وتنفيذ الحذف',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted('patients', ['id' => $patientWithDispute->id]);
        $this->assertSame('completed', $disputeRequest->fresh()->status);
    }
}
