<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class DoctorAdminHubAndSmartQueueDeepReviewTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;

    protected Clinic $clinicB;

    protected Branch $branchA;

    protected Branch $branchB;

    protected Service $serviceA;

    protected Service $serviceB;

    protected ClinicStaff $doctorA;

    protected ClinicStaff $receptionistA;

    protected ClinicStaff $doctorB;

    protected Patient $patient1;

    protected Patient $patient2;

    protected string $doctorAToken;

    protected string $receptionistAToken;

    protected string $doctorBToken;

    protected string $patient1Token;

    protected string $patient2Token;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        // Clinic A
        $this->clinicA = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النور',
            'doctor_name' => 'د. أحمد علي',
            'doctor_phone' => '01011112222',
            'primary_color' => '#0d9488',
            'slug' => 'al-nour',
            'status' => 'active',
        ]);

        $this->branchA = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'فرع الدقي',
            'phone' => '022334455',
            'address' => 'شارع التحرير، الدقي',
            'status' => 'active',
        ]);

        $this->serviceA = Service::create([
            'clinic_id' => $this->clinicA->id,
            'title' => 'كشف استشاري',
            'price' => 300.00,
            'is_active' => true,
        ]);

        // Clinic B (for multi-tenant isolation tests)
        $this->clinicB = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الأمل',
            'doctor_name' => 'د. سامي كمال',
            'doctor_phone' => '01033334444',
            'primary_color' => '#2563eb',
            'slug' => 'al-amal',
            'status' => 'active',
        ]);

        $this->branchB = Branch::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'فرع المعادي',
            'phone' => '023344556',
            'address' => 'شارع النصر، المعادي',
            'status' => 'active',
        ]);

        $this->serviceB = Service::create([
            'clinic_id' => $this->clinicB->id,
            'title' => 'كشف عام',
            'price' => 200.00,
            'is_active' => true,
        ]);

        // Permissions & Roles
        $manageApptPerm = Permission::firstOrCreate(['key' => 'manage_appointments'], ['name' => 'إدارة المواعيد', 'is_active' => true]);
        $checkInPerm = Permission::firstOrCreate(['key' => 'check_in_patient'], ['name' => 'تسجيل الحضور', 'is_active' => true]);
        $manageStaffPerm = Permission::firstOrCreate(['key' => 'manage_staff'], ['name' => 'إدارة الطاقم', 'is_active' => true]);
        $viewPaymentsPerm = Permission::firstOrCreate(['key' => 'view_payments'], ['name' => 'عرض المدفوعات', 'is_active' => true]);

        $doctorRoleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);
        $doctorRoleA->permissions()->sync([$manageApptPerm->id, $manageStaffPerm->id, $viewPaymentsPerm->id]);

        $receptionRoleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'موظف استقبال',
            'is_default' => false,
        ]);
        $receptionRoleA->permissions()->sync([$manageApptPerm->id, $checkInPerm->id]);

        $this->doctorA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $doctorRoleA->id,
            'staff_type' => 'doctor',
            'name' => 'د. أحمد علي',
            'phone' => '01011112222',
            'password' => bcrypt('Secret123!'),
            'is_active' => true,
        ]);
        $this->doctorA->branches()->sync([$this->branchA->id]);

        $this->receptionistA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $receptionRoleA->id,
            'staff_type' => 'secretary',
            'name' => 'سارة موظفة الاستقبال',
            'phone' => '01055556666',
            'password' => bcrypt('Secret123!'),
            'is_active' => true,
        ]);
        $this->receptionistA->branches()->sync([$this->branchA->id]);

        $doctorRoleB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);
        $doctorRoleB->permissions()->sync([$manageApptPerm->id]);

        $this->doctorB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'role_id' => $doctorRoleB->id,
            'staff_type' => 'doctor',
            'name' => 'د. سامي كمال',
            'phone' => '01033334444',
            'password' => bcrypt('Secret123!'),
            'is_active' => true,
        ]);
        $this->doctorB->branches()->sync([$this->branchB->id]);

        // Patients
        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'المريض كريم محمود',
            'phone' => '01122334455',
            'password' => bcrypt('Secret123!'),
            'phone_verified_at' => now(),
        ]);

        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'المريضة نادية أحمد',
            'phone' => '01299887766',
            'password' => bcrypt('Secret123!'),
            'phone_verified_at' => now(),
        ]);

        // Tokens
        $this->doctorAToken = $this->doctorA->createToken('test', ['*'])->plainTextToken;
        $this->receptionistAToken = $this->receptionistA->createToken('test', ['*'])->plainTextToken;
        $this->doctorBToken = $this->doctorB->createToken('test', ['*'])->plainTextToken;
        $this->patient1Token = $this->patient1->createToken('test', ['clinic:'.$this->clinicA->id])->plainTextToken;
        $this->patient2Token = $this->patient2->createToken('test', ['clinic:'.$this->clinicA->id])->plainTextToken;
    }

    /**
     * Helper to authenticate as staff in session for mobile web routes.
     */
    protected function authenticateAsStaff(ClinicStaff $staff): void
    {
        Auth::forgetGuards();
        Auth::guard('staff')->setUser($staff);
        session([
            'active_clinic_id' => $staff->clinic_id,
            'active_doctor_id' => $staff->staff_type === 'doctor' ? $staff->id : null,
            'active_staff_id' => $staff->id,
        ]);
    }

    /**
     * Helper to authenticate as patient in session for mobile web routes.
     */
    protected function authenticateAsPatient(Patient $patient): void
    {
        Auth::forgetGuards();
        Auth::guard('patient')->setUser($patient);
        session([
            'patient_id' => $patient->id,
        ]);
    }

    // =========================================================================
    // 1. Walk-in Queue Registration & Atomic Numbering
    // =========================================================================

    public function test_staff_can_register_walk_in_patient_atomically_via_api(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->receptionistAToken,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->postJson('/api/v1/staff/queue/walk-in', [
            'patient_name' => 'طارق عبد الله',
            'patient_phone' => '01077778888',
            'branch_id' => $this->branchA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'notes' => 'حالة طارئة حضور فوري',
        ]);

        $this->assertSame(201, $response->status(), json_encode($response->json(), JSON_UNESCAPED_UNICODE));
        $response->assertJson([
            'success' => true,
            'data' => [
                'queue_number' => 1,
                'queue_status' => 'checked_in',
                'patient_name' => 'طارق عبد الله',
            ],
        ]);

        // Register a second walk-in: queue number must be 2
        $response2 = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->receptionistAToken,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->postJson('/api/v1/staff/queue/walk-in', [
            'patient_name' => 'عمر مصطفى',
            'patient_phone' => '01088889999',
            'branch_id' => $this->branchA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
        ]);

        $response2->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'queue_number' => 2,
                    'queue_status' => 'checked_in',
                    'patient_name' => 'عمر مصطفى',
                ],
            ]);
    }

    public function test_walk_in_registration_requires_patient_name_and_phone(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->receptionistAToken,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->postJson('/api/v1/staff/queue/walk-in', [
            'patient_name' => '',
            'patient_phone' => '',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['patient_name', 'patient_phone']);
    }

    public function test_doctor_admin_hub_queue_walk_in_endpoint(): void
    {
        $this->authenticateAsStaff($this->doctorA);

        $response = $this->postJson('/mobile/doctor-admin/queue/walk-in', [
            'patient_name' => 'حسام حسن',
            'patient_phone' => '01099990000',
            'branch_id' => $this->branchA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'queue_number' => 1,
                    'queue_status' => 'checked_in',
                    'patient_name' => 'حسام حسن',
                ],
            ]);
    }

    // =========================================================================
    // 2. State Machine & Negative Transitions
    // =========================================================================

    public function test_cannot_check_in_cancelled_or_rejected_appointment(): void
    {
        $cancelledApt = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:15:00',
            'status' => 'cancelled',
            'queue_number' => 1,
            'queue_status' => 'waiting',
            'booking_code' => 'CNC-001',
        ]);

        $rejectedApt = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patient2->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '10:30:00',
            'end_time' => '10:45:00',
            'status' => 'rejected',
            'queue_number' => 2,
            'queue_status' => 'waiting',
            'booking_code' => 'REJ-001',
        ]);

        // Attempt to check in cancelled appointment
        $resCancelled = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->receptionistAToken,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->postJson("/api/v1/staff/queue/{$cancelledApt->id}/check-in");

        $resCancelled->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'لا يمكن تسجيل حضور لموعد ملغي أو مرفوض.',
            ]);

        // Attempt to check in rejected appointment
        $resRejected = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->receptionistAToken,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->postJson("/api/v1/staff/queue/{$rejectedApt->id}/check-in");

        $resRejected->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'لا يمكن تسجيل حضور لموعد ملغي أو مرفوض.',
            ]);
    }

    public function test_cannot_hold_or_recall_cancelled_or_completed_appointment(): void
    {
        $completedApt = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '11:00:00',
            'end_time' => '11:15:00',
            'status' => 'completed',
            'queue_number' => 1,
            'queue_status' => 'completed',
            'booking_code' => 'CMP-001',
        ]);

        // Attempt to hold completed appointment
        $holdRes = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->receptionistAToken,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->postJson("/api/v1/staff/queue/{$completedApt->id}/hold");

        $holdRes->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'المريض مسجل بالفعل ككشف مكتمل ولا يمكن تأجيله.',
            ]);

        // Attempt to recall completed appointment
        $recallRes = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->receptionistAToken,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->postJson("/api/v1/staff/queue/{$completedApt->id}/recall");

        $recallRes->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'المريض مسجل بالفعل ككشف مكتمل ولا يمكن استعادته.',
            ]);
    }

    public function test_cannot_finish_cancelled_appointment(): void
    {
        $cancelledApt = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '11:30:00',
            'end_time' => '11:45:00',
            'status' => 'cancelled',
            'queue_number' => 1,
            'queue_status' => 'waiting',
            'booking_code' => 'CNC-002',
        ]);

        $this->authenticateAsStaff($this->doctorA);
        $res = $this->postJson("/mobile/doctor-admin/queue/{$cancelledApt->id}/finish");

        $res->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'لا يمكن إنهاء كشف لموعد ملغي أو مرفوض.',
            ]);
    }

    // =========================================================================
    // 3. Concurrency & Atomicity on Call Next
    // =========================================================================

    public function test_call_next_patient_progresses_queue_atomically(): void
    {
        $apt1 = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:15:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'checked_in',
            'booking_code' => 'APT-001',
        ]);

        $apt2 = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patient2->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '10:15:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
            'queue_number' => 2,
            'queue_status' => 'checked_in',
            'booking_code' => 'APT-002',
        ]);

        // Call Next 1: Patient 1 is called
        $res1 = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->doctorAToken,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->postJson('/api/v1/staff/queue/next');

        $res1->assertStatus(200)
            ->assertJson([
                'success' => true,
                'current_patient' => [
                    'id' => $apt1->id,
                    'queue_number' => 1,
                ],
                'completed_patient' => null,
            ]);

        $this->assertEquals('in_consultation', $apt1->fresh()->queue_status);
        $this->assertNotNull($apt1->fresh()->called_in_at);

        // Call Next 2: Patient 1 completed, Patient 2 called
        $res2 = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->doctorAToken,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->postJson('/api/v1/staff/queue/next');

        $res2->assertStatus(200)
            ->assertJson([
                'success' => true,
                'current_patient' => [
                    'id' => $apt2->id,
                    'queue_number' => 2,
                ],
                'completed_patient' => [
                    'id' => $apt1->id,
                    'queue_number' => 1,
                ],
            ]);

        $this->assertEquals('completed', $apt1->fresh()->queue_status);
        $this->assertEquals('completed', $apt1->fresh()->status);
        $this->assertNotNull($apt1->fresh()->served_at);
        $this->assertEquals('in_consultation', $apt2->fresh()->queue_status);

        // Call Next 3: All finished
        $res3 = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->doctorAToken,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->postJson('/api/v1/staff/queue/next');

        $res3->assertStatus(200)
            ->assertJson([
                'success' => true,
                'current_patient' => null,
                'completed_patient' => [
                    'id' => $apt2->id,
                    'queue_number' => 2,
                ],
            ]);
    }

    // =========================================================================
    // 4. Remote Queue Tracker & Anti-IDOR Protection
    // =========================================================================

    public function test_patient_can_track_live_queue_and_estimates_correctly(): void
    {
        // Apt 1: Serving
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '09:15:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'in_consultation',
            'booking_code' => 'APT-P1',
        ]);

        // Apt 2: Patient 2 waiting
        $apt2 = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patient2->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '09:15:00',
            'end_time' => '09:30:00',
            'status' => 'confirmed',
            'queue_number' => 2,
            'queue_status' => 'checked_in',
            'booking_code' => 'APT-P2',
        ]);

        $res = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->patient2Token,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->getJson('/api/v1/patient/queue-tracker');

        $res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'appointment_id' => $apt2->id,
                    'current_turn' => 1,
                    'my_turn' => 2,
                    'remaining_patients' => 1,
                ],
            ]);
    }

    public function test_patient_cannot_query_other_patients_appointment_idor_protection(): void
    {
        $apt2 = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patient2->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:15:00',
            'status' => 'confirmed',
            'queue_number' => 5,
            'queue_status' => 'waiting',
            'booking_code' => 'CODE-P2-SECRET',
        ]);

        // Patient 1 tries to probe Patient 2's appointment_id
        $resById = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->patient1Token,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->getJson("/api/v1/patient/queue-tracker?appointment_id={$apt2->id}");

        $resById->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'لا يوجد موعد كشف نشط لهذا المريض.',
            ]);

        // Patient 1 tries to probe Patient 2's booking_code
        $resByCode = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->patient1Token,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->getJson('/api/v1/patient/queue-tracker?booking_code=CODE-P2-SECRET');

        $resByCode->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'لا يوجد موعد كشف نشط لهذا المريض.',
            ]);
    }

    public function test_patient_with_global_profile_resolves_acting_clinic_appointment(): void
    {
        $globalProfile = PatientGlobalProfile::create([
            'phone' => '01122334455',
            'name' => 'كريم العالمي',
            'password' => bcrypt('Secret123!'),
        ]);

        $this->patient1->update(['global_profile_id' => $globalProfile->id]);

        $apt = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '12:00:00',
            'end_time' => '12:15:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'checked_in',
            'booking_code' => 'GLB-APT-01',
        ]);

        $res = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->patient1Token,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->getJson('/api/v1/patient/queue-tracker');

        $res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'appointment_id' => $apt->id,
                    'my_turn' => 1,
                ],
            ]);
    }

    // =========================================================================
    // 5. Strict Patient Gate to Doctor Admin Hub
    // =========================================================================

    public function test_authenticated_patient_is_strictly_blocked_from_doctor_admin_hub(): void
    {
        $this->authenticateAsPatient($this->patient1);

        // Web view request: redirects to mobile.home
        $resWeb = $this->get('/mobile/doctor-admin/dashboard');
        $resWeb->assertRedirect(route('mobile.home'));

        $resQueue = $this->get('/mobile/doctor-admin/queue-manager');
        $resQueue->assertRedirect(route('mobile.home'));

        // JSON API/mobile request: returns 403 Forbidden
        $resJson = $this->withHeaders([
            'Accept' => 'application/json',
        ])->postJson('/mobile/doctor-admin/queue/next');

        $resJson->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'غير مصرح للمرضى بالدخول إلى لوحة إدارة الطبيب.',
            ]);

        // Patient Bearer token calling staff endpoint: 403
        $resApi = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->patient1Token,
            'X-Clinic-ID' => (string) $this->clinicA->id,
        ])->getJson('/api/v1/staff/queue');

        $resApi->assertStatus(403);
    }

    // =========================================================================
    // 6. Cross-Clinic Tenant Isolation & Header Tampering
    // =========================================================================

    public function test_staff_cannot_header_spoof_or_access_another_clinic_resources(): void
    {
        // Doctor A tries to access doctor-admin while spoofing Clinic B in X-Clinic-ID
        $this->authenticateAsStaff($this->doctorA);

        $resSpoofed = $this->withHeaders([
            'X-Clinic-ID' => (string) $this->clinicB->id,
        ])->get('/mobile/doctor-admin/dashboard');

        $resSpoofed->assertStatus(403);
    }

    public function test_staff_cannot_access_or_advance_another_clinic_queue(): void
    {
        // Create appointment in Clinic A
        $aptA = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '14:00:00',
            'end_time' => '14:15:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'waiting',
            'booking_code' => 'CLINIC-A-APT',
        ]);

        // Doctor B tries to check in Clinic A's appointment
        $resCheckIn = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->doctorBToken,
            'X-Clinic-ID' => (string) $this->clinicB->id,
        ])->postJson("/api/v1/staff/queue/{$aptA->id}/check-in");

        // Appointment does not belong to Doctor B's clinic -> 404
        $resCheckIn->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'الموعد المحدد غير موجود.',
            ]);

        // Doctor B loads queue -> Clinic A appointment is completely hidden
        $resQueue = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->doctorBToken,
            'X-Clinic-ID' => (string) $this->clinicB->id,
        ])->getJson('/api/v1/staff/queue');

        $resQueue->assertStatus(200);
        $this->assertCount(0, $resQueue->json('data'));
    }

    // =========================================================================
    // 7. Role & Permission Scoping for Receptionist
    // =========================================================================

    public function test_receptionist_with_manage_appointments_can_access_queue_but_not_staff_or_finance(): void
    {
        $this->authenticateAsStaff($this->receptionistA);

        // Can access queue manager
        $queueRes = $this->get('/mobile/doctor-admin/queue-manager');
        $queueRes->assertStatus(200);

        // Cannot access staff management (lacks manage_staff)
        $staffRes = $this->get('/mobile/doctor-admin/staff');
        $staffRes->assertStatus(403);

        // Cannot access finance (lacks view_payments)
        $financeRes = $this->get('/mobile/doctor-admin/finance');
        $financeRes->assertStatus(403);
    }

    public function test_queue_bell_sends_a_real_notification_to_the_waiting_patient(): void
    {
        $makeAppointment = fn (Patient $patient, int $number, string $queueStatus) => Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '11:00:00',
            'end_time' => '11:15:00',
            'status' => 'confirmed',
            'queue_number' => $number,
            'queue_status' => $queueStatus,
            'booking_code' => 'BELL-'.$number,
        ]);

        $waiting = $makeAppointment($this->patient1, 2, 'checked_in');
        $noApp = $makeAppointment($this->patient2, 3, 'waiting');
        $inRoom = $makeAppointment($this->patient1, 1, 'in_consultation');

        app(\Modules\Notification\Services\PushNotificationService::class)
            ->registerDeviceToken($this->patient1, 'bell-test-device-token', 'android');

        $this->authenticateAsStaff($this->receptionistA);

        $this->postJson("/mobile/doctor-admin/queue/{$waiting->id}/alert")
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('mobile_patient_notifications', [
            'patient_id' => $this->patient1->id,
            'type' => 'queue_turn_progress',
        ]);

        // A second tap right away does not buzz the patient again.
        $this->postJson("/mobile/doctor-admin/queue/{$waiting->id}/alert")->assertStatus(429);

        // No phone to ring, or not in the waiting list any more.
        $this->postJson("/mobile/doctor-admin/queue/{$noApp->id}/alert")->assertStatus(422);
        $this->postJson("/mobile/doctor-admin/queue/{$inRoom->id}/alert")->assertStatus(422);

        // Another clinic's doctor cannot ring this clinic's patient.
        $this->authenticateAsStaff($this->doctorB);
        $this->postJson("/mobile/doctor-admin/queue/{$waiting->id}/alert")->assertStatus(404);
    }
}
