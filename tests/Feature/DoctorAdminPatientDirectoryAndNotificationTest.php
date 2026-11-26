<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Role;
use App\Notifications\Staff\NewPatientJoinedNotification;
use App\Services\Auth\UnifiedAuthService;
use App\Services\Staff\ClinicStaffNotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DoctorAdminPatientDirectoryAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected ClinicStaff $doctor;

    protected ClinicStaff $secretary;

    protected Role $secretaryRole;

    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::factory()->create([
            'status' => 'active',
            'app_type' => 'workspace',
            'name' => 'عيادة الشفاء التخصصية',
            'workspace_qr_token' => 'QR-TOKEN-9988',
            'workspace_short_code' => 'CLINIC-9988',
        ]);

        $this->doctor = ClinicStaff::factory()->create([
            'clinic_id' => $this->clinic->id,
            'name' => 'د. أحمد محمود',
            'staff_type' => 'doctor',
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);

        $this->branch = Branch::factory()->create([
            'clinic_id' => $this->clinic->id,
            'status' => 'active',
        ]);
        $this->doctor->branches()->sync([$this->branch->id]);

        $viewPermission = Permission::firstOrCreate(
            ['key' => 'view_patients'],
            ['name' => 'عرض بيانات المرضى', 'is_active' => true]
        );
        $managePermission = Permission::firstOrCreate(
            ['key' => 'manage_patients'],
            ['name' => 'إدارة بيانات المرضى', 'is_active' => true]
        );

        $this->secretaryRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سكرتارية واستقبال',
            'is_active' => true,
        ]);
        $this->secretaryRole->permissions()->sync([$viewPermission->id, $managePermission->id]);

        $this->secretary = ClinicStaff::factory()->create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $this->secretaryRole->id,
            'name' => 'سارة السكرتيرة',
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

        session([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ]);
    }

    /**
     * Test #1: New patient registration dispatches notification to doctor and secretary.
     */
    public function test_new_patient_registration_dispatches_notification_to_doctor_and_secretary(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'محمود مصطفى',
            'phone' => '01012345678',
            'phone_verified_at' => now(),
        ]);

        Notification::fake();

        $service = app(ClinicStaffNotificationService::class);
        $service->notifyNewPatientJoined($patient, 'registration');

        Notification::assertSentTo(
            [$this->doctor, $this->secretary],
            NewPatientJoinedNotification::class,
            function (NewPatientJoinedNotification $notification) use ($patient) {
                return $notification->patient->id === $patient->id
                    && $notification->source === 'registration';
            }
        );
    }

    /**
     * Test #2: Patient scanning QR code / joining workspace clinic dispatches notification to doctor and secretary.
     */
    public function test_patient_qr_scan_join_dispatches_notification_to_doctor_and_secretary(): void
    {
        $globalProfile = PatientGlobalProfile::create([
            'name' => 'كريم عبد العزيز',
            'phone' => '01198765432',
            'password' => bcrypt('secret123'),
        ]);

        Notification::fake();

        $authService = app(UnifiedAuthService::class);
        $res = $authService->joinWorkspaceClinic($globalProfile, $this->clinic->workspace_qr_token, null);

        $this->assertTrue($res['success']);

        $patient = Patient::where('clinic_id', $this->clinic->id)
            ->where('global_profile_id', $globalProfile->id)
            ->first();

        $this->assertNotNull($patient);

        Notification::assertSentTo(
            [$this->doctor, $this->secretary],
            NewPatientJoinedNotification::class,
            function (NewPatientJoinedNotification $notification) use ($patient) {
                return $notification->patient->id === $patient->id
                    && $notification->source === 'qr_scan';
            }
        );
    }

    /**
     * Test #3: Doctor can view notifications in Section 6 and mark them as read.
     */
    public function test_doctor_can_view_and_manage_notifications_in_section_6(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'ياسر إبراهيم',
            'phone' => '01233445566',
        ]);

        // Send real database notification
        $service = app(ClinicStaffNotificationService::class);
        $service->notifyNewPatientJoined($patient, 'registration');

        $this->assertEquals(1, $this->doctor->unreadNotifications()->count());

        $notification = $this->doctor->unreadNotifications()->first();

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get('/mobile/doctor-admin/notifications');

        $response->assertOk();
        $response->assertSee('انضمام مريض جديد للعيادة');
        $response->assertSee('ياسر إبراهيم');

        // Mark as read via doctor-admin endpoint
        $readResponse = $this->actingAs($this->doctor, 'staff')
            ->postJson("/mobile/doctor-admin/notifications/{$notification->id}/read");

        $readResponse->assertOk()
            ->assertJson(['success' => true]);

        $this->assertEquals(0, $this->doctor->unreadNotifications()->count());
    }

    /**
     * Test #4: Doctor can access Patient Directory screen without waiting for appointments.
     */
    public function test_doctor_can_access_only_patients_assigned_to_their_care(): void
    {
        // Patient 1: registered via QR, has zero appointments
        $patient1 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'هبة حسن',
            'phone' => '01011122233',
            'created_at' => Carbon::now()->subDays(1),
        ]);

        // Patient 2: has appointments
        $patient2 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طارق حامد',
            'phone' => '01044455566',
            'created_at' => Carbon::now()->subDays(10),
        ]);

        Appointment::factory()->create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient2->id,
            'clinic_staff_id' => $this->doctor->id,
            'status' => 'completed',
            'appointment_date' => Carbon::now()->subDays(3)->toDateString(),
        ]);

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get('/mobile/doctor-admin/patients');

        $response->assertOk();
        $response->assertSee('سجل مرضى العيادة');
        // The unassigned same-clinic patient is private to their own care team.
        $response->assertDontSee('هبة حسن');
        $response->assertDontSee('01011122233');
        $response->assertSee('طارق حامد');
        $response->assertSee('1 موعد');
    }

    /**
     * Test #5: Secretary with view_patients permission can access Patient Directory.
     */
    public function test_authorized_staff_can_access_patient_directory(): void
    {
        $response = $this->actingAs($this->secretary, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_staff_id' => $this->secretary->id,
            ])
            ->get('/mobile/doctor-admin/patients');

        $response->assertOk();
        $response->assertSee('سجل مرضى العيادة');
    }

    /**
     * Test #6: Patient is redirected away from Doctor Patient Directory to patient home.
     */
    public function test_patient_is_redirected_away_from_doctor_patient_directory(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض عادي',
            'phone' => '01099991111',
        ]);

        $response = $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/doctor-admin/patients');

        $response->assertRedirect(route('mobile.home'));
    }

    /**
     * Test #7: Patient Directory search filters by patient name or phone.
     */
    public function test_patient_directory_search_filters_results(): void
    {
        $searchPatient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'محمد صلاح الدين',
            'phone' => '01099998888',
        ]);

        $phonePatient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'خالد يوسف',
            'phone' => '01277776666',
        ]);
        foreach ([$searchPatient, $phonePatient] as $patient) {
            Prescription::create([
                'clinic_id' => $this->clinic->id,
                'patient_id' => $patient->id,
                'doctor_id' => $this->doctor->id,
                'title' => 'متابعة علاجية',
                'prescription_date' => now()->toDateString(),
                'file_path' => 'prescriptions/follow-up.pdf',
            ]);
        }

        // Search for 'محمد'
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/doctor-admin/patients?search=محمد');

        $response->assertOk();
        $response->assertSee('محمد صلاح الدين');
        $response->assertDontSee('خالد يوسف');

        // Search by phone '0127777'
        $responsePhone = $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/doctor-admin/patients?search=0127777');

        $responsePhone->assertOk();
        $responsePhone->assertSee('خالد يوسف');
        $responsePhone->assertDontSee('محمد صلاح الدين');
    }

    /**
     * Test #8: Filter by no_appointments isolates patients who have not booked appointments.
     */
    public function test_patient_directory_filter_by_no_appointments(): void
    {
        $noApptPatient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'منى زكي',
            'phone' => '01055554444',
        ]);

        $withApptPatient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد حلمي',
            'phone' => '01033332222',
        ]);
        Prescription::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $noApptPatient->id,
            'doctor_id' => $this->doctor->id,
            'title' => 'متابعة علاجية',
            'prescription_date' => now()->toDateString(),
            'file_path' => 'prescriptions/follow-up.pdf',
        ]);

        Appointment::factory()->create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $withApptPatient->id,
            'clinic_staff_id' => $this->doctor->id,
            'status' => 'confirmed',
        ]);

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/doctor-admin/patients?filter=no_appointments');

        $response->assertOk();
        $response->assertSee('منى زكي');
        $response->assertDontSee('أحمد حلمي');
    }

    /**
     * Test #9: AJAX patient details endpoint returns patient record and appointment history.
     */
    public function test_ajax_patient_details_endpoint_returns_json(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'نور الهدى',
            'phone' => '01122334455',
            'notes' => 'مريضة سكري من النوع الثاني',
        ]);

        Appointment::factory()->create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->getJson("/mobile/doctor-admin/patients/{$patient->id}");

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'patient' => [
                        'id' => $patient->id,
                        'name' => 'نور الهدى',
                        'phone' => '01122334455',
                        'notes' => 'مريضة سكري من النوع الثاني',
                    ],
                    'statistics' => [
                        'total_appointments' => 1,
                        'completed_visits_count' => 1,
                    ],
                ],
            ]);
    }
}
