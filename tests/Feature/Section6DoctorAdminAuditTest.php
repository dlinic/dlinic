<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Service;
use Carbon\Carbon;
use Database\Seeders\FullDemoSystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Appointment\Services\QueueService;
use Modules\Patient\Models\LabReport;
use Modules\VideoCall\Models\VideoCall;
use Tests\TestCase;

/**
 * 🏥 Section 6: Comprehensive Doctor Admin Hub & Clinic Management Audit Test.
 *
 * Verifies:
 * - Multi-Doctor & Tenant Isolation: Dr. Yassin (Pediatrics) vs Dr. Farida (Internal Medicine)
 * - S6.1 & S6.2: Dynamic Dashboard KPIs & Strict Patient Directory / EMR Isolation
 * - S6.3 & S6.4: Smart Queue Lifecycle (call_next, in_consultation, completed) & State-Machine Invariants
 * - S6.5: Digital Prescription Issuance & Lab Report Clinical Reviews
 * - S6.7 & S6.8: Financial Revenue Reports Strictly Aggregated from Real DB Payments (Zero Fabrication)
 * - S6.9: Deep Links, Anti-IDOR, and Patient Access Rejection
 */
class Section6DoctorAdminAuditTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;

    protected Clinic $clinic2;

    protected ClinicStaff $doctor1;

    protected ClinicStaff $doctor2;

    protected Branch $branch1;

    protected Branch $branch2;

    protected Service $service1;

    protected Service $service2;

    protected Patient $patientA1;

    protected Patient $patientA2;

    protected Patient $patientA3;

    protected Patient $patientB1;

    protected Patient $patientB2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(FullDemoSystemSeeder::class);

        // Ensure VideoCall migrations are active
        $this->artisan('migrate', ['--path' => 'Modules/VideoCall/database/migrations/tenant', '--force' => true]);

        // 1. Doctor 1: Dr. Yassin (Pediatrics Clinic)
        $this->clinic1 = Clinic::where('slug', 'dr-yassin-pediatrics')->firstOrFail();
        $this->doctor1 = ClinicStaff::where('clinic_id', $this->clinic1->id)
            ->where('phone', '01011111111')
            ->firstOrFail();

        $this->branch1 = Branch::firstOrCreate(
            ['clinic_id' => $this->clinic1->id, 'name' => 'الفرع الرئيسي - المعادي'],
            ['address' => 'شارع النصر المعادي', 'phone' => '01011111111', 'status' => 'active']
        );

        $this->service1 = Service::firstOrCreate(
            ['clinic_id' => $this->clinic1->id, 'title' => 'كشف أطفال واستشارة'],
            ['price' => 300.00, 'duration_minutes' => 30, 'is_active' => true]
        );

        // 2. Doctor 2: Dr. Farida (Internal Medicine Clinic)
        $this->clinic2 = Clinic::where('slug', 'dr-farida-internal')->firstOrFail();
        $this->doctor2 = ClinicStaff::where('clinic_id', $this->clinic2->id)
            ->where('phone', '01022222222')
            ->firstOrFail();

        $this->branch2 = Branch::firstOrCreate(
            ['clinic_id' => $this->clinic2->id, 'name' => 'فرع المهندسين'],
            ['address' => 'شارع مصدق المهندسين', 'phone' => '01022222222', 'status' => 'active']
        );

        $this->service2 = Service::firstOrCreate(
            ['clinic_id' => $this->clinic2->id, 'title' => 'كشف باطنة وسكر'],
            ['price' => 350.00, 'duration_minutes' => 30, 'is_active' => true]
        );

        // 3. Patients under Clinic 1 (Dr. Yassin)
        $this->patientA1 = Patient::where('clinic_id', $this->clinic1->id)
            ->where('phone', '01099990001')
            ->firstOrFail();

        $this->patientA2 = Patient::where('clinic_id', $this->clinic1->id)
            ->where('phone', '01099990002')
            ->firstOrFail();

        $this->patientA3 = Patient::firstOrCreate(
            ['clinic_id' => $this->clinic1->id, 'phone' => '01099990003'],
            ['name' => 'زياد كمال الأحمدي', 'status' => 'active']
        );

        // 4. Patients under Clinic 2 (Dr. Farida)
        $this->patientB1 = Patient::where('clinic_id', $this->clinic2->id)
            ->where('phone', '01099990001')
            ->firstOrFail();

        $this->patientB2 = Patient::where('clinic_id', $this->clinic2->id)
            ->where('phone', '01099990002')
            ->firstOrFail();

        // Attach permissions to doctors if missing
        $permissions = Permission::whereIn('key', [
            'view_payments', 'manage_billing', 'manage_appointments', 'confirm_appointments',
            'view_patients', 'manage_patients', 'manage_prescriptions', 'prescribe_medications',
            'manage_clinic_settings',
        ])->get();

        if ($this->doctor1->role) {
            $this->doctor1->role->permissions()->syncWithoutDetaching($permissions->pluck('id')->toArray());
        }
        if ($this->doctor2->role) {
            $this->doctor2->role->permissions()->syncWithoutDetaching($permissions->pluck('id')->toArray());
        }
    }

    /**
     * S6.1 & S6.2: Dynamic Dashboard KPIs and Tenant Aggregations.
     */
    public function test_s6_1_dashboard_kpis_and_dynamic_database_aggregations(): void
    {
        // 1. Create appointments for Dr. Yassin today
        Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'branch_id' => $this->branch1->id,
            'service_id' => $this->service1->id,
            'patient_id' => $this->patientA1->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'waiting',
        ]);

        Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'branch_id' => $this->branch1->id,
            'service_id' => $this->service1->id,
            'patient_id' => $this->patientA2->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '10:30:00',
            'end_time' => '11:00:00',
            'status' => 'pending',
            'queue_number' => 2,
            'queue_status' => 'waiting',
        ]);

        // 2. Dr. Yassin visits dashboard
        $resYassin = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.doctor-admin.dashboard'));

        $resYassin->assertOk();
        $resYassin->assertSee($this->doctor1->name);
        $resYassin->assertSee('مرضى العيادة');
        $resYassin->assertSee('بانتظار الاعتماد');

        // 3. Dr. Farida visits dashboard -> Isolated from Dr. Yassin's clinic
        auth('staff')->forgetUser();
        $resFarida = $this->actingAs($this->doctor2, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic2->id])
            ->get(route('mobile.doctor-admin.dashboard'));

        $resFarida->assertOk();
        $resFarida->assertSee($this->doctor2->name);
        $resFarida->assertDontSee($this->doctor1->name);
    }

    /**
     * S6.2 & S6.9: Strict Patient Directory Isolation and EMR Anti-IDOR.
     */
    public function test_s6_2_strict_patient_isolation_and_emr_cross_tenant_prevention(): void
    {
        foreach ([$this->patientA1, $this->patientA2] as $index => $patient) {
            Appointment::create([
                'clinic_id' => $this->clinic1->id,
                'clinic_staff_id' => $this->doctor1->id,
                'branch_id' => $this->branch1->id,
                'service_id' => $this->service1->id,
                'patient_id' => $patient->id,
                'appointment_date' => Carbon::tomorrow()->toDateString(),
                'start_time' => $index === 0 ? '13:00:00' : '13:30:00',
                'end_time' => $index === 0 ? '13:30:00' : '14:00:00',
                'status' => 'confirmed',
                'queue_status' => 'waiting',
            ]);
        }

        // 1. Dr. Yassin views patient directory
        $dirRes = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.doctor-admin.patients'));

        $dirRes->assertOk();
        $dirRes->assertSee($this->patientA1->name);
        $dirRes->assertSee($this->patientA2->name);

        // 2. Dr. Yassin opens EMR of his own patient (Patient A1)
        $emrOwn = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.doctor-admin.patients.emr', ['id' => $this->patientA1->id]));

        $emrOwn->assertOk();
        $emrOwn->assertSee($this->patientA1->name);

        // 3. IDOR Attack: Dr. Yassin attempts to open EMR of Dr. Farida's patient (Patient B1)
        $emrCross = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.doctor-admin.patients.emr', ['id' => $this->patientB1->id]));

        // Must reject immediately with 404 Not Found
        $emrCross->assertStatus(404);

        // 4. Quick EMR modal endpoint also rejects cross-clinic patient
        $quickCross = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->getJson(route('mobile.doctor-admin.patients.emr.quick', ['id' => $this->patientB1->id]));

        $quickCross->assertStatus(404)
            ->assertJson(['success' => false]);

        // 5. Patient Details AJAX endpoint rejects cross-clinic patient
        $detailsCross = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->getJson(route('mobile.doctor-admin.patients.show', ['id' => $this->patientB1->id]));

        $detailsCross->assertStatus(404)
            ->assertJson(['success' => false]);
    }

    /**
     * S6.3 & S6.4: Smart Queue Lifecycle (call_next, in_consultation, completed).
     */
    public function test_s6_3_smart_queue_lifecycle_transitions_and_atomic_call_next(): void
    {
        $today = Carbon::today()->toDateString();
        Appointment::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic1->id)
            ->where('clinic_staff_id', $this->doctor1->id)
            ->whereDate('appointment_date', $today)
            ->delete();

        // 1. Setup 2 checked-in appointments for Dr. Yassin
        $appt1 = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'branch_id' => $this->branch1->id,
            'service_id' => $this->service1->id,
            'patient_id' => $this->patientA1->id,
            'appointment_date' => $today,
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'checked_in',
        ]);

        $appt2 = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'branch_id' => $this->branch1->id,
            'service_id' => $this->service1->id,
            'patient_id' => $this->patientA2->id,
            'appointment_date' => $today,
            'start_time' => '11:30:00',
            'end_time' => '12:00:00',
            'status' => 'confirmed',
            'queue_number' => 2,
            'queue_status' => 'checked_in',
        ]);

        // 2. Call next patient: Patient 1 enters consultation
        $call1 = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.doctor-admin.queue.next'));

        $call1->assertOk();
        $this->assertEquals('in_consultation', $appt1->fresh()->queue_status);
        $this->assertNotNull($appt1->fresh()->called_in_at);

        // 3. Call next patient again: Patient 1 completed, Patient 2 enters consultation
        $call2 = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.doctor-admin.queue.next'));

        $call2->assertOk();
        $this->assertEquals('completed', $appt1->fresh()->queue_status);
        $this->assertEquals('completed', $appt1->fresh()->status);
        $this->assertEquals('in_consultation', $appt2->fresh()->queue_status);

        // 4. Finish consultation manually on Patient 2
        $finish2 = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.doctor-admin.queue.finish', ['id' => $appt2->id]));

        $finish2->assertOk();
        $this->assertEquals('completed', $appt2->fresh()->queue_status);
        $this->assertEquals('completed', $appt2->fresh()->status);

        // 5. Call next when queue is finished
        $callEmpty = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.doctor-admin.queue.next'));

        $callEmpty->assertOk();
        $this->assertTrue($callEmpty->json('success'));
    }

    /**
     * S6.4: State-Machine Protection: Completed Appointment Cannot Be Re-called or Put on Hold.
     */
    public function test_s6_4_state_machine_protection_completed_appointment_immutable(): void
    {
        $today = Carbon::today()->toDateString();

        $completedAppt = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'branch_id' => $this->branch1->id,
            'service_id' => $this->service1->id,
            'patient_id' => $this->patientA1->id,
            'appointment_date' => $today,
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'completed',
            'queue_number' => 10,
            'queue_status' => 'completed',
            'served_at' => Carbon::now(),
        ]);

        $queueService = app(QueueService::class);

        // 1. Attempting to check in a completed appointment -> 422
        $resCheckIn = $queueService->checkInPatient($this->doctor1, $completedAppt->id);
        $this->assertFalse($resCheckIn['success']);
        $this->assertEquals(422, $resCheckIn['status_code']);

        // 2. Attempting to hold a completed appointment -> 422
        $resHold = $queueService->holdPatient($this->doctor1, $completedAppt->id);
        $this->assertFalse($resHold['success']);
        $this->assertEquals(422, $resHold['status_code']);

        // 3. Attempting to recall a completed appointment -> 422
        $resRecall = $queueService->recallPatient($this->doctor1, $completedAppt->id);
        $this->assertFalse($resRecall['success']);
        $this->assertEquals(422, $resRecall['status_code']);

        // 4. Attempting to call specific patient on completed appointment -> 422
        $resCallSpecific = $queueService->callSpecificPatient($this->doctor1, $completedAppt->id);
        $this->assertFalse($resCallSpecific['success']);
        $this->assertEquals(422, $resCallSpecific['status_code']);

        // 5. Cross-clinic queue call: Doctor Farida cannot call Doctor Yassin's appointment
        auth('staff')->forgetUser();
        $crossCall = $this->actingAs($this->doctor2, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic2->id])
            ->postJson(route('mobile.doctor-admin.queue.call', ['id' => $completedAppt->id]));

        $crossCall->assertStatus(404);
    }

    /**
     * S6.5: Digital Prescription Issuance & Lab Report Clinical Reviews.
     */
    public function test_s6_5_issuing_prescriptions_bound_to_patient_appointment_and_clinic(): void
    {
        Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'branch_id' => $this->branch1->id,
            'service_id' => $this->service1->id,
            'patient_id' => $this->patientA1->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '13:00:00',
            'end_time' => '13:30:00',
            'status' => 'confirmed',
            'queue_status' => 'waiting',
        ]);

        // 1. Doctor Yassin issues digital prescription for Patient A1
        $resPrescription = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.doctor-admin.prescriptions.store'), [
                'patient_id' => $this->patientA1->id,
                'title' => 'روشتة علاج التهاب الحلق',
                'prescription_date' => now()->toDateString(),
                'is_refillable' => true,
                'refills_allowed' => 2,
                'medications' => [
                    [
                        'name' => 'أوجمنتين 312 شراب',
                        'dose' => '5 مل',
                        'frequency' => 'كل 12 ساعة',
                        'duration' => '7 أيام',
                        'instructions' => 'بعد الأكل مع شرب كميات كافية من الماء',
                    ],
                    [
                        'name' => 'باراسيتامول شراب خافض حرارة',
                        'dose' => '5 مل',
                        'frequency' => 'عند اللزوم',
                        'duration' => '3 أيام',
                        'instructions' => 'عند ارتفاع الحرارة أعلى من 38.5',
                    ],
                ],
            ]);

        $this->assertContains($resPrescription->status(), [200, 201]);
        $resPrescription->assertJson(['success' => true]);

        // Verify DB binding
        $this->assertDatabaseHas('prescriptions', [
            'clinic_id' => $this->clinic1->id,
            'doctor_id' => $this->doctor1->id,
            'patient_id' => $this->patientA1->id,
            'title' => 'روشتة علاج التهاب الحلق',
            'is_refillable' => 1,
            'refills_allowed' => 2,
        ]);

        // 2. Doctor Yassin issues consultation prescription with uploaded file
        Storage::fake('public');
        $videoCall = VideoCall::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA1->id,
            'room_id' => 'ROOM-SEC6-TEST-99',
            'channel_name' => 'CHANNEL-SEC6-TEST-99',
            'status' => 'ended',
        ]);

        $file = UploadedFile::fake()->create('signed_prescription.pdf', 300, 'application/pdf');

        $uploadPrescription = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->post(route('mobile.doctor-admin.video-calls.prescription', ['id' => $videoCall->id]), [
                'title' => 'روشتة معتمدة بعد الاستشارة',
                'recommendations' => 'الراحة التامة والالتزام بالجرعات.',
                'file' => $file,
            ]);

        $uploadPrescription->assertRedirect();
        $this->assertDatabaseHas('prescriptions', [
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA1->id,
            'title' => 'روشتة معتمدة بعد الاستشارة',
        ]);

        // 3. Cross-clinic prescription rejection: Doctor Farida cannot prescribe for Patient A1
        auth('staff')->forgetUser();
        $crossPrescribe = $this->actingAs($this->doctor2, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic2->id])
            ->postJson(route('mobile.doctor-admin.prescriptions.store'), [
                'patient_id' => $this->patientA1->id,
                'title' => 'محاولة اختراق عيادة',
            ]);

        $crossPrescribe->assertStatus(404);
    }

    /**
     * S6.5 & S6.9: Lab Report Clinical Review and Cross-Clinic Protection.
     */
    public function test_s6_6_lab_reports_review_and_cross_clinic_protection(): void
    {
        Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'branch_id' => $this->branch1->id,
            'service_id' => $this->service1->id,
            'patient_id' => $this->patientA1->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '13:00:00',
            'end_time' => '13:30:00',
            'status' => 'confirmed',
            'queue_status' => 'waiting',
        ]);

        // 1. Patient A1 has a lab report in Clinic 1
        $labReport = LabReport::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA1->id,
            'title' => 'صورة دم كاملة (CBC)',
            'test_name' => 'صورة دم كاملة (CBC)',
            'lab_name' => 'معامل البرج',
            'report_date' => now()->subDay()->toDateString(),
            'status' => 'بانتظار المراجعة',
            'file_path' => 'lab_reports/test_cbc.pdf',
        ]);
        $this->assertTrue(app(\Modules\Patient\Services\DoctorPatientAccessService::class)
            ->canAccessPatient($this->doctor1, $this->clinic1->id, $this->patientA1->id));

        // 2. Doctor Yassin reviews the lab report
        $reviewRes = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.doctor-admin.lab-reports.review', ['id' => $labReport->id]), [
                'doctor_notes' => 'النسب طبيعية تماماً ولا توجد علامات أنيميا.',
                'status' => 'تمت المراجعة والتقييم',
            ]);

        $reviewRes->assertOk();
        $this->assertEquals('تمت المراجعة والتقييم', $labReport->fresh()->status);
        $this->assertEquals($this->doctor1->id, $labReport->fresh()->doctor_id);
        $this->assertStringContainsString('النسب طبيعية تماماً', $labReport->fresh()->notes);

        // 3. Cross-clinic lab review: Doctor Farida cannot review Doctor Yassin's lab report
        auth('staff')->forgetUser();
        $crossReview = $this->actingAs($this->doctor2, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic2->id])
            ->postJson(route('mobile.doctor-admin.lab-reports.review', ['id' => $labReport->id]), [
                'doctor_notes' => 'محاولة مراجعة غير مصرح بها',
            ]);

        $crossReview->assertStatus(404);
    }

    /**
     * S6.7 & S6.8: Financial Reports Strictly Aggregated from Real DB Payments (Zero Fabrication).
     */
    public function test_s6_7_financial_reports_and_revenue_exact_database_calculations(): void
    {
        $today = Carbon::today()->toDateString();

        // 1. Setup Appointment and Payments for Clinic 1
        $appt1 = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'branch_id' => $this->branch1->id,
            'service_id' => $this->service1->id,
            'patient_id' => $this->patientA1->id,
            'appointment_date' => $today,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status' => 'confirmed',
        ]);

        Payment::forceCreate([
            'clinic_id' => $this->clinic1->id,
            'appointment_id' => $appt1->id,
            'patient_id' => $this->patientA1->id,
            'amount' => 500.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'status' => 'paid',
            'transaction_id' => 'TXN-SEC6-500',
            'paid_at' => Carbon::now(),
            'created_at' => Carbon::now(),
        ]);

        $appt2 = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'branch_id' => $this->branch1->id,
            'service_id' => $this->service1->id,
            'patient_id' => $this->patientA2->id,
            'appointment_date' => $today,
            'start_time' => '09:30:00',
            'end_time' => '10:00:00',
            'status' => 'confirmed',
        ]);

        Payment::forceCreate([
            'clinic_id' => $this->clinic1->id,
            'appointment_id' => $appt2->id,
            'patient_id' => $this->patientA2->id,
            'amount' => 300.00,
            'currency' => 'EGP',
            'payment_method' => 'cash',
            'status' => 'paid',
            'transaction_id' => 'TXN-SEC6-300',
            'paid_at' => Carbon::now(),
            'created_at' => Carbon::now(),
        ]);

        Payment::forceCreate([
            'clinic_id' => $this->clinic1->id,
            'appointment_id' => $appt2->id,
            'patient_id' => $this->patientA2->id,
            'amount' => 100.00,
            'currency' => 'EGP',
            'payment_method' => 'cash',
            'status' => 'pending',
            'transaction_id' => 'TXN-SEC6-PENDING',
            'created_at' => Carbon::now(),
        ]);

        // Net expected for Clinic 1 today: 500 + 300 = 800.00 EGP, raw_pending = 100.00

        // 2. Setup Appointment and Payment for Clinic 2
        $apptFarida = Appointment::create([
            'clinic_id' => $this->clinic2->id,
            'clinic_staff_id' => $this->doctor2->id,
            'branch_id' => $this->branch2->id,
            'service_id' => $this->service2->id,
            'patient_id' => $this->patientB1->id,
            'appointment_date' => $today,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        Payment::forceCreate([
            'clinic_id' => $this->clinic2->id,
            'appointment_id' => $apptFarida->id,
            'patient_id' => $this->patientB1->id,
            'amount' => 450.00,
            'currency' => 'EGP',
            'payment_method' => 'cash',
            'status' => 'paid',
            'transaction_id' => 'TXN-FARIDA-450',
            'paid_at' => Carbon::now(),
            'created_at' => Carbon::now(),
        ]);

        // 3. Dr. Yassin requests Revenue Report
        $resYassin = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.doctor-admin.revenue-report', ['period' => 'today']));

        $resYassin->assertOk();
        $dataYassin = $resYassin->viewData('data');

        // Zero Data Fabrication: Mathematically verifiable values
        $this->assertEquals(800.0, (float) $dataYassin['totals']['raw_revenue']);
        $this->assertEquals(100.0, (float) $dataYassin['totals']['raw_pending']);
        $this->assertEquals(2, (int) $dataYassin['totals']['appointments']);

        // 4. Dr. Farida requests Revenue Report -> Strictly sees 450.00
        auth('staff')->forgetUser();
        $resFarida = $this->actingAs($this->doctor2, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic2->id])
            ->get(route('mobile.doctor-admin.revenue-report', ['period' => 'today']));

        $resFarida->assertOk();
        $dataFarida = $resFarida->viewData('data');

        $this->assertEquals(450.0, (float) $dataFarida['totals']['raw_revenue']);
        $this->assertEquals(1, (int) $dataFarida['totals']['appointments']);
    }

    /**
     * S6.9: Deep Links, Anti-IDOR, and Patient Access Rejection.
     */
    public function test_s6_8_cross_tenant_doctor_and_unauthorized_patient_deep_link_blocking(): void
    {
        // 1. Pending appointment in Clinic 2
        $apptClinic2 = Appointment::create([
            'clinic_id' => $this->clinic2->id,
            'clinic_staff_id' => $this->doctor2->id,
            'branch_id' => $this->branch2->id,
            'service_id' => $this->service2->id,
            'patient_id' => $this->patientB1->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'pending',
            'queue_number' => 5,
        ]);

        // Dr. Yassin attempts to approve Clinic 2's appointment
        $crossApprove = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.doctor-admin.appointments.approve', ['id' => $apptClinic2->id]));

        $crossApprove->assertStatus(404);
        $this->assertEquals('pending', $apptClinic2->fresh()->status);

        // Dr. Yassin attempts to reject Clinic 2's appointment
        $crossReject = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.doctor-admin.appointments.reject', ['id' => $apptClinic2->id]), [
                'reason' => 'غير مصرح',
            ]);

        $crossReject->assertStatus(404);
        $this->assertEquals('pending', $apptClinic2->fresh()->status);

        // 2. Cross-Clinic Refund Rejection: Dr. Yassin cannot refund Clinic 2's payment
        $paymentClinic2 = Payment::create([
            'clinic_id' => $this->clinic2->id,
            'patient_id' => $this->patientB1->id,
            'amount' => 350.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'status' => 'paid',
            'paid_at' => Carbon::now(),
        ]);

        $crossRefund = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.doctor-admin.payments.refund', ['id' => $paymentClinic2->id]), [
                'amount' => 350.00,
                'refund_reason' => 'محاولة اختراق',
            ]);

        $crossRefund->assertStatus(404);
        $this->assertEquals('paid', $paymentClinic2->fresh()->status);

        // 3. Patient Access Rejection: Authenticated Patient is strictly blocked from Doctor Admin Hub
        auth('staff')->forgetUser();
        $patientWeb = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.doctor-admin.dashboard'));

        // Web view request: redirected to patient home
        $patientWeb->assertRedirect(route('mobile.home'));

        // JSON API request: rejected with 403 Forbidden
        $patientApi = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.doctor-admin.queue.next'));

        $patientApi->assertStatus(403)
            ->assertJson(['success' => false]);
    }
}
