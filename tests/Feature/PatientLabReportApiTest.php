<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialty;
use App\Services\FileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\Patient\Models\LabReport;
use Tests\TestCase;

class PatientLabReportApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected ClinicStaff $doctor;
    protected Patient $patient;
    protected Patient $otherPatient;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name'      => 'المختبرات والتحاليل الطبية',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'مركز النخبة للتحاليل والفحوصات',
            'doctor_name'   => 'د. سامي الجوهري',
            'doctor_phone'  => '01099887766',
            'primary_color' => '#10B981',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'طبيب استشاري',
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $role->id,
            'staff_type' => 'doctor',
            'name'       => 'د. سامي الجوهري',
            'phone'      => '01099887766',
            'email'      => 'dr.sami@clinic.com',
            'password'   => bcrypt('password'),
            'is_active'  => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'محمود إبراهيم',
            'phone'     => '01011112222',
            'password'  => bcrypt('password'),
        ]);

        $this->otherPatient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'أحمد حسن',
            'phone'     => '01033334444',
            'password'  => bcrypt('password'),
        ]);
    }

    /**
     * 1. رفع تقرير طبي (Upload API)
     */
    public function test_patient_can_upload_lab_report(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $file = UploadedFile::fake()->create('complete_blood_count.pdf', 1024, 'application/pdf');

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->post('/api/v1/patient/lab-reports', [
                'file'        => $file,
                'title'       => 'تحليل صورة دم كاملة (CBC)',
                'lab_name'    => 'معامل البرج',
                'report_date' => '2026-10-01',
                'doctor_id'   => $this->doctor->id,
                'notes'       => 'النتائج طبيعية باستثناء نسبة الهيموجلوبين',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'تم رفع وحفظ التقرير الطبي بنجاح.',
            ])
            ->assertJsonPath('data.title', 'تحليل صورة دم كاملة (CBC)')
            ->assertJsonPath('data.patient_id', $this->patient->id)
            ->assertJsonPath('data.doctor_id', null)
            ->assertJsonPath('data.source', 'patient_upload')
            ->assertJsonPath('data.file_url', fn ($url) => is_string($url) && $url !== '');

        $reportId = $response->json('data.id');
        $storedPath = $response->json('data.file_path');

        $this->assertDatabaseHas('lab_reports', [
            'id'         => $reportId,
            'clinic_id'  => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'title'      => 'تحليل صورة دم كاملة (CBC)',
        ]);

        Storage::disk('local')->assertExists($storedPath);
        Storage::disk('public')->assertMissing($storedPath);
    }

    /**
     * التحقق من عمل FormRequest وعودة أخطاء التحقق بالصيغة المطلوبة
     */
    public function test_upload_validation_fails_when_required_fields_missing(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/patient/lab-reports', []);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'بيانات التقرير الطبي غير صالحة.',
            ])
            ->assertJsonValidationErrors(['file', 'title']);
    }

    /**
     * 2. عرض قائمة كل التقارير للمريض (Index API)
     */
    public function test_patient_can_list_their_lab_reports(): void
    {
        LabReport::create([
            'clinic_id'   => $this->clinic->id,
            'patient_id'  => $this->patient->id,
            'doctor_id'   => $this->doctor->id,
            'title'       => 'تحليل سكر تراكمي HbA1c',
            'file_path'   => 'lab_reports/hba1c.pdf',
            'file_name'   => 'hba1c.pdf',
            'report_date' => '2026-09-15',
        ]);

        LabReport::create([
            'clinic_id'   => $this->clinic->id,
            'patient_id'  => $this->patient->id,
            'doctor_id'   => $this->doctor->id,
            'title'       => 'أشعة رنين مغناطيسي MRI',
            'file_path'   => 'lab_reports/mri.pdf',
            'file_name'   => 'mri.pdf',
            'report_date' => '2026-09-20',
        ]);

        // تقرير خاص بمريض آخر لا يجب أن يظهر
        LabReport::create([
            'clinic_id'   => $this->clinic->id,
            'patient_id'  => $this->otherPatient->id,
            'title'       => 'تقرير لمريض آخر',
            'file_path'   => 'lab_reports/other.pdf',
            'file_name'   => 'other.pdf',
            'report_date' => '2026-09-25',
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/lab-reports');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count'   => 2,
            ]);

        $data = $response->json('data');
        $this->assertCount(2, $data);
        $this->assertEquals('أشعة رنين مغناطيسي MRI', $data[0]['title']);
    }

    /**
     * بحث بالاسم أو اسم المعمل
     */
    public function test_patient_can_search_lab_reports(): void
    {
        LabReport::create([
            'clinic_id'   => $this->clinic->id,
            'patient_id'  => $this->patient->id,
            'title'       => 'تحليل وظائف كلى',
            'lab_name'    => 'معامل البرج',
            'file_path'   => 'lab_reports/kidney.pdf',
            'report_date' => '2026-09-10',
        ]);

        LabReport::create([
            'clinic_id'   => $this->clinic->id,
            'patient_id'  => $this->patient->id,
            'title'       => 'موجات صوتية للبطن',
            'lab_name'    => 'كايرو سكان',
            'file_path'   => 'lab_reports/ultra.pdf',
            'report_date' => '2026-09-12',
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        // بحث بالعنوان
        $responseTitle = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/lab-reports?search=' . urlencode('وظائف'));

        $responseTitle->assertStatus(200)
            ->assertJson(['count' => 1])
            ->assertJsonPath('data.0.title', 'تحليل وظائف كلى');

        // بحث بالمعمل
        $responseLab = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/lab-reports?search=' . urlencode('كايرو سكان'));

        $responseLab->assertStatus(200)
            ->assertJson(['count' => 1])
            ->assertJsonPath('data.0.title', 'موجات صوتية للبطن');
    }

    /**
     * 3. عرض تفاصيل تقرير محدد (Show API)
     */
    public function test_patient_can_view_specific_lab_report(): void
    {
        $report = LabReport::create([
            'clinic_id'   => $this->clinic->id,
            'patient_id'  => $this->patient->id,
            'doctor_id'   => $this->doctor->id,
            'title'       => 'فحص الغدة الدرقية TSH',
            'file_path'   => 'lab_reports/tsh.pdf',
            'file_name'   => 'tsh.pdf',
            'report_date' => '2026-10-02',
            'status'      => 'طبيعي',
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/patient/lab-reports/{$report->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'id'    => $report->id,
                    'title' => 'فحص الغدة الدرقية TSH',
                ],
            ]);
    }

    /**
     * لا يمكن للمريض رؤية تقرير مريض آخر
     */
    public function test_patient_cannot_view_another_patient_lab_report(): void
    {
        $report = LabReport::create([
            'clinic_id'   => $this->clinic->id,
            'patient_id'  => $this->otherPatient->id,
            'title'       => 'تقرير سري لمريض آخر',
            'file_path'   => 'lab_reports/secret.pdf',
            'file_name'   => 'secret.pdf',
            'report_date' => '2026-10-02',
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/patient/lab-reports/{$report->id}");

        $response->assertStatus(403);
    }

    /**
     * 4. تحميل ملف التقرير الطبي (Download API)
     */
    public function test_patient_can_download_lab_report_file(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $filePath = 'lab_reports/test_download.pdf';
        Storage::disk('public')->put($filePath, 'PDF CONTENT DUMMY');

        $report = LabReport::create([
            'clinic_id'   => $this->clinic->id,
            'patient_id'  => $this->patient->id,
            'title'       => 'تقرير الأشعة المقطعية',
            'file_path'   => $filePath,
            'file_name'   => 'test_download.pdf',
            'report_date' => '2026-10-02',
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->get("/api/v1/patient/lab-reports/{$report->id}/download");

        $response->assertStatus(200);
        $this->assertEquals('attachment; filename=test_download.pdf', $response->headers->get('content-disposition'));
    }

    /**
     * لا يمكن للمريض تحميل ملف تقرير مريض آخر
     */
    public function test_patient_cannot_download_another_patient_file(): void
    {
        Storage::fake('public');

        $filePath = 'lab_reports/other_secret.pdf';
        Storage::disk('public')->put($filePath, 'OTHER CONTENT');

        $report = LabReport::create([
            'clinic_id'   => $this->clinic->id,
            'patient_id'  => $this->otherPatient->id,
            'title'       => 'تقرير مريض آخر',
            'file_path'   => $filePath,
            'file_name'   => 'other_secret.pdf',
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->get("/api/v1/patient/lab-reports/{$report->id}/download");

        $response->assertStatus(403);
    }

    /**
     * اختبار كفاءة الـ FileService العامة بشكل مستقل
     */
    public function test_file_service_general_functionality(): void
    {
        Storage::fake('public');

        /** @var FileService $fileService */
        $fileService = app(FileService::class);

        $fakeFile = UploadedFile::fake()->create('document.pdf', 2048, 'application/pdf');

        // Test Upload
        $result = $fileService->upload($fakeFile, 'general_docs', 'public');

        $this->assertArrayHasKey('file_path', $result);
        $this->assertArrayHasKey('url', $result);
        $this->assertEquals('document.pdf', $result['file_name']);
        $this->assertEquals('pdf', $result['file_type']);
        $this->assertEquals('2 MB', $result['file_size_human']);
        Storage::disk('public')->assertExists($result['file_path']);

        // Test Delete
        $deleted = $fileService->delete($result['file_path'], 'public');
        $this->assertTrue($deleted);
        Storage::disk('public')->assertMissing($result['file_path']);
    }
}
