<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Mobile\DoctorAdminHubService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\Branch;
use Tests\TestCase;

class LabReportsScreenTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Clinic $clinic;

    protected Patient $patient;

    protected ClinicStaff $doctor;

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

        $this->doctor = ClinicStaff::factory()->create([
            'clinic_id' => $this->clinic->id,
            'staff_type' => 'doctor',
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);
        $branch = Branch::factory()->create(['clinic_id' => $this->clinic->id]);
        $this->doctor->branches()->attach($branch->id);
        Appointment::factory()->create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'status' => 'confirmed',
        ]);
    }

    /**
     * Test lab & radiology reports screen renders successfully with all components.
     */
    public function test_lab_reports_screen_renders_successfully(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/profile/lab-reports?clinic_id='.$this->clinic->id);

        $response->assertStatus(200);

        // Header & stats assertions
        $response->assertSee('التحاليل والأشعة الطبية');
        $response->assertSee('أرشيف المختبرات والتقارير والفحوصات');
        $response->assertSee('ملفات التحاليل والفحوصات');
        $response->assertSee('رفع تقرير / تحليل');

        // Strictly verify removed elements per ClickUp instructions
        $response->assertDontSee('طلبات الطبيب للتحاليل', false);
        $response->assertDontSee('تحاليل دم (3)', false);
        $response->assertDontSee('أشعة وموجات (1)', false);
        $response->assertDontSee('رسم قلب (1)', false);
        $response->assertDontSee('معامل البرج - فرع التجمع', false);
        $response->assertDontSee('doctor-lab-requests-modal', false);

        // Empty state must be derived from the patient's actual database records.
        $response->assertSee('لا توجد تقارير مختبر أو أشعة مسجلة حالياً');
        $response->assertDontSee('تحليل دهون الدم الشامل (Lipid Profile)');
        $response->assertDontSee('معمل التحاليل الطبية المعتمد');

        // Modals assertions
        $response->assertSee('lab-upload-modal');
        $response->assertSee('lab-preview-modal');
    }

    /**
     * Test upload modal contains lab name and report date fields.
     */
    public function test_lab_reports_upload_modal_contains_required_fields(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/profile/lab-reports?clinic_id='.$this->clinic->id);

        $response->assertStatus(200);
        $response->assertSee('اسم المعمل أو المركز الطبي');
        $response->assertSee('تاريخ الفحص / صدور التقرير');
        $response->assertSee('اسم أو نوع الفحص');
        $response->assertDontSee('تصنيف التقرير', false);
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
                'report_date' => now()->toDateString(),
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

        $response = $this->actingAs($this->patient, 'patient')
            ->post(route('mobile.profile.lab-reports.upload'), [
                'file' => $fakeImg,
                'title' => 'أشعة عادية على الصدر',
                'lab_name' => 'مركز كايرو سكان',
                'report_date' => now()->toDateString(),
                'type' => 'أشعة وموجات',
            ]);

        $response->assertSessionHasNoErrors();

        app(DoctorAdminHubService::class)->setActiveDoctorContext($this->clinic, $this->doctor);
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
