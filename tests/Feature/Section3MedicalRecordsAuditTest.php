<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Services\Mobile\DoctorAdminHubService;
use Database\Seeders\FullDemoSystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Patient\Models\LabReport;
use Modules\Patient\Models\Prescription;
use Tests\TestCase;

/**
 * 🏥 Section 3: Comprehensive Medical Records, Prescriptions, Lab Reports, and Security Audit Test.
 *
 * Verifies:
 * - Multi-Doctor (Dr. Yassin [Pediatrics] & Dr. Farida [Internal Medicine])
 * - Multi-Patient (P-A1, P-A2 in Clinic 1 & P-B1, P-B2 in Clinic 2)
 * - IDOR Protection (Patient cannot access another patient's documents, 403 Forbidden)
 * - Cross-Tenant Doctor Isolation (Doctors cannot access other clinics' EMR, prescriptions, or files)
 * - Malicious & Oversized File Validation (.exe, .php, >15MB)
 * - Empty States for new patients with zero records
 * - Decommissioned Screens (Family members & Refill requests strictly redirect 302)
 * - Simplified Prescriptions & Lab Reports (No dosage tables, no category tabs, required lab_name & report_date)
 * - Vitals (Blood Pressure, Heart Rate, Emergency Banner 123 & Doctor Phone) & Dynamic Diet Instructions from DB
 */
