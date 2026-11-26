<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Appointment\Models\Appointment;
use Modules\Patient\Models\PatientDependent;
use Tests\TestCase;

class Section3ClinicalRecordsAndFamilySecurityTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;

    protected Clinic $clinic2;

    protected Branch $branch1;

    protected ClinicStaff $doctor1;

    protected ClinicStaff $doctor2;

    protected ClinicStaff $staffWithoutPerms;

    protected Patient $patient1;

    protected Patient $patient2;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::today()->setTime(10, 0, 0));

        $this->artisan('migrate', [
            '--path' => 'Modules/Patient/database/migrations/tenant/2026_10_29_000001_create_patient_dependents_table.php',
        ]);

        $specialty = Specialty::create([
            'name' => 'الباطنة والقلب',
            'is_active' => true,
        ]);

        $this->clinic1 = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء 1',
            'doctor_name' => 'د. محمد علي',
            'doctor_phone' => '01011110001',
            'primary_color' => '#0284c7',
            'slug' => 'shifa-1',
            'status' => 'active',
        ]);

        $this->clinic2 = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النور 2',
            'doctor_name' => 'د. حسام محمود',
            'doctor_phone' => '01011110002',
            'primary_color' => '#0284c7',
            'slug' => 'nour-2',
            'status' => 'active',
        ]);

        $trackerFeature = \App\Models\Feature::firstOrCreate(['key' => 'health-tracker'], [
            'name' => 'health-tracker',
            'price' => 0,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);
        \App\Models\ClinicFeature::create([
            'clinic_id' => $this->clinic1->id,
            'feature_id' => $trackerFeature->id,
            'price' => 0,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        $this->branch1 = Branch::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01011110003',
            'address' => 'شارع التحرير، الدقي',
            'is_active' => true,
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'طبيب معالج',
            'guard_name' => 'staff',
        ]);
        $doctorRole->permissions()->createMany([
            ['key' => 'view_patients', 'name' => 'عرض المرضى', 'is_active' => true],
            ['key' => 'manage_patients', 'name' => 'إدارة المرضى', 'is_active' => true],
            ['key' => 'manage_clinic_settings', 'name' => 'إعدادات العيادة', 'is_active' => true],
        ]);

        $noPermRole = Role::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'موظف مقيد',
            'guard_name' => 'staff',
        ]);

        $this->doctor1 = ClinicStaff::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. محمد علي',
            'email' => 'doc1@shifa.com',
            'phone' => '01011110001',
            'password' => bcrypt('secret123'),
            'staff_type' => 'doctor',
            'status' => 'active',
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);

        $this->doctor2 = ClinicStaff::create([
            'clinic_id' => $this->clinic2->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. حسام محمود',
            'email' => 'doc2@nour.com',
            'phone' => '01011110002',
            'password' => bcrypt('secret123'),
            'staff_type' => 'doctor',
            'status' => 'active',
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);

        $this->staffWithoutPerms = ClinicStaff::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'role_id' => $noPermRole->id,
            'name' => 'أحمد مقيد',
            'email' => 'restricted@shifa.com',
            'phone' => '01011110009',
            'password' => bcrypt('secret123'),
            'staff_type' => 'nurse',
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'خالد عبد الرحمن',
            'phone' => '01099991111',
            'password' => bcrypt('password123'),
            'notes' => [
                'allergies' => ['حساسية بنسلين مفرطة'],
                'blood_type' => 'O+',
                'blood_pressure_readings' => [],
                'care_instructions' => [],
            ],
        ]);

        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'سارة حسن',
            'phone' => '01099992222',
            'password' => bcrypt('password123'),
            'notes' => [],
        ]);

        $this->doctor1->branches()->attach($this->branch1->id);
        Appointment::factory()->create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'status' => 'confirmed',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_authenticated_patient_sees_empty_state_when_zero_dependents(): void
    {
        $response = $this->actingAs($this->patient1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get('/mobile/profile/family-members');

        $response->assertStatus(302);
        $response->assertRedirect(route('mobile.profile'));
    }

    public function test_authenticated_patient_can_add_dependent_successfully(): void
    {
        $payload = [
            'name' => 'يوسف خالد عبد الرحمن',
            'relation' => 'الابن',
            'age' => 9,
            'blood_type' => 'O+',
            'national_id' => '31501010101010',
            'medical_notes' => 'حساسية أطعمة موسمية',
        ];

        $response = $this->actingAs($this->patient1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson('/mobile/profile/family-members', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('patient_dependents', [
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patient1->id,
            'name' => 'يوسف خالد عبد الرحمن',
            'relationship' => 'الابن',
            'age' => 9,
            'blood_type' => 'O+',
        ]);
    }

    public function test_patient_a_cannot_delete_patient_b_dependent_idor_protection(): void
    {
        $dependent = PatientDependent::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patient1->id,
            'name' => 'سلمى خالد',
            'relationship' => 'الابنة',
            'age' => 5,
        ]);

        // Patient 2 attempts to delete Patient 1's dependent
        $response = $this->actingAs($this->patient2, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->deleteJson("/mobile/profile/family-members/{$dependent->id}");

        $response->assertStatus(404);
        $this->assertDatabaseHas('patient_dependents', [
            'id' => $dependent->id,
        ]);
    }

    public function test_patient_can_delete_own_dependent(): void
    {
        $dependent = PatientDependent::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patient1->id,
            'name' => 'منى خالد',
            'relationship' => 'الابنة',
            'age' => 3,
        ]);

        $response = $this->actingAs($this->patient1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->deleteJson("/mobile/profile/family-members/{$dependent->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseMissing('patient_dependents', [
            'id' => $dependent->id,
        ]);
    }

    public function test_blood_pressure_rejects_fatal_or_impossible_vital_signs(): void
    {
        $response = $this->actingAs($this->patient1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson('/mobile/profile/blood-pressure', [
                'systolic' => 300,
                'diastolic' => 190,
                'heart_rate' => 250,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['systolic', 'diastolic', 'heart_rate']);
    }

    public function test_blood_pressure_saves_valid_reading_and_reflects_in_doctor_emr(): void
    {
        $response = $this->actingAs($this->patient1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson('/mobile/profile/blood-pressure', [
                'systolic' => 125,
                'diastolic' => 82,
                'heart_rate' => 74,
                'context' => 'صباحاً بعد الاستيقاظ',
            ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        // Doctor views EMR
        $emrResponse = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get("/mobile/doctor-admin/patients/{$this->patient1->id}/emr");

        $emrResponse->assertStatus(200);
        $emrResponse->assertSee('125/82');
        $emrResponse->assertSee('74');
    }

    public function test_doctor_can_assign_diet_instruction_and_patient_sees_it(): void
    {
        $payload = [
            'category' => 'الحمية والتغذية',
            'title' => 'تقليل الصوديوم والملح',
            'summary' => 'الامتناع عن المخللات والوجبات السريعة',
            'tips' => ['شرب 2 لتر ماء', 'تجنب ملح الطعام الزائد'],
            'color' => 'emerald',
        ];

        $docResponse = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson("/mobile/doctor-admin/patients/{$this->patient1->id}/diet-instructions", $payload);

        $docResponse->assertStatus(201)
            ->assertJson(['success' => true]);

        auth('staff')->forgetUser();

        // Patient views diet instructions
        $patientResponse = $this->actingAs($this->patient1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get('/mobile/profile/diet-instructions');

        $patientResponse->assertStatus(200);
        $patientResponse->assertSee('تقليل الصوديوم والملح');
        $patientResponse->assertSee('الامتناع عن المخللات والوجبات السريعة');
    }

    public function test_cross_clinic_doctor_cannot_view_or_modify_patient_diet_instructions_multi_tenant_isolation(): void
    {
        $payload = [
            'category' => 'الحمية والتغذية',
            'title' => 'نصيحة غير مصرح بها',
            'summary' => 'محاولة اختراق عزل العيادات',
        ];

        // Doctor 2 belongs to Clinic 2, tries to assign instruction to Patient 1 of Clinic 1
        $response = $this->actingAs($this->doctor2, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic2->id])
            ->postJson("/mobile/doctor-admin/patients/{$this->patient1->id}/diet-instructions", $payload);

        $response->assertStatus(404);
    }

    public function test_doctor_emr_displays_allergy_warning_when_present(): void
    {
        $response = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get("/mobile/doctor-admin/patients/{$this->patient1->id}/emr");

        $response->assertStatus(200);
        $response->assertSee('تحذير سريري حرج - الحساسية الدوائية والغذائية');
        $response->assertSee('حساسية بنسلين مفرطة');
    }

    public function test_unauthorized_staff_without_view_patients_permission_is_blocked_from_emr(): void
    {
        $response = $this->actingAs($this->staffWithoutPerms, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get("/mobile/doctor-admin/patients/{$this->patient1->id}/emr");

        $response->assertStatus(403);
    }
}
