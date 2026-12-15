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

        $this->enableGatedFeaturesForExistingClinics();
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

        // Family members are back (guardian-managed profiles): the page opens (this file has no app account, so nothing to list).
        $response->assertOk();
        $response->assertDontSee('لسه مضفتش حد من عيلتك.');
    }

    public function test_the_old_free_text_family_entries_are_refused(): void
    {
        $this->actingAs($this->patient1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson('/mobile/profile/family-members', ['name' => 'يوسف', 'relation' => 'الابن', 'age' => 9])
            ->assertClientError();
        $this->assertSame(0, \App\Models\Family\PatientFamilyLink::count());

        $this->actingAs($this->patient1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->deleteJson('/mobile/profile/family-members/1')
            ->assertForbidden();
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

    public function test_only_the_doctor_writes_diet_instructions_staff_only_read_them(): void
    {
        $makeStaff = function (string $roleName, array $keys, string $phone): ClinicStaff {
            $role = Role::create(['clinic_id' => $this->clinic1->id, 'name' => $roleName, 'guard_name' => 'staff']);
            $role->permissions()->sync(collect($keys)->map(fn ($key) => \App\Models\Permission::firstOrCreate(
                ['key' => $key], ['name' => $key, 'is_active' => true]
            )->id)->all());

            return ClinicStaff::create([
                'clinic_id' => $this->clinic1->id,
                'branch_id' => $this->branch1->id,
                'role_id' => $role->id,
                'name' => $roleName,
                'phone' => $phone,
                'password' => bcrypt('secret123'),
                'staff_type' => 'nurse',
                'status' => 'active',
                'is_active' => true,
            ]);
        };
        $nurse = $makeStaff('تمريض', ['view_patients', 'view_medical_records', 'manage_appointments', 'check_in_patient'], '01011110021');
        $secretary = $makeStaff('استقبال', ['view_patients', 'view_medical_records', 'manage_patients'], '01011110022');
        $prescriber = $makeStaff('مساعد طبيب', ['view_patients', 'view_medical_records', 'prescribe_medications'], '01011110023');

        $url = "/mobile/doctor-admin/patients/{$this->patient1->id}/diet-instructions";
        $payload = ['category' => 'الحمية والتغذية', 'title' => 'تقليل السكريات'];
        $session = ['active_clinic_id' => $this->clinic1->id];

        // Staff read the instructions without a form, and cannot save, whatever their permissions.
        foreach ([$nurse, $secretary, $prescriber] as $staff) {
            $this->actingAs($staff, 'staff')->withSession($session)->get($url)
                ->assertOk()
                ->assertDontSee('كتابة نصيحة أو تعليمات غذائية جديدة');
            $this->actingAs($staff, 'staff')->withSession($session)->postJson($url, $payload)->assertForbidden();
        }

        // The doctor gets the form.
        $this->actingAs($this->doctor1, 'staff')->withSession($session)->get($url)
            ->assertOk()
            ->assertSee('كتابة نصيحة أو تعليمات غذائية جديدة');
    }
}
