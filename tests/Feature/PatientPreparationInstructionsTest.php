<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicAppointmentSetting;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientPreparationInstructionsTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected ClinicStaff $doctor;
    protected Branch $branch;
    protected Patient $patient;
    protected string $doctorToken;
    protected string $patientToken;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النور التخصصية',
            'doctor_name' => 'د. محمد علي',
            'doctor_phone' => '01099887766',
            'primary_color' => '#0d9488',
            'slug' => 'al-nour-clinic',
            'status' => 'active',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '022334455',
            'address' => 'شارع التحرير، الدقي',
            'status' => 'active',
        ]);

        $manageSchedulePerm = Permission::create([
            'key' => 'manage_branch_schedule',
            'name' => 'إدارة مواعيد عمل الفروع',
            'is_active' => true,
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);
        $doctorRole->permissions()->sync([$manageSchedulePerm->id]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. محمد علي',
            'phone' => '01099887766',
            'password' => bcrypt('Password123'),
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد إبراهيم',
            'phone' => '01123456789',
            'password' => bcrypt('Secret123'),
            'phone_verified_at' => now(),
        ]);

        $this->doctorToken = $this->doctor->createToken('doctor-token', ['guard:clinic_staff', 'clinic:' . $this->clinic->id])->plainTextToken;
        $this->patientToken = $this->patient->createToken('token', ['guard:patient', 'clinic:' . $this->clinic->id])->plainTextToken;
    }

    public function test_unauthenticated_request_is_rejected_with_401()
    {
        // Without Authorization header, both endpoints must return 401
        $response1 = $this->getJson('/api/v1/patient/preparation-instructions');
        $response1->assertStatus(401);

        $response2 = $this->getJson('/api/v1/preparation-instructions');
        $response2->assertStatus(401);
    }

    public function test_patient_can_get_preparation_instructions_with_x_clinic_id_header()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patientToken)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/preparation-instructions');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'clinic' => [
                    'id' => $this->clinic->id,
                    'name' => $this->clinic->name,
                ],
                'data' => [
                    'title' => 'إرشادات التحضير للكشف الطبي',
                ],
            ]);

        $this->assertNotEmpty($response->json('data.items'));
    }

    public function test_patient_can_get_preparation_instructions_via_direct_endpoint_with_header()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patientToken)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/preparation-instructions');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'clinic' => [
                    'id' => $this->clinic->id,
                ],
                'data' => [
                    'title' => 'إرشادات التحضير للكشف الطبي',
                ],
            ]);
    }

    public function test_patient_can_get_preparation_instructions_via_alias_route()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patientToken)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/appointment-settings/preparation-instructions');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'clinic' => [
                    'id' => $this->clinic->id,
                ],
            ]);
    }

    public function test_public_unauthenticated_clinic_route_does_not_exist()
    {
        // Confirm that the unauthenticated route /api/v1/clinics/{clinic}/preparation-instructions is removed
        $response = $this->getJson("/api/v1/clinics/{$this->clinic->id}/preparation-instructions");
        $response->assertStatus(404);
    }

    public function test_doctor_can_update_preparation_instructions_and_patient_sees_custom_instructions()
    {
        $customInstructions = [
            'title' => 'تعليمات خاصة بعيادة طب الأطفال',
            'items' => [
                'إحضار كراسة التطعيمات وشهادة الميلاد للطفل.',
                'تسجيل آخر موعد لارتفاع درجة الحرارة ونوع خافض الحرارة المستخدم.',
                'يرجى إرضاع الطفل قبل الموعد بـ 30 دقيقة لتجنب البكاء أثناء الفحص.',
            ],
            'notes' => 'في حالات الطوارئ وارتفاع الحرارة الشديد، يرجى التوجه للاستقبال فوراً.',
        ];

        // 1. Doctor updates preparation instructions
        $updateResponse = $this->withHeader('Authorization', 'Bearer ' . $this->doctorToken)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson('/api/v1/appointment-settings', [
                'preparation_instructions' => $customInstructions,
            ]);

        $updateResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'preparation_instructions' => $customInstructions,
                ],
            ]);

        // 2. Patient calls preparation instructions API with X-Clinic-ID header
        $patientResponse = $this->withHeader('Authorization', 'Bearer ' . $this->patientToken)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/preparation-instructions');

        $patientResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'title' => 'تعليمات خاصة بعيادة طب الأطفال',
                    'items' => [
                        'إحضار كراسة التطعيمات وشهادة الميلاد للطفل.',
                        'تسجيل آخر موعد لارتفاع درجة الحرارة ونوع خافض الحرارة المستخدم.',
                        'يرجى إرضاع الطفل قبل الموعد بـ 30 دقيقة لتجنب البكاء أثناء الفحص.',
                    ],
                    'notes' => 'في حالات الطوارئ وارتفاع الحرارة الشديد، يرجى التوجه للاستقبال فوراً.',
                ],
            ]);
    }

    public function test_patient_appointment_resource_includes_preparation_instructions()
    {
        $customInstructions = [
            'title' => 'تعليمات هامة قبل الكشف',
            'items' => ['الحضور قبل الموعد بـ 15 دقيقة'],
        ];

        ClinicAppointmentSetting::create([
            'clinic_id' => $this->clinic->id,
            'preparation_instructions' => $customInstructions,
        ]);

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patientToken)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/appointments');

        $response->assertStatus(200)
            ->assertJsonFragment([
                'title' => 'تعليمات هامة قبل الكشف',
            ]);
    }
}
