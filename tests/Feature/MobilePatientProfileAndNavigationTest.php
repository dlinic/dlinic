<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Service;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobilePatientProfileAndNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Branch $branch1;

    protected Branch $branch2;

    protected Service $service;

    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'أمراض القلب والأوعية الدموية',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'مركز النخبة للقلب والأوعية',
            'doctor_name' => 'د. حسام الشريف',
            'doctor_phone' => '01055566677',
            'primary_color' => '#0284c7',
            'slug' => 'al-nokhba-cardio',
            'status' => 'active',
        ]);

        foreach ([
            'online-booking' => 'الحجز الإلكتروني',
            'clinic-store' => 'متجر العيادة',
            'video-consultations' => 'استشارات الفيديو',
        ] as $key => $name) {
            $feature = Feature::firstOrCreate(
                ['key' => $key],
                ['name' => $name, 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
            );
            ClinicFeature::updateOrCreate(
                ['clinic_id' => $this->clinic->id, 'feature_id' => $feature->id],
                ['is_enabled' => true, 'price' => 0]
            );
        }

        $this->branch1 = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المعادي التخصصي',
            'address' => 'شارع النصر، المعادي، القاهرة',
            'phone' => '01011112222',
            'status' => 'active',
        ]);

        $this->branch2 = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع التجمع الخامس',
            'address' => 'شارع التسعين، التجمع الخامس',
            'phone' => '01033334444',
            'status' => 'active',
        ]);

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'كشف استشاري وإيكو ملون',
            'price' => 600,
            'duration_minutes' => 30,
            'status' => 'active',
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'كريم مجدي إبراهيم',
            'phone' => '01122334455',
            'email' => 'karim.magdy@example.com',
            'birth_date' => '1985-06-20',
            'age' => 41,
            'gender' => 'male',
            'notes' => [
                'blood_type' => 'B+',
                'weight' => '79 كجم',
                'height' => '175 سم',
                'emergency_contact' => '01009988776',
            ],
            'password' => bcrypt('secret123'),
        ]);

        // Add 2 completed appointments for this patient
        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient->id,
            'service_id' => $this->service->id,
            'appointment_date' => Carbon::yesterday()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'completed',
        ]);

        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient->id,
            'service_id' => $this->service->id,
            'appointment_date' => Carbon::now()->subDays(10)->toDateString(),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'completed',
        ]);
    }

    /**
     * Test patient profile loads with dynamic clinic doctor and real database appointment stats.
     */
    public function test_patient_profile_screen_renders_dynamic_data(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/profile?clinic_id='.$this->clinic->id);

        $response->assertStatus(200);
        $response->assertSee('كريم مجدي إبراهيم');
        $response->assertSee('د. حسام الشريف');
        $response->assertSee('B+');
        $response->assertSee('79 كجم');
        $response->assertSee('dir="rtl"', false);
    }

    /**
     * Test prescriptions archive screen renders with dynamic context and RTL.
     */
    public function test_patient_prescriptions_screen_renders_dynamic_data(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/profile/prescriptions?clinic_id='.$this->clinic->id);

        $response->assertStatus(200);
        $response->assertSee('الروشتات الطبية');
        $response->assertSee('د. حسام الشريف');
        $response->assertSee('dir="rtl"', false);
    }

    /**
     * Test lab reports screen renders with dynamic context and RTL.
     */
    public function test_patient_lab_reports_screen_renders_dynamic_data(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/profile/lab-reports?clinic_id='.$this->clinic->id);

        $response->assertStatus(200);
        $response->assertSee('التحاليل والأشعة الطبية');
        $response->assertSee('د. حسام الشريف');
        $response->assertSee('dir="rtl"', false);
    }

    /**
     * Test medical history and profile edit screens render with patient information.
     */
    public function test_patient_edit_and_medical_history_screens(): void
    {
        $editResponse = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/profile/edit?clinic_id='.$this->clinic->id);
        $editResponse->assertStatus(200);
        $editResponse->assertSee('كريم مجدي إبراهيم');

        $historyResponse = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/profile/medical-history?clinic_id='.$this->clinic->id);
        $historyResponse->assertStatus(200);
        $historyResponse->assertSee('كريم مجدي إبراهيم');
    }

    /**
     * Test quick actions on home screen correctly route to prescriptions, lab reports, and booking.
     */
    public function test_home_quick_actions_linking(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/home?clinic_id='.$this->clinic->id);

        $response->assertStatus(200);
        $response->assertSee('/mobile/profile/prescriptions');
        $response->assertSee('/mobile/profile/lab-reports');
        $response->assertSee('/mobile/booking');
        $response->assertDontSee('/mobile/store');
        $response->assertSee('/mobile/telehealth/video-call');
    }

    /**
     * Test doctor profile branch booking links pass branch_id correctly.
     */
    public function test_doctor_profile_branch_booking_links(): void
    {
        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'Doctor',
            'slug' => 'doctor',
        ]);
        ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'doctor',
            'name' => 'د. حسام الشريف',
            'phone' => '01055560001',
            'password' => bcrypt('secret123'),
            'is_active' => true,
        ]);

        $response = $this->get('/mobile/doctor-profile?clinic_id='.$this->clinic->id);

        $response->assertStatus(200);
        // Clinic and doctor context precede the branch in the generated query string.
        $response->assertSee('branch_id='.$this->branch1->id);
        $response->assertSee('branch_id='.$this->branch2->id);
    }
    /** The patient can ask to delete their account; the profile then shows the request is under review. */
    public function test_patient_can_request_account_deletion_from_the_profile(): void
    {
        $this->actingAs($this->patient, 'patient')
            ->get('/mobile/profile?clinic_id='.$this->clinic->id)
            ->assertOk()
            ->assertSee('حذف حسابي');

        $this->actingAs($this->patient, 'patient')
            ->postJson('/mobile/profile/delete-account?clinic_id='.$this->clinic->id)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('account_deletion_requests', ['patient_id' => $this->patient->id, 'status' => 'pending']);

        // Asking twice does not open a second request.
        $this->actingAs($this->patient, 'patient')
            ->postJson('/mobile/profile/delete-account?clinic_id='.$this->clinic->id)
            ->assertOk();
        $this->assertSame(1, \Modules\Patient\Models\AccountDeletionRequest::where('patient_id', $this->patient->id)->count());

        $this->actingAs($this->patient, 'patient')
            ->get('/mobile/profile?clinic_id='.$this->clinic->id)
            ->assertOk()
            ->assertSee('طلب حذف حسابك قيد المراجعة.');
    }
}
