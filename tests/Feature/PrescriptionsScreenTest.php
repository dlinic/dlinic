<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Patient\Models\Prescription;
use Tests\TestCase;

class PrescriptionsScreenTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Clinic $clinic;
    protected ClinicStaff $doctor;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\FullDemoSystemSeeder::class);

        $this->clinic = Clinic::where('slug', 'dr-yassin-pediatrics')->firstOrFail();
        $this->doctor = ClinicStaff::where('phone', '01011111111')->firstOrFail();
        $this->patient = Patient::where('clinic_id', $this->clinic->id)->where('phone', '01099990001')->firstOrFail();
    }

    /**
     * Test prescriptions archive screen renders successfully with all components.
     */
    public function test_prescriptions_screen_renders_successfully(): void
    {
        $this->actingAs($this->patient, 'patient');

        $prescription = Prescription::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'title' => 'روشتة علاج نزلات البرد',
            'prescription_date' => now()->toDateString(),
            'file_path' => 'prescriptions/rx_test.pdf',
            'file_name' => 'rx_test.pdf',
            'file_size' => 1024,
            'file_type' => 'PDF',
            'source' => 'doctor_issued',
        ]);

        $response = $this->get('/mobile/profile/prescriptions');

        $response->assertStatus(200);

        // Header & stats assertions
        $response->assertSee('الروشتات الطبية');
        $response->assertSee('أرشيف الروشتات الموثقة والمرفوعة');
        $response->assertSee('رفع روشتة جديدة');

        // Doctor section grouping
        $response->assertSee($this->doctor->name);
        $response->assertSee($this->clinic->specialty->name);

        // Prescription card assertions
        $response->assertSee('روشتة علاج نزلات البرد');
        $response->assertSee('تحميل الروشتة (Download)');

        // Modals present
        $response->assertSee('prescription-upload-modal');

        // Strictly verify NO refill request buttons or dosage tables
        $response->assertDontSee('طلب تجديد الروشتة', false);
        $response->assertDontSee('الأدوية والجرعات:', false);
        $response->assertDontSee('مرات التكرار المتاحة:', false);
    }

    /**
     * Test patient can upload prescription (title + file).
     */
    public function test_patient_can_upload_prescription(): void
    {
        Storage::fake('local');
        $this->actingAs($this->patient, 'patient');

        $fakePdf = UploadedFile::fake()->create('external_rx.pdf', 300, 'application/pdf');

        $res = $this->post('/mobile/profile/prescriptions/upload', [
            'file' => $fakePdf,
            'title' => 'روشتة خارجية دكتور أنف وأذن',
            'notes' => 'أدوية الحساسية الموسمية',
        ]);

        $res->assertRedirect(route('mobile.profile.prescriptions'));

        $this->assertDatabaseHas('prescriptions', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'title' => 'روشتة خارجية دكتور أنف وأذن',
            'source' => 'patient_upload',
        ]);
    }

    /**
     * Test refill request screen redirects in MVP.
     */
    public function test_refill_request_screen_redirects(): void
    {
        $this->actingAs($this->patient, 'patient');

        $response = $this->get('/mobile/profile/refill-request');
        $response->assertRedirect(route('mobile.profile.prescriptions'));
    }
}
