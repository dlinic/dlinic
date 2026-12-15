<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiDoctorRealDataIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;

    protected Clinic $clinic2;

    protected ClinicStaff $doctor1;

    protected ClinicStaff $doctor2;

    protected Patient $patient1;

    protected Patient $patient2;

    protected Branch $branch1;

    protected Branch $branch2;

    protected function setUp(): void
    {
        parent::setUp();

        $specialtyPediatrics = Specialty::create([
            'name' => 'طب الأطفال وحديثي الولادة',
            'slug' => 'pediatrics',
            'is_active' => true,
        ]);

        $specialtyDental = Specialty::create([
            'name' => 'طب وجراحة الأسنان',
            'slug' => 'dentistry',
            'is_active' => true,
        ]);

        // Features in Database
        Feature::updateOrCreate(['key' => 'telehealth'], ['name' => 'الاستشارات المرئية', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]);
        Feature::updateOrCreate(['key' => 'smart_queue'], ['name' => 'الطابور الذكي', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]);
        Feature::updateOrCreate(['key' => 'medical-chat'], ['name' => 'المحادثة الطبية', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]);

        // --- Clinic 1 (Dr. Sherif - Pediatrics) ---
        $this->clinic1 = Clinic::create([
            'name' => 'عيادة براعم لطب الأطفال',
            'slug' => 'baraem-clinic',
            'doctor_name' => 'د. شريف كمال',
            'doctor_phone' => '01011112222',
            'whatsapp_number' => '01011112222',
            'phone' => '01011112222',
            'specialty_id' => $specialtyPediatrics->id,
            'status' => 'active',
            'primary_color' => '#0d9488',
        ]);

        foreach (['telehealth', 'smart_queue'] as $featureKey) {
            $feature = Feature::where('key', $featureKey)->firstOrFail();
            ClinicFeature::create([
                'clinic_id' => $this->clinic1->id,
                'feature_id' => $feature->id,
                'is_enabled' => true,
                'is_active' => true,
                'price' => 0,
            ]);
        }

        $this->branch1 = Branch::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'فرع مدينة نصر',
            'address' => 'شارع عباس العقاد، مدينة نصر',
            'phone' => '01011112222',
            'is_active' => true,
        ]);

        $role1 = \App\Models\Role::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        $this->doctor1 = ClinicStaff::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'role_id' => $role1->id,
            'name' => 'د. شريف كمال',
            'phone' => '01011112222',
            'password' => bcrypt('secret123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'عمر طارق المنشاوي',
            'phone' => '01099881122',
            'phone_verified_at' => now(),
            'notes' => [
                'file_number' => '1001',
                'avatar_url' => '/images/avatar1.png',
                'allergies' => ['بنسلين'],
            ],
        ]);

        // --- Clinic 2 (Dr. Mina - Dentistry) ---
        $this->clinic2 = Clinic::create([
            'name' => 'مركز النخبة لطب الأسنان',
            'slug' => 'elite-dental',
            'doctor_name' => 'د. مينا عاطف',
            'doctor_phone' => '01222223333',
            'whatsapp_number' => '01222223333',
            'phone' => '01222223333',
            'specialty_id' => $specialtyDental->id,
            'status' => 'active',
            'primary_color' => '#2563eb',
        ]);

        $this->branch2 = Branch::create([
            'clinic_id' => $this->clinic2->id,
            'name' => 'فرع المهندسين',
            'address' => 'شارع سوريا، المهندسين',
            'phone' => '01222223333',
            'is_active' => true,
        ]);

        $role2 = \App\Models\Role::create([
            'clinic_id' => $this->clinic2->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        $this->doctor2 = ClinicStaff::create([
            'clinic_id' => $this->clinic2->id,
            'branch_id' => $this->branch2->id,
            'role_id' => $role2->id,
            'name' => 'د. مينا عاطف',
            'phone' => '01222223333',
            'password' => bcrypt('secret123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinic2->id,
            'name' => 'سارة يوسف الخالدي',
            'phone' => '01155443322',
            'phone_verified_at' => now(),
            'notes' => [
                'file_number' => '2001',
                'avatar_url' => '/images/avatar2.png',
                'chronic_diseases' => ['ضغط الدم'],
            ],
        ]);

        $this->enableGatedFeaturesForExistingClinics();
    }

    /**
     * Test Doctor 1 admin hub displays Clinic 1 data and isolates Clinic 2 data.
     */
    public function test_doctor_admin_hub_isolates_multi_doctor_clinics(): void
    {
        // Add an appointment for Clinic 1
        Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient1->id,
            'doctor_id' => $this->doctor1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
            // Arrived (checked in): the dashboard queue lists only arrived patients.
            'queue_status' => 'checked_in',
            'checked_in_at' => now(),
            'patient_name' => $this->patient1->name,
            'patient_phone' => $this->patient1->phone,
        ]);

        // Add an appointment for Clinic 2
        Appointment::create([
            'clinic_id' => $this->clinic2->id,
            'branch_id' => $this->branch2->id,
            'patient_id' => $this->patient2->id,
            'doctor_id' => $this->doctor2->id,
            'clinic_staff_id' => $this->doctor2->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            // Arrived (checked in): the dashboard queue lists only arrived patients.
            'queue_status' => 'checked_in',
            'checked_in_at' => now(),
            'patient_name' => $this->patient2->name,
            'patient_phone' => $this->patient2->phone,
        ]);

        // Doctor 1 accesses dashboard
        $response1 = $this->actingAs($this->doctor1, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic1->id,
                'active_doctor_id' => $this->doctor1->id,
            ])
            ->get(route('mobile.doctor-admin.dashboard'));

        $response1->assertOk();
        $response1->assertSee($this->doctor1->name);
        $response1->assertSee($this->patient1->name);
        $response1->assertDontSee($this->doctor2->name);
        $response1->assertDontSee($this->patient2->name);

        // Doctor 2 accesses dashboard
        $response2 = $this->actingAs($this->doctor2, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic2->id,
                'active_doctor_id' => $this->doctor2->id,
            ])
            ->get(route('mobile.doctor-admin.dashboard'));

        $response2->assertOk();
        $response2->assertSee($this->doctor2->name);
        $response2->assertSee($this->patient2->name);
        $response2->assertDontSee($this->doctor1->name);
        $response2->assertDontSee($this->patient1->name);
    }

    /**
     * Test patient side drawer dynamically renders authenticated patient identity and active clinic WhatsApp.
     */
    public function test_side_drawer_renders_real_patient_and_clinic_data_without_mock(): void
    {
        // Patient 1 visits home
        $responsePatient1 = $this->actingAs($this->patient1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.home', ['clinic_id' => $this->clinic1->id]));

        $responsePatient1->assertOk();
        $responsePatient1->assertSee($this->patient1->name);
        $responsePatient1->assertSee('1001'); // File number
        $responsePatient1->assertSee('https://wa.me/201011112222'); // Clinic 1 WhatsApp

        // Assert absence of historical synthetic mock strings
        $responsePatient1->assertDontSee('محمد عبد الله');
        $responsePatient1->assertDontSee('#8472');
        $responsePatient1->assertDontSee('https://wa.me/201012345678');

        // Patient 2 visits home
        $responsePatient2 = $this->actingAs($this->patient2, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic2->id])
            ->get(route('mobile.home', ['clinic_id' => $this->clinic2->id]));

        $responsePatient2->assertOk();
        $responsePatient2->assertSee($this->patient2->name);
        $responsePatient2->assertSee('2001'); // File number
        $responsePatient2->assertSee('https://wa.me/201222223333'); // Clinic 2 WhatsApp

        $responsePatient2->assertDontSee('محمد عبد الله');
        $responsePatient2->assertDontSee('#8472');
    }

    /**
     * Test Doctor Admin Clinic Profile renders real database features and dynamic payout contacts.
     */
    public function test_doctor_admin_clinic_profile_uses_database_features_and_real_contacts(): void
    {
        $response = $this->actingAs($this->doctor1, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic1->id,
                'active_doctor_id' => $this->doctor1->id,
            ])
            ->get(route('mobile.doctor-admin.clinic-profile'));

        $response->assertOk();
        $response->assertSee('عيادة براعم لطب الأطفال');
        $response->assertSee('د. شريف كمال');

        // Assert features from database exist in profile
        $response->assertSee('الاستشارات المرئية');
        $response->assertSee('الطابور الذكي');

        // Assert absence of mock phone 01012345678 or fake Cairo address
        $response->assertDontSee('شارع التحرير، الدقي، الجيزة');
    }
}