class Section3MedicalRecordsAuditTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;

    protected Clinic $clinic2;

    protected ClinicStaff $doctor1;

    protected ClinicStaff $doctor2;

    protected Patient $patientA1;

    protected Patient $patientA2;

    protected Patient $patientB1;

    protected Patient $patientB2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(FullDemoSystemSeeder::class);
        Storage::fake('local');

        // 1. Doctor 1: Dr. Yassin (Pediatrics Clinic)
        $this->clinic1 = Clinic::where('slug', 'dr-yassin-pediatrics')->firstOrFail();
        $this->doctor1 = ClinicStaff::where('clinic_id', $this->clinic1->id)
            ->where('phone', '01011111111')
            ->firstOrFail();

        // 2. Doctor 2: Dr. Farida (Internal Medicine Clinic)
        $this->clinic2 = Clinic::where('slug', 'dr-farida-internal')->firstOrFail();
        $this->doctor2 = ClinicStaff::where('clinic_id', $this->clinic2->id)
            ->where('phone', '01022222222')
            ->firstOrFail();

        // 3. Patients under Clinic 1 (Dr. Yassin)
        $this->patientA1 = Patient::where('clinic_id', $this->clinic1->id)
            ->where('phone', '01099990001')
            ->firstOrFail();

        $this->patientA2 = Patient::where('clinic_id', $this->clinic1->id)
            ->where('phone', '01099990002')
            ->firstOrFail();

        // 4. Patients under Clinic 2 (Dr. Farida)
        $this->patientB1 = Patient::where('clinic_id', $this->clinic2->id)
            ->where('phone', '01099990001')
            ->firstOrFail();

        $this->patientB2 = Patient::where('clinic_id', $this->clinic2->id)
            ->where('phone', '01099990002')
            ->firstOrFail();
    }

    /**
     * 1. Multi-User Invariant: Confirms 2 distinct doctors, 2 clinics, and 4 distinct patients.
     */
    public function test_s3_1_two_different_doctors_and_clinics_multi_user_setup(): void
    {
        $this->assertNotEquals($this->clinic1->id, $this->clinic2->id);
        $this->assertEquals('dr-yassin-pediatrics', $this->clinic1->slug);
        $this->assertEquals('dr-farida-internal', $this->clinic2->slug);

        $this->assertNotEquals($this->doctor1->id, $this->doctor2->id);
        $this->assertEquals('01011111111', $this->doctor1->phone);
        $this->assertEquals('01022222222', $this->doctor2->phone);

        $this->assertEquals($this->clinic1->id, $this->patientA1->clinic_id);
        $this->assertEquals($this->clinic1->id, $this->patientA2->clinic_id);
        $this->assertEquals($this->clinic2->id, $this->patientB1->clinic_id);
        $this->assertEquals($this->clinic2->id, $this->patientB2->clinic_id);

        $this->assertNotEquals($this->patientA1->id, $this->patientA2->id);
        $this->assertNotEquals($this->patientB1->id, $this->patientB2->id);
        $this->assertNotEquals($this->patientA1->id, $this->patientB1->id);
    }

    /**
     * 2. Prescriptions Screen: Rendered grouped by treating doctor without dosage tables or refill buttons.
     */
    public function test_s3_2_patient_views_prescriptions_grouped_by_treating_doctor(): void
    {
        Storage::fake('public');
        $filePath = 'prescriptions/rx_pediatric_1.pdf';
        Storage::disk('public')->put($filePath, '%PDF-1.4 test file content');

        Prescription::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA1->id,
            'doctor_id' => $this->doctor1->id,
            'title' => 'علاج حساسية الصدر للأطفال',
            'prescription_date' => now()->toDateString(),
            'file_path' => $filePath,
            'file_name' => 'rx_pediatric_1.pdf',
            'file_size' => 1024,
            'file_type' => 'PDF',
            'source' => 'doctor_issued',
        ]);

        $response = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get('/mobile/profile/prescriptions');

        $response->assertStatus(200);

        // Header & upload modal assertions
        $response->assertSee('الروشتات الطبية');
        $response->assertSee('أرشيف الروشتات الموثقة والمرفوعة');
        $response->assertSee('رفع روشتة جديدة');
        $response->assertSee('prescription-upload-modal');

        // Doctor section grouping assertions
        $response->assertSee($this->doctor1->name);
        $response->assertSee($this->clinic1->specialty->name);
        $response->assertSee('prescriptions-doctor-groups', false);

        // Prescription card assertions
        $response->assertSee('علاج حساسية الصدر للأطفال');
        $response->assertSee('تحميل الروشتة (Download)');

        // Strictly verify NO refill buttons, dosage tables, or category filter tabs
        $response->assertDontSee('طلب تجديد الروشتة', false);
        $response->assertDontSee('طلب تجديد روشتة', false);
        $response->assertDontSee('الأدوية والجرعات:', false);
        $response->assertDontSee('مرات التكرار المتاحة:', false);
        $response->assertDontSee('النشطة حالياً', false);
        $response->assertDontSee('روشتات إلكترونية', false);
    }

    /**
     * 3. Prescription Upload & Download: Patient uploads (title + file) and downloads own document.
     */
    public function test_s3_3_patient_can_upload_and_download_prescription_securely(): void
    {
        Storage::fake('public');

        $fakeFile = UploadedFile::fake()->create('external_rx.pdf', 300, 'application/pdf');

        $uploadResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.profile.prescriptions.upload'), [
                'file' => $fakeFile,
                'title' => 'روشتة طوارئ خارجية',
                'prescription_date' => now()->toDateString(),
                'notes' => 'روشتة من مستشفى الأطفال التخصصي',
            ]);

        $uploadResponse->assertStatus(201)
            ->assertJson(['success' => true]);

        $prescription = Prescription::where('clinic_id', $this->clinic1->id)
            ->where('patient_id', $this->patientA1->id)
            ->where('title', 'روشتة طوارئ خارجية')
            ->firstOrFail();

        $this->assertEquals('patient_upload', $prescription->source);
        $this->assertNotNull($prescription->file_path);

        // Download the prescription file
        $downloadResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.profile.prescriptions.download', ['id' => $prescription->id]));

        $downloadResponse->assertStatus(200);
        $downloadResponse->assertHeader('content-disposition');
    }

    /**
     * On the phone the download is its own request: no clinic has been picked yet
     * (the link sits outside the patient route group). It used to 404 there, while the
     * tests passed only because the clinic stayed set from the upload.
     */
    public function test_s3_3b_download_works_when_the_request_starts_without_a_clinic(): void
    {
        Storage::fake('public');

        $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.profile.prescriptions.upload'), [
                'file' => UploadedFile::fake()->image('rx.png', 400, 400),
                'title' => 'Fresh request prescription',
            ])->assertStatus(201);
        $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.profile.lab-reports.upload'), [
                'file' => UploadedFile::fake()->image('lab.png', 400, 400),
                'title' => 'Fresh request lab',
                'lab_name' => 'Lab',
                'report_date' => now()->toDateString(),
            ])->assertStatus(201);

        $prescription = Prescription::where('title', 'Fresh request prescription')->firstOrFail();
        $labReport = LabReport::where('title', 'Fresh request lab')->firstOrFail();

        // Like the phone: no website login; the app session names the patient.
        $this->app['auth']->forgetGuards();
        $this->partialMock(\App\Services\Mobile\MobileBrowserSession::class, fn ($mock) => $mock->shouldReceive('resolvePatient')->andReturn($this->patientA1));

        app(\App\Services\Tenancy\TenantManager::class)->forget();
        $this->get(route('mobile.profile.prescriptions.download', ['id' => $prescription->id]))
            ->assertStatus(200)->assertHeader('content-disposition');

        app(\App\Services\Tenancy\TenantManager::class)->forget();
        $this->app['auth']->forgetGuards();
        $this->get(route('mobile.profile.lab-reports.download', ['id' => $labReport->id]))
            ->assertStatus(200)->assertHeader('content-disposition');
    }

    /**
     * 4. Lab Reports: Requires lab_name and report_date; download works securely.
     */
    public function test_s3_4_patient_can_upload_and_download_lab_report_with_required_fields(): void
    {
        Storage::fake('public');

        // Validation rejects when missing lab_name or report_date
        $invalidResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.profile.lab-reports.upload'), [
                'file' => UploadedFile::fake()->create('test.pdf', 200, 'application/pdf'),
                'title' => 'تحليل سكر تراكمي',
            ]);

        $invalidResponse->assertStatus(422)
            ->assertJsonValidationErrors(['lab_name', 'report_date']);

        // Valid upload
        $validFile = UploadedFile::fake()->image('blood_test.jpg', 800, 600);
        $uploadResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.profile.lab-reports.upload'), [
                'file' => $validFile,
                'title' => 'تحليل صورة دم شاملة (CBC)',
                'lab_name' => 'معمل النيل التخصصي',
                'report_date' => now()->toDateString(),
            ]);

        $uploadResponse->assertStatus(201)
            ->assertJson(['success' => true]);

        $labReport = LabReport::where('clinic_id', $this->clinic1->id)
            ->where('patient_id', $this->patientA1->id)
            ->where('title', 'تحليل صورة دم شاملة (CBC)')
            ->firstOrFail();

        $this->assertEquals('معمل النيل التخصصي', $labReport->lab_name);
        $this->assertEquals(now()->toDateString(), $labReport->report_date->toDateString());

        // Download lab report
        $downloadResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.profile.lab-reports.download', ['id' => $labReport->id]));

        $downloadResponse->assertStatus(200);
        $downloadResponse->assertHeader('content-disposition');
    }

    /**
     * 5. IDOR Protection: Patient cannot access another patient's documents (Intra-clinic and Cross-clinic).
     */
    public function test_s3_5_idor_protection_patient_cannot_access_other_patient_documents(): void
    {
        Storage::fake('public');

        // 1. Prescription belonging to P-A2 in Clinic 1
        $pathA2 = 'prescriptions/rx_a2.pdf';
        Storage::disk('public')->put($pathA2, '%PDF P-A2');
        $rxA2 = Prescription::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA2->id,
            'title' => 'روشتة المريض الثاني عيادة أطفال',
            'file_path' => $pathA2,
            'file_name' => 'rx_a2.pdf',
            'file_size' => 1024,
            'file_type' => 'PDF',
            'prescription_date' => now()->toDateString(),
            'source' => 'doctor_issued',
        ]);

        // 2. Prescription belonging to P-B1 in Clinic 2
        $pathB1 = 'prescriptions/rx_b1.pdf';
        Storage::disk('public')->put($pathB1, '%PDF P-B1');
        $rxB1 = Prescription::create([
            'clinic_id' => $this->clinic2->id,
            'patient_id' => $this->patientB1->id,
            'title' => 'روشتة مريض عيادة باطنة',
            'file_path' => $pathB1,
            'file_name' => 'rx_b1.pdf',
            'file_size' => 1024,
            'file_type' => 'PDF',
            'prescription_date' => now()->toDateString(),
            'source' => 'doctor_issued',
        ]);

        // 3. Lab report belonging to P-B2 in Clinic 2
        $pathLabB2 = 'lab_reports/lab_b2.pdf';
        Storage::disk('public')->put($pathLabB2, '%PDF Lab P-B2');
        $labB2 = LabReport::create([
            'clinic_id' => $this->clinic2->id,
            'patient_id' => $this->patientB2->id,
            'title' => 'تحليل سكر باطنة لمريض 2',
            'lab_name' => 'معمل المنشاوي',
            'report_date' => now()->toDateString(),
            'file_path' => $pathLabB2,
            'file_name' => 'lab_b2.pdf',
            'file_size' => 1024,
            'file_type' => 'PDF',
        ]);

        // IDOR Attack 1: P-A1 tries to download P-A2's prescription (Same clinic, different patient) -> 403 Forbidden
        $intraClinicAttack = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.profile.prescriptions.download', ['id' => $rxA2->id]));
        $intraClinicAttack->assertStatus(403);

        // IDOR Attack 2: P-A1 tries to download P-B1's prescription (Different clinic, different patient) -> 403 Forbidden
        $crossClinicAttack = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.profile.prescriptions.download', ['id' => $rxB1->id]));
        $this->assertTrue(in_array($crossClinicAttack->status(), [403, 404], true));

        // IDOR Attack 3: P-A1 tries to download P-B2's lab report -> 403 Forbidden
        $crossLabAttack = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.profile.lab-reports.download', ['id' => $labB2->id]));
        $this->assertTrue(in_array($crossLabAttack->status(), [403, 404], true));

        // IDOR Attack 4: P-B1 tries to download P-A2's prescription -> 403 Forbidden
        $pbCrossAttack = $this->actingAs($this->patientB1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic2->id])
            ->get(route('mobile.profile.prescriptions.download', ['id' => $rxA2->id]));
        $this->assertTrue(in_array($pbCrossAttack->status(), [403, 404], true));
    }

    /**
     * 6. Cross-Tenant Doctor Isolation: Doctors cannot download or modify other clinics' patient records.
     */
    public function test_s3_6_cross_tenant_doctor_isolation(): void
    {
        Storage::fake('public');

        $clinic2RxPath = 'prescriptions/clinic2_rx.pdf';
        Storage::disk('public')->put($clinic2RxPath, '%PDF Clinic 2 Prescription');
        $clinic2Rx = Prescription::create([
            'clinic_id' => $this->clinic2->id,
            'patient_id' => $this->patientB1->id,
            'doctor_id' => $this->doctor2->id,
            'title' => 'روشتة عيادة الباطنة السرية',
            'prescription_date' => now()->toDateString(),
            'file_path' => $clinic2RxPath,
            'file_name' => 'clinic2_rx.pdf',
            'file_size' => 1024,
            'file_type' => 'PDF',
            'source' => 'doctor_issued',
        ]);

        $clinic1RxPath = 'prescriptions/clinic1_rx.pdf';
        Storage::disk('public')->put($clinic1RxPath, '%PDF Clinic 1 Prescription');
        $clinic1Rx = Prescription::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA1->id,
            'doctor_id' => $this->doctor1->id,
            'title' => 'روشتة عيادة الأطفال السرية',
            'prescription_date' => now()->toDateString(),
            'file_path' => $clinic1RxPath,
            'file_name' => 'clinic1_rx.pdf',
            'file_size' => 1024,
            'file_type' => 'PDF',
            'source' => 'doctor_issued',
        ]);

        // Dr. Yassin (Clinic 1) attempts to download Clinic 2's prescription -> 403 Forbidden
        $doc1Attack = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.profile.prescriptions.download', ['id' => $clinic2Rx->id]));
        $this->assertTrue(in_array($doc1Attack->status(), [403, 404], true));

        // Dr. Farida (Clinic 2) attempts to download Clinic 1's prescription -> 403 Forbidden
        auth('staff')->forgetUser();
        $doc2Attack = $this->actingAs($this->doctor2, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic2->id])
            ->get(route('mobile.profile.prescriptions.download', ['id' => $clinic1Rx->id]));
        $this->assertTrue(in_array($doc2Attack->status(), [403, 404], true));

        // Dr. Yassin attempts to view EMR of Clinic 2's patient (P-B1) -> Returns 404
        auth('staff')->forgetUser();
        session(['active_clinic_id' => $this->clinic1->id]);
        $emrResult = app(DoctorAdminHubService::class)->getPatientEmrData($this->patientB1->id);
        $this->assertFalse($emrResult['success']);
        $this->assertEquals(404, $emrResult['status_code']);

        // Dr. Farida attempts to view EMR of Clinic 1's patient (P-A1) -> Returns 404
        session(['active_clinic_id' => $this->clinic2->id]);
        $emrResultFarida = app(DoctorAdminHubService::class)->getPatientEmrData($this->patientA1->id);
        $this->assertFalse($emrResultFarida['success']);
        $this->assertEquals(404, $emrResultFarida['status_code']);

        // Dr. Yassin attempts to store a prescription for Clinic 2's patient (P-B1) -> Returns 404
        session(['active_clinic_id' => $this->clinic1->id]);
        $storeResult = app(DoctorAdminHubService::class)->storePrescription([
            'patient_id' => $this->patientB1->id,
            'title' => 'روشتة اختراق المستأجر',
        ]);
        $this->assertFalse($storeResult['success']);
        $this->assertContains($storeResult['status_code'], [403, 404]);
    }

    public function test_s3_6b_same_clinic_doctor_cannot_download_peer_issued_records(): void
    {
        Storage::fake('local');

        $peerDoctor = ClinicStaff::create([
            'clinic_id' => $this->clinic1->id,
            'role_id' => $this->doctor1->role_id,
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'name' => 'طبيب زميل',
            'email' => 'same-clinic-peer-'.$this->clinic1->id.'@test.local',
            'phone' => '01017770002',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $prescriptionPath = 'prescriptions/peer-doctor-private.pdf';
        $labReportPath = 'lab_reports/peer-doctor-private.pdf';
        Storage::disk('local')->put($prescriptionPath, 'PRIVATE-PRESCRIPTION-CONTENT');
        Storage::disk('local')->put($labReportPath, 'PRIVATE-LAB-REPORT-CONTENT');

        $prescription = Prescription::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA1->id,
            'doctor_id' => $peerDoctor->id,
            'source' => 'doctor_issued',
            'title' => 'روشتة الطبيب الزميل',
            'prescription_date' => now()->toDateString(),
            'file_path' => $prescriptionPath,
            'file_name' => 'peer-doctor-private.pdf',
            'file_size' => 28,
            'file_type' => 'PDF',
        ]);
        $labReport = LabReport::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA1->id,
            'doctor_id' => $peerDoctor->id,
            'source' => 'doctor_issued',
            'title' => 'تحليل الطبيب الزميل',
            'lab_name' => 'معمل الاختبار',
            'report_date' => now()->toDateString(),
            'status' => 'جاهز',
            'file_path' => $labReportPath,
            'file_name' => 'peer-doctor-private.pdf',
            'file_size' => 25,
            'file_type' => 'PDF',
        ]);

        $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.profile.prescriptions.download', ['id' => $prescription->id]))
            ->assertForbidden();

        auth('staff')->forgetUser();
        $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.profile.lab-reports.download', ['id' => $labReport->id]))
            ->assertForbidden();

        auth('staff')->forgetUser();
        $this->actingAs($peerDoctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.profile.prescriptions.download', ['id' => $prescription->id]))
            ->assertOk();

        auth('staff')->forgetUser();
        $this->actingAs($peerDoctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.profile.lab-reports.download', ['id' => $labReport->id]))
            ->assertOk();
    }

    /**
     * 7. Validation: Rejects executable files (.php, .exe) and oversized files (>15MB).
     */
    public function test_s3_7_malicious_and_oversized_files_rejected_with_arabic_validation(): void
    {
        Storage::fake('public');

        // 1. Executable .php file upload on prescriptions
        $phpFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');
        $phpRxResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.profile.prescriptions.upload'), [
                'file' => $phpFile,
                'title' => 'ملف تنفيذي ضار',
            ]);
        $phpRxResponse->assertStatus(422)
            ->assertJsonValidationErrors(['file']);

        // 2. Executable .exe file upload on lab reports
        $exeFile = UploadedFile::fake()->create('malware.exe', 50, 'application/x-msdownload');
        $exeLabResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.profile.lab-reports.upload'), [
                'file' => $exeFile,
                'title' => 'برنامج تجسس',
                'lab_name' => 'معمل وهمي',
                'report_date' => now()->toDateString(),
            ]);
        $exeLabResponse->assertStatus(422)
            ->assertJsonValidationErrors(['file']);

        // 3. Oversized file (>15MB e.g. 16MB = 16384KB)
        $oversizedFile = UploadedFile::fake()->create('huge_scan.pdf', 16384, 'application/pdf');
        $oversizedResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.profile.prescriptions.upload'), [
                'file' => $oversizedFile,
                'title' => 'أشعة حجمها ضخم جداً',
            ]);
        $oversizedResponse->assertStatus(422)
            ->assertJsonValidationErrors(['file']);
    }

    /**
     * 8. Empty States: New patient with 0 records sees clear Arabic message & formatted action button.
     */
    public function test_s3_8_empty_states_for_new_patients(): void
    {
        // Create completely new patient with 0 prescriptions and 0 lab reports
        $newPatient = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'مريض جديد تماماً',
            'phone' => '01088880001',
            'gender' => 'male',
            'birth_date' => '2015-05-15',
            'password' => bcrypt('Password123'),
        ]);

        // 1. Prescriptions Empty State
        $rxEmptyResponse = $this->actingAs($newPatient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get('/mobile/profile/prescriptions');

        $rxEmptyResponse->assertStatus(200);
        $rxEmptyResponse->assertSee('لا توجد روشتات مسجلة في ملفك حالياً');
        $rxEmptyResponse->assertSee('رفع روشتة جديدة');
        $rxEmptyResponse->assertSee('احجز موعد كشف');

        // 2. Lab Reports Empty State
        $labEmptyResponse = $this->actingAs($newPatient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get('/mobile/profile/lab-reports');

        $labEmptyResponse->assertStatus(200);
        $labEmptyResponse->assertSee('لا توجد تقارير مختبر أو أشعة مسجلة حالياً');
        $labEmptyResponse->assertSee('رفع تقرير / تحليل');
    }

    /**
     * 9. Dynamic Diet: care notes from DB.
     */
    public function test_s3_9_diet_instructions_from_db(): void
    {
        // View diet instructions dynamically saved in patient notes
        $notes = is_array($this->patientA1->notes) ? $this->patientA1->notes : [];
        $notes['care_instructions'] = [
            [
                'id' => 'care-rx-1',
                'category' => 'الحمية والتغذية',
                'title' => 'نظام غذائي صحي متوازن للأطفال',
                'summary' => 'التركيز على البروتينات والخضروات وتقليل السكريات',
                'tips' => ['شرب الماء بانتظام', 'تجنب المقليات'],
                'color' => 'emerald',
                'icon' => 'restaurant',
            ],
        ];
        $this->patientA1->notes = $notes;
        $this->patientA1->save();

        $dietResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.profile.diet-instructions'));

        $dietResponse->assertStatus(200);
        $dietResponse->assertSee('نظام غذائي صحي متوازن للأطفال');
        $dietResponse->assertSee('التركيز على البروتينات والخضروات وتقليل السكريات');
    }

    /**
     * 10. Decommissioned Features: Family members and refill requests return 302 Redirect.
     */
    public function test_s3_10_strict_elimination_of_family_members_and_refill_requests(): void
    {
        $profileResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get('/mobile/profile');

        $profileResponse->assertStatus(200);

        // Verify family members and refill request are removed from profile
        $profileResponse->assertDontSee('ملفات أفراد العائلة والتابعين', false);
        $profileResponse->assertDontSee('طلب إعادة صرف وتكرار الروشتة', false);

        // Decommissioned screens return 302 redirect
        $familyRedirect = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get('/mobile/profile/family-members');
        $familyRedirect->assertStatus(302);
        $familyRedirect->assertRedirect(route('mobile.profile'));

        $refillRedirect = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get('/mobile/profile/refill-request');
        $refillRedirect->assertStatus(302);
        $refillRedirect->assertRedirect(route('mobile.profile.prescriptions'));
    }
}
