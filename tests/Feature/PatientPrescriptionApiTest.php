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
use Modules\Patient\Models\Prescription;
use Tests\TestCase;

class PatientPrescriptionApiTest extends TestCase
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
            'name'      => 'طب وجراحة العظام',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة الدكتور سامي التخصصية',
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
     * 1. Patient-uploaded prescriptions must remain unattributed to a doctor.
     */
    public function test_patient_can_upload_prescription_without_falsely_assigning_a_doctor(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $file = UploadedFile::fake()->create('prescription_scan.pdf', 1024, 'application/pdf');

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->post('/api/v1/patient/prescriptions', [
                'file'              => $file,
                'title'             => 'روشتة علاج التهاب المفاصل',
                'prescription_date' => '2026-10-08',
                'notes'             => 'تناول كبسولة بعد الإفطار والعشاء لمدة أسبوعين',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'تم رفع وحفظ الروشتة الطبية بنجاح.',
                'data'    => [
                    'title'             => 'روشتة علاج التهاب المفاصل',
                    'clinic_id'         => $this->clinic->id,
                    'patient_id'        => $this->patient->id,
                    'doctor_id'         => null, // رفع المريض لا يوثق الروشتة على أنها صادرة عن طبيب
                    'prescription_date' => '2026-10-08',
                ],
            ]);

        $this->assertDatabaseHas('medical_document_audits', [
            'document_type' => 'prescription',
            'document_id' => $response->json('data.id'),
            'patient_id' => $this->patient->id,
            'action' => 'created',
            'source' => 'patient_upload',
            'actor_type' => Patient::class,
            'actor_id' => $this->patient->id,
        ]);
        Storage::disk('local')->assertExists($response->json('data.file_path'));
        Storage::disk('public')->assertMissing($response->json('data.file_path'));
        $this->assertNotEmpty($response->json('data.file_url'));

        $this->assertDatabaseHas('prescriptions', [
            'clinic_id'  => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'doctor_id'  => null,
            'source'      => 'patient_upload',
            'title'      => 'روشتة علاج التهاب المفاصل',
        ]);
    }

    /**
     * 2. Ignore client-supplied doctor attribution on patient uploads.
     */
    public function test_patient_cannot_attribute_an_upload_to_a_doctor(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $file = UploadedFile::fake()->image('prescription_photo.jpg', 600, 800);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->post('/api/v1/prescriptions', [
                'file'              => $file,
                'title'             => 'صورة روشتة الكشف الدوري',
                'doctor_id'         => $this->doctor->id,
                'prescription_date' => '2026-10-07',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'doctor_id' => null,
                    'file_type' => 'webp',
                ],
            ]);
        Storage::disk('local')->assertExists($response->json('data.file_path'));
        Storage::disk('public')->assertMissing($response->json('data.file_path'));
    }

    /**
     * 3. التحقق من فشل الطلب عند غياب الحقول الإلزامية
     */
    public function test_upload_validation_fails_when_required_fields_missing(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/patient/prescriptions', []);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['file', 'title'],
            ]);
    }

    /**
     * 4. جلب قائمة الروشتات الخاصة بالمريض
     */
    public function test_patient_can_list_their_prescriptions(): void
    {
        Prescription::create([
            'clinic_id'         => $this->clinic->id,
            'patient_id'        => $this->patient->id,
            'doctor_id'         => $this->doctor->id,
            'title'             => 'روشتة كشف أولي',
            'prescription_date' => '2026-09-01',
            'file_path'         => 'prescriptions/test1.pdf',
        ]);

        Prescription::create([
            'clinic_id'         => $this->clinic->id,
            'patient_id'        => $this->patient->id,
            'doctor_id'         => $this->doctor->id,
            'title'             => 'روشتة متابعة واستشارة',
            'prescription_date' => '2026-09-15',
            'file_path'         => 'prescriptions/test2.pdf',
        ]);

        // روشتة تخص مريضاً آخر
        Prescription::create([
            'clinic_id'         => $this->clinic->id,
            'patient_id'        => $this->otherPatient->id,
            'doctor_id'         => $this->doctor->id,
            'title'             => 'روشتة مريض آخر',
            'prescription_date' => '2026-09-20',
            'file_path'         => 'prescriptions/test3.pdf',
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/prescriptions');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count'   => 2,
            ]);

        $data = $response->json('data');
        $this->assertCount(2, $data);
        $this->assertEquals('روشتة متابعة واستشارة', $data[0]['title']);
    }

    /**
     * 5. البحث في الروشتات
     */
    public function test_patient_can_search_prescriptions(): void
    {
        Prescription::create([
            'clinic_id'         => $this->clinic->id,
            'patient_id'        => $this->patient->id,
            'doctor_id'         => $this->doctor->id,
            'title'             => 'روشتة كشف عظام',
            'notes'             => 'راحة تامة لمدة أسبوع',
            'prescription_date' => '2026-09-01',
            'file_path'         => 'prescriptions/test1.pdf',
        ]);

        Prescription::create([
            'clinic_id'         => $this->clinic->id,
            'patient_id'        => $this->patient->id,
            'doctor_id'         => $this->doctor->id,
            'title'             => 'روشتة باطنة وجهاز هضمي',
            'notes'             => 'أقراص قبل الأكل',
            'prescription_date' => '2026-09-10',
            'file_path'         => 'prescriptions/test2.pdf',
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/prescriptions?search=عظام');

        $response->assertStatus(200)
            ->assertJson([
                'count' => 1,
            ]);
        $this->assertEquals('روشتة كشف عظام', $response->json('data.0.title'));
    }

    /**
     * 6. عرض تفاصيل روشتة محددة
     */
    public function test_patient_can_view_specific_prescription(): void
    {
        $prescription = Prescription::create([
            'clinic_id'         => $this->clinic->id,
            'patient_id'        => $this->patient->id,
            'doctor_id'         => $this->doctor->id,
            'title'             => 'روشتة مفصل الركبة',
            'notes'             => 'مراجعة بعد شهر',
            'prescription_date' => '2026-09-01',
            'file_path'         => 'prescriptions/knee.pdf',
            'file_name'         => 'knee.pdf',
            'file_type'         => 'pdf',
            'file_size'         => 102400,
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/patient/prescriptions/{$prescription->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'id'        => $prescription->id,
                    'title'     => 'روشتة مفصل الركبة',
                    'doctor_id' => $this->doctor->id,
                    'doctor'    => [
                        'id'   => $this->doctor->id,
                        'name' => $this->doctor->name,
                    ],
                ],
            ]);
    }

    /**
     * 7. منع المريض من فتح روشتة تخص مريضاً آخر
     */
    public function test_patient_cannot_view_another_patient_prescription(): void
    {
        $prescription = Prescription::create([
            'clinic_id'         => $this->clinic->id,
            'patient_id'        => $this->otherPatient->id,
            'doctor_id'         => $this->doctor->id,
            'title'             => 'روشتة خاصة',
            'file_path'         => 'prescriptions/private.pdf',
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/patient/prescriptions/{$prescription->id}");

        $response->assertStatus(403);
    }

    /**
     * 8. تنزيل وتحميل ملف الروشتة
     */
    public function test_patient_can_download_prescription_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('prescriptions/rx.pdf', 'PDF-CONTENT');

        $prescription = Prescription::create([
            'clinic_id'         => $this->clinic->id,
            'patient_id'        => $this->patient->id,
            'doctor_id'         => $this->doctor->id,
            'title'             => 'روشتة قابلة للتحميل',
            'file_path'         => 'prescriptions/rx.pdf',
            'file_name'         => 'rx.pdf',
            'file_type'         => 'pdf',
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->get("/api/v1/patient/prescriptions/{$prescription->id}/download");

        $response->assertStatus(200);
        $this->assertEquals('attachment; filename=rx.pdf', $response->headers->get('content-disposition'));
    }

    /**
     * 9. حذف الروشتة
     */
    public function test_patient_can_delete_their_prescription(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('prescriptions/to_delete.pdf', 'DUMMY');

        $prescription = Prescription::create([
            'clinic_id'         => $this->clinic->id,
            'patient_id'        => $this->patient->id,
            'doctor_id'         => null,
            'title'             => 'روشتة مؤقتة للحذف',
            'file_path'         => 'prescriptions/to_delete.pdf',
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/patient/prescriptions/{$prescription->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم حذف الروشتة الطبية بنجاح.',
            ]);

        $this->assertDatabaseMissing('prescriptions', ['id' => $prescription->id]);
        $this->assertDatabaseHas('medical_document_audits', [
            'document_type' => 'prescription',
            'document_id' => $prescription->id,
            'action' => 'delete_requested',
        ]);
        $this->assertDatabaseHas('medical_document_audits', [
            'document_type' => 'prescription',
            'document_id' => $prescription->id,
            'action' => 'deleted',
        ]);
        Storage::disk('local')->assertMissing('prescriptions/to_delete.pdf');
    }
}
