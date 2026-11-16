<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Mobile\DoctorAdminHubService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Patient\Models\LabReport;
use Tests\TestCase;

class LabReportsScreenTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Clinic $clinic;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $specialty = Specialty::create([
            'name' => 'أمراض القلب والأوعية الدموية',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->user->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. حسام الدين',
            'doctor_phone' => '01011223344',
            'name' => 'عيادة القلب التخصصية',
            'primary_color' => '#0284c7',
            'status' => 'active',
            'app_type' => 'white_label',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'ياسين منصور',
            'phone' => '01012345678',
            'password' => bcrypt('password'),
        ]);
    }

    /**
     * Test lab & radiology reports screen renders successfully with all components.
     */
    public function test_lab_reports_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/profile/lab-reports');

        $response->assertStatus(200);

        // Header & stats assertions
        $response->assertSee('التحاليل والأشعة الطبية');
        $response->assertSee('أرشيف المختبرات والتقارير والفحوصات');
        $response->assertSee('ملفات التحاليل والفحوصات');
        $response->assertSee('رفع تقرير / تحليل');
        $response->assertSee('طلبات الطبيب للتحاليل');

        // Filter tabs assertions
        $response->assertSee('الكل (5)');
        $response->assertSee('تحاليل دم (3)');
        $response->assertSee('أشعة وموجات (1)');
        $response->assertSee('رسم قلب (1)');

        // Reports assertions
        $response->assertSee('تحليل دهون الدم الشامل (Lipid Profile)');
        $response->assertSee('معامل البرج - فرع التجمع');
        $response->assertSee('موجات صوتية على القلب (Echocardiogram - إيكو)');
        $response->assertSee('مركز كايرو سكان للأشعة');
        $response->assertSee('تخطيط كهربية القلب (Resting 12-Lead ECG)');
        $response->assertSee('وظائف كبد وكلى كاملة (Liver & Kidney Function)');

        // Actions assertions
        $response->assertSee('معاينة التقرير');
        $response->assertSee('تحميل PDF');

        // Modals assertions
        $response->assertSee('lab-upload-modal');
        $response->assertSee('lab-preview-modal');
        $response->assertSee('doctor-lab-requests-modal');
    }

    /**
     * Test filter data attributes are present for dynamic client-side filtering.
     */
    public function test_lab_reports_contain_filter_data_attributes(): void
    {
        $response = $this->get('/mobile/profile/lab-reports');

        $response->assertStatus(200);
        $response->assertSee('data-filter="all"', false);
        $response->assertSee('data-filter="blood"', false);
        $response->assertSee('data-filter="radiology"', false);
        $response->assertSee('data-filter="ecg"', false);
        $response->assertSee('data-type="blood"', false);
        $response->assertSee('data-type="radiology"', false);
        $response->assertSee('data-type="ecg"', false);
    }

    /**
     * Test patient can upload lab report via mobile (PDF or image).
     */
    public function test_patient_can_upload_lab_report(): void
    {
        Storage::fake('public');

        $fakePdf = UploadedFile::fake()->create('liver_function_test.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->patient, 'patient')
            ->postJson(route('mobile.profile.lab-reports.upload'), [
                'file' => $fakePdf,
                'title' => 'تحليل وظائف كبد دوري',
                'lab_name' => 'معامل البرج فرع المهندسين',
                'type' => 'تحاليل دم',
                'notes' => 'تم عمل التحليل على الريق في الصباح الباكر',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('lab_reports', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'title' => 'تحليل وظائف كبد دوري',
            'lab_name' => 'معامل البرج فرع المهندسين',
            'status' => 'بانتظار مراجعة الطبيب',
        ]);
        $reportId = \Modules\Patient\Models\LabReport::where('clinic_id', $this->clinic->id)
            ->where('patient_id', $this->patient->id)
            ->where('title', 'تحليل وظائف كبد دوري')
            ->value('id');
        $this->assertDatabaseHas('medical_document_audits', [
            'document_type' => 'lab_report',
            'document_id' => $reportId,
            'action' => 'created',
            'source' => 'patient_upload',
            'actor_type' => \App\Models\Patient::class,
            'actor_id' => $this->patient->id,
        ]);
    }

    /**
     * Test uploaded lab report appears in doctor's EMR.
     */
    public function test_uploaded_lab_report_appears_in_doctor_emr(): void
    {
        Storage::fake('public');

        $fakeImg = UploadedFile::fake()->image('chest_xray.jpg', 600, 600);

        $this->actingAs($this->patient, 'patient')
            ->post(route('mobile.profile.lab-reports.upload'), [
                'file' => $fakeImg,
                'title' => 'أشعة عادية على الصدر',
                'lab_name' => 'مركز كايرو سكان',
                'type' => 'أشعة وموجات',
            ]);

        session(['active_clinic_id' => $this->clinic->id]);
        $emrData = app(DoctorAdminHubService::class)->getPatientEmrData($this->patient->id);

        $this->assertTrue($emrData['success']);
        $titles = collect($emrData['lab_reports'])->pluck('title')->all();
        $this->assertContains('أشعة عادية على الصدر', $titles);
    }

    /**
     * Test upload validation rejects invalid files and missing title.
     */
    public function test_upload_validation_rejects_invalid_input(): void
    {
        Storage::fake('public');

        // Missing file and title
        $response = $this->actingAs($this->patient, 'patient')
            ->postJson(route('mobile.profile.lab-reports.upload'), []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['file', 'title']);

        // Invalid file format (e.g. text file instead of PDF/image)
        $invalidFile = UploadedFile::fake()->create('notes.txt', 10, 'text/plain');
        $response = $this->actingAs($this->patient, 'patient')
            ->postJson(route('mobile.profile.lab-reports.upload'), [
                'file' => $invalidFile,
                'title' => 'فحص تجريبي',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['file']);
    }

    /**
     * Test unauthenticated guest cannot upload lab report.
     */
    public function test_guest_cannot_upload_lab_report(): void
    {
        Storage::fake('public');

        $fakePdf = UploadedFile::fake()->create('test.pdf', 100, 'application/pdf');

        $response = $this->postJson(route('mobile.profile.lab-reports.upload'), [
            'file' => $fakePdf,
            'title' => 'فحص بدون مصادقة',
        ]);

        $this->assertContains($response->status(), [401, 403]);
        $this->assertDatabaseMissing('lab_reports', ['title' => 'فحص بدون مصادقة']);
    }
}

