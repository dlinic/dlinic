<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Patient\Models\LabReport;
use Modules\Patient\Models\Prescription;
use Tests\TestCase;

class EmrPrescriptionsAndRefillsSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;

    protected Clinic $clinicB;

    protected ClinicStaff $doctorA;

    protected ClinicStaff $doctorB;

    protected ClinicStaff $staffWithPatientsA;

    protected ClinicStaff $receptionA;

    protected ClinicStaff $staffWithoutPatientsA;

    protected Patient $patientA1;

    protected Patient $patientA2;

    protected Patient $patientB1;

    protected Prescription $prescriptionA1;

    protected Prescription $prescriptionA2;

    protected LabReport $labReportA1;

    protected LabReport $labReportA2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Patient/database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Clinic/database/migrations/tenant']);

        Storage::fake('public');

        $specialty = Specialty::firstOrCreate(
            ['name' => 'الباطنة العامة'],
            ['slug' => 'internal-medicine']
        );

        // Clinic A
        $this->clinicA = Clinic::create([
            'name' => 'عيادة الشفاء',
            'doctor_name' => 'د. حسام الدين',
            'doctor_phone' => '01011112222',
            'primary_color' => '#0284c7',
            'specialty_id' => $specialty->id,
            'status' => 'active',
        ]);

        // Clinic B
        $this->clinicB = Clinic::create([
            'name' => 'عيادة النور',
            'doctor_name' => 'د. طارق السعيد',
            'doctor_phone' => '01033334444',
            'primary_color' => '#10b981',
            'specialty_id' => $specialty->id,
            'status' => 'active',
        ]);

        // Doctors
        $roleDoctorA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب',
            'slug' => 'doctor-a',
            'is_system' => true,
        ]);
        $this->doctorA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleDoctorA->id,
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'name' => 'د. حسام الدين',
            'email' => 'dr_hossam@clinic-a.test',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $roleDoctorB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب',
            'slug' => 'doctor-b',
            'is_system' => true,
        ]);
        $this->doctorB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'role_id' => $roleDoctorB->id,
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'name' => 'د. طارق السعيد',
            'email' => 'dr_tarek@clinic-b.test',
            'phone' => '01033334444',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        // Permissions
        $permViewPatients = Permission::firstOrCreate([
            'key' => 'view_patients',
            'name' => 'عرض سجلات المرضى',
            'is_active' => true,
        ]);
        $permManagePatients = Permission::firstOrCreate([
            'key' => 'manage_patients',
            'name' => 'إدارة سجلات المرضى والروشتات',
            'is_active' => true,
        ]);

        // Staff with permissions
        $roleStaffWithPatients = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'مساعد طبي',
            'is_system' => false,
        ]);
        // The nurse also opens medical records (a permission of its own).
        $permMedicalRecords = Permission::firstOrCreate(
            ['key' => 'view_medical_records'],
            ['name' => 'عرض الملف الطبي للمرضى', 'is_active' => true]
        );
        $roleStaffWithPatients->permissions()->attach([$permViewPatients->id, $permManagePatients->id, $permMedicalRecords->id]);

        // Reception: the patient directory and bookings, but not the medical record.
        $permManageAppointments = Permission::firstOrCreate(
            ['key' => 'manage_appointments'],
            ['name' => 'إدارة المواعيد والحجوزات', 'is_active' => true]
        );
        $roleReception = Role::create(['clinic_id' => $this->clinicA->id, 'name' => 'استقبال', 'is_system' => false]);
        $roleReception->permissions()->attach([$permViewPatients->id, $permManageAppointments->id]);
        $this->receptionA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleReception->id,
            'staff_type' => 'secretary',
            'name' => 'موظف الاستقبال',
            'email' => 'reception@clinic-a.test',
            'phone' => '01055553333',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $this->staffWithPatientsA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleStaffWithPatients->id,
            'staff_type' => 'nurse',
            'name' => 'ممرضة العيادة',
            'email' => 'nurse@clinic-a.test',
            'phone' => '01055551111',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        // Staff without permissions (e.g. Accountant/Cleaner)
        $roleStaffWithoutPatients = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'محاسب',
            'is_system' => false,
        ]);
        $this->staffWithoutPatientsA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleStaffWithoutPatients->id,
            'staff_type' => 'secretary',
            'name' => 'محاسب غير مصرح',
            'email' => 'accountant@clinic-a.test',
            'phone' => '01055552222',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        // Patients
        $this->patientA1 = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'أحمد سمير',
            'phone' => '01111111111',
            'is_active' => true,
        ]);
        $this->patientA2 = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'محمود كمال',
            'phone' => '01122222222',
            'is_active' => true,
        ]);
        $this->patientB1 = Patient::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'سعيد عثمان',
            'phone' => '01133333333',
            'is_active' => true,
        ]);

        // Prescriptions
        Storage::disk('public')->put('prescriptions/rx1.pdf', 'PRESCRIPTION-1-CONTENT');
        Storage::disk('public')->put('prescriptions/rx2.pdf', 'PRESCRIPTION-2-CONTENT');

        $this->prescriptionA1 = Prescription::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA1->id,
            'doctor_id' => $this->doctorA->id,
            'title' => 'روشتة علاج ضغط الدم',
            'prescription_date' => now()->toDateString(),
            'file_path' => 'prescriptions/rx1.pdf',
            'file_name' => 'rx1.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
        ]);

        $this->prescriptionA2 = Prescription::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA2->id,
            'doctor_id' => $this->doctorA->id,
            'title' => 'روشتة علاج السكري',
            'prescription_date' => now()->toDateString(),
            'file_path' => 'prescriptions/rx2.pdf',
            'file_name' => 'rx2.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
        ]);

        // Lab Reports
        Storage::disk('public')->put('lab_reports/lab1.pdf', 'LAB-1-CONTENT');
        Storage::disk('public')->put('lab_reports/lab2.pdf', 'LAB-2-CONTENT');

        $this->labReportA1 = LabReport::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA1->id,
            'doctor_id' => $this->doctorA->id,
            'title' => 'تحليل وظائف كبد',
            'lab_name' => 'معمل البرج',
            'report_date' => now()->toDateString(),
            'status' => 'طبيعي',
            'file_path' => 'lab_reports/lab1.pdf',
            'file_name' => 'lab1.pdf',
            'file_type' => 'pdf',
            'file_size' => 2048,
        ]);

        $this->labReportA2 = LabReport::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA2->id,
            'doctor_id' => $this->doctorA->id,
            'title' => 'تحليل وظائف كلى',
            'lab_name' => 'معمل المختبر',
            'report_date' => now()->toDateString(),
            'status' => 'طبيعي',
            'file_path' => 'lab_reports/lab2.pdf',
            'file_name' => 'lab2.pdf',
            'file_type' => 'pdf',
            'file_size' => 2048,
        ]);
    }

    /**
     * Test 1: Patient A1 cannot view Patient A2's prescription (IDOR rejection).
     */
    public function test_patient_a1_cannot_view_patient_a2_prescription(): void
    {
        $token = $this->patientA1->createToken('patient-token', ['clinic_id:'.$this->clinicA->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->getJson("/api/v1/patient/prescriptions/{$this->prescriptionA2->id}");

        $response->assertStatus(403);
    }

    /**
     * Test 2: Patient A1 cannot download Patient A2's prescription (IDOR rejection).
     */
    public function test_patient_a1_cannot_download_patient_a2_prescription(): void
    {
        $token = $this->patientA1->createToken('patient-token', ['clinic_id:'.$this->clinicA->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get("/api/v1/patient/prescriptions/{$this->prescriptionA2->id}/download");

        $response->assertStatus(403);
    }

    /**
     * Test 3: Patient A1 cannot delete Patient A2's prescription (IDOR rejection).
     */
    public function test_patient_a1_cannot_delete_patient_a2_prescription(): void
    {
        $token = $this->patientA1->createToken('patient-token', ['clinic_id:'.$this->clinicA->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->deleteJson("/api/v1/patient/prescriptions/{$this->prescriptionA2->id}");

        $response->assertStatus(403);
        $this->assertDatabaseHas('prescriptions', ['id' => $this->prescriptionA2->id]);
    }

    /**
     * Test 4: Patient A1 cannot view Patient A2's lab report (IDOR rejection).
     */
    public function test_patient_a1_cannot_view_patient_a2_lab_report(): void
    {
        $token = $this->patientA1->createToken('patient-token', ['clinic_id:'.$this->clinicA->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->getJson("/api/v1/patient/lab-reports/{$this->labReportA2->id}");

        $response->assertStatus(403);
    }

    /**
     * Test 5: Patient A1 cannot download Patient A2's lab report (IDOR rejection).
     */
    public function test_patient_a1_cannot_download_patient_a2_lab_report(): void
    {
        $token = $this->patientA1->createToken('patient-token', ['clinic_id:'.$this->clinicA->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get("/api/v1/patient/lab-reports/{$this->labReportA2->id}/download");

        $response->assertStatus(403);
    }

    public function test_same_clinic_doctor_is_limited_to_own_issued_records(): void
    {
        $peerDoctor = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $this->doctorA->role_id,
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'name' => 'د. زميل العيادة',
            'email' => 'same-clinic-peer-doctor@test.local',
            'phone' => '01017770001',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $peerPrescription = Prescription::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA1->id,
            'doctor_id' => $peerDoctor->id,
            'source' => 'doctor_issued',
            'title' => 'روشتة خاصة بالطبيب الزميل',
            'prescription_date' => now()->toDateString(),
            'file_path' => 'prescriptions/peer-doctor.pdf',
            'file_name' => 'peer-doctor.pdf',
            'file_type' => 'pdf',
            'file_size' => 20,
        ]);
        $peerLabReport = LabReport::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA1->id,
            'doctor_id' => $peerDoctor->id,
            'source' => 'doctor_issued',
            'title' => 'تحليل خاص بالطبيب الزميل',
            'lab_name' => 'معمل الاختبار',
            'report_date' => now()->toDateString(),
            'status' => 'جاهز',
            'file_path' => 'lab_reports/peer-doctor.pdf',
            'file_name' => 'peer-doctor.pdf',
            'file_type' => 'pdf',
            'file_size' => 20,
        ]);

        Storage::fake('local');
        Storage::disk('local')->put($peerPrescription->file_path, 'PRIVATE-PRESCRIPTION');
        Storage::disk('local')->put($peerLabReport->file_path, 'PRIVATE-LAB-REPORT');

        $token = $this->doctorA->createToken('doctor-token', ['clinic_id:'.$this->clinicA->id])->plainTextToken;
        $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->getJson("/api/v1/patient/prescriptions/{$peerPrescription->id}")
            ->assertForbidden();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get("/api/v1/patient/prescriptions/{$peerPrescription->id}/download")
            ->assertForbidden();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->deleteJson("/api/v1/patient/prescriptions/{$peerPrescription->id}")
            ->assertForbidden();
        $this->assertDatabaseHas('prescriptions', ['id' => $peerPrescription->id]);
        Storage::disk('local')->assertExists($peerPrescription->file_path);
        Storage::disk('local')->assertExists($peerLabReport->file_path);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->getJson("/api/v1/patient/lab-reports/{$peerLabReport->id}")
            ->assertForbidden();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get("/api/v1/patient/lab-reports/{$peerLabReport->id}/download")
            ->assertForbidden();

        $prescriptions = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->getJson('/api/v1/patient/prescriptions?patient_id='.$this->patientA1->id)
            ->assertOk()
            ->json();
        $prescriptionIds = collect(data_get($prescriptions, 'data', []))->pluck('id')->all();
        $this->assertNotContains($peerPrescription->id, $prescriptionIds);

        $labReports = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->getJson('/api/v1/patient/lab-reports?patient_id='.$this->patientA1->id)
            ->assertOk()
            ->json();
        $labReportIds = collect(data_get($labReports, 'data', []))->pluck('id')->all();
        $this->assertNotContains($peerLabReport->id, $labReportIds);

        $issuerToken = $peerDoctor->createToken('doctor-token', ['clinic_id:'.$this->clinicA->id])->plainTextToken;
        auth()->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$issuerToken}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get("/api/v1/patient/prescriptions/{$peerPrescription->id}/download")
            ->assertOk();

        auth()->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$issuerToken}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->getJson("/api/v1/patient/prescriptions/{$peerPrescription->id}")
            ->assertOk()
            ->assertJsonMissingPath('data.file_path');

        auth()->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$issuerToken}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->getJson("/api/v1/patient/lab-reports/{$peerLabReport->id}")
            ->assertOk()
            ->assertJsonMissingPath('data.file_path');

        auth()->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$issuerToken}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get("/api/v1/patient/lab-reports/{$peerLabReport->id}/download")
            ->assertOk();
    }

    /**
     * Test 6: Cross-clinic staff isolation - Doctor B cannot view or download Clinic A's prescription.
     */
    public function test_cross_clinic_staff_cannot_view_or_download_foreign_prescription(): void
    {
        $token = $this->doctorB->createToken('doctor-token', ['clinic_id:'.$this->clinicB->id])->plainTextToken;

        // View
        $viewResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicB->id)
            ->getJson("/api/v1/patient/prescriptions/{$this->prescriptionA1->id}");

        $this->assertTrue(in_array($viewResponse->status(), [403, 404], true));

        // Download
        $downloadResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicB->id)
            ->get("/api/v1/patient/prescriptions/{$this->prescriptionA1->id}/download");

        $this->assertTrue(in_array($downloadResponse->status(), [403, 404], true));
    }

    /**
     * Test 7: Cross-clinic staff isolation - Doctor B cannot view or download Clinic A's lab report.
     */
    public function test_cross_clinic_staff_cannot_view_or_download_foreign_lab_report(): void
    {
        $token = $this->doctorB->createToken('doctor-token', ['clinic_id:'.$this->clinicB->id])->plainTextToken;

        // View
        $viewResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicB->id)
            ->getJson("/api/v1/patient/lab-reports/{$this->labReportA1->id}");

        $this->assertTrue(in_array($viewResponse->status(), [403, 404], true));

        // Download
        $downloadResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicB->id)
            ->get("/api/v1/patient/lab-reports/{$this->labReportA1->id}/download");

        $this->assertTrue(in_array($downloadResponse->status(), [403, 404], true));
    }

    /**
     * Test 8: Cross-clinic doctor isolation - Doctor A cannot view Patient B's EMR.
     */
    public function test_cross_clinic_doctor_cannot_view_foreign_patient_emr(): void
    {
        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
            ])
            ->getJson("/mobile/doctor-admin/patients/{$this->patientB1->id}/emr/quick");

        $response->assertStatus(404);
        $response->assertJsonPath('success', false);
    }

    /**
     * Test 9: Staff without permissions cannot open the patient EMR.
     */
    public function test_staff_without_permissions_cannot_access_emr(): void
    {
        $emrResponse = $this->actingAs($this->staffWithoutPatientsA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_staff_id' => $this->staffWithoutPatientsA->id,
            ])
            ->getJson("/mobile/doctor-admin/patients/{$this->patientA1->id}/emr/quick");

        $emrResponse->assertStatus(403);
    }

    /**
     * Reception sees the patient directory and bookings but not the medical record;
     * the nurse, whose role has the medical-records permission, opens it.
     */
    public function test_reception_cannot_open_the_medical_record_but_the_nurse_can(): void
    {
        $session = fn (ClinicStaff $staff) => ['active_clinic_id' => $this->clinicA->id, 'active_staff_id' => $staff->id];

        $this->actingAs($this->receptionA, 'staff')->withSession($session($this->receptionA))
            ->getJson("/mobile/doctor-admin/patients/{$this->patientA1->id}/emr/quick")
            ->assertStatus(403);
        $this->actingAs($this->receptionA, 'staff')->withSession($session($this->receptionA))
            ->get("/mobile/doctor-admin/patients/{$this->patientA1->id}/emr")
            ->assertStatus(403);
        $this->actingAs($this->receptionA, 'staff')->withSession($session($this->receptionA))
            ->get('/mobile/doctor-admin/lab-reports')
            ->assertStatus(403);
        // The directory itself stays open to reception.
        $this->actingAs($this->receptionA, 'staff')->withSession($session($this->receptionA))
            ->getJson("/mobile/doctor-admin/patients/{$this->patientA1->id}")
            ->assertOk();

        $this->actingAs($this->staffWithPatientsA, 'staff')->withSession($session($this->staffWithPatientsA))
            ->getJson("/mobile/doctor-admin/patients/{$this->patientA1->id}/emr/quick")
            ->assertOk();
    }

    /**
     * Medical notes are encrypted in the database, read back as written, and rows
     * from before encryption still read and get encrypted by the data migration.
     */
    public function test_medical_text_is_encrypted_at_rest(): void
    {
        $db = \Illuminate\Support\Facades\DB::connection($this->prescriptionA1->getConnectionName());

        $this->prescriptionA1->update(['notes' => 'حساسية من البنسلين']);
        $this->patientA1->update(['notes' => ['allergies' => ['بنسلين'], 'blood_type' => 'A+']]);

        $rawRx = (string) $db->table('prescriptions')->where('id', $this->prescriptionA1->id)->value('notes');
        $rawPatient = (string) $db->table('patients')->where('id', $this->patientA1->id)->value('notes');
        $this->assertStringNotContainsString('بنسلين', $rawRx);
        $this->assertStringNotContainsString('بنسلين', $rawPatient);
        $this->assertStringNotContainsString('A+', $rawPatient);

        $this->assertSame('حساسية من البنسلين', $this->prescriptionA1->fresh()->notes);
        $this->assertSame(['بنسلين'], $this->patientA1->fresh()->notes['allergies']);

        // A row written before encryption: still readable, then encrypted by the migration.
        $db->table('prescriptions')->where('id', $this->prescriptionA2->id)->update(['notes' => 'ملاحظة قديمة']);
        $db->table('patients')->where('id', $this->patientA2->id)->update(['notes' => json_encode(['blood_type' => 'O-'])]);
        $this->assertSame('ملاحظة قديمة', $this->prescriptionA2->fresh()->notes);
        $this->assertSame('O-', $this->patientA2->fresh()->notes['blood_type']);

        $migration = require base_path('Modules/Patient/database/migrations/tenant/2026_12_15_000002_encrypt_medical_text_at_rest.php');
        $migration->up();
        $migration->up(); // a second run leaves encrypted rows alone

        $this->assertStringNotContainsString('قديمة', (string) $db->table('prescriptions')->where('id', $this->prescriptionA2->id)->value('notes'));
        $this->assertSame('ملاحظة قديمة', $this->prescriptionA2->fresh()->notes);
        $this->assertSame('O-', $this->patientA2->fresh()->notes['blood_type']);
        $this->assertSame('حساسية من البنسلين', $this->prescriptionA1->fresh()->notes);
    }

    /**
     * A clinic-written prescription downloads as a real PDF built from its data.
     */
    public function test_clinic_written_prescription_downloads_as_pdf(): void
    {
        $this->prescriptionA1->update([
            'source' => 'doctor_issued',
            'notes' => json_encode([
                'general_notes' => 'راحة تامة',
                'medications' => [['name' => 'باراسيتامول', 'dose' => '500 مجم', 'frequency' => '3 مرات', 'duration' => '5 أيام']],
            ], JSON_UNESCAPED_UNICODE),
        ]);

        $token = $this->patientA1->createToken('patient-token', ['clinic_id:'.$this->clinicA->id])->plainTextToken;
        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get("/api/v1/patient/prescriptions/{$this->prescriptionA1->id}/download");

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString("Prescription-RX-{$this->prescriptionA1->id}.pdf", (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $response->streamedContent());
    }

    /**
     * Opening the medical record and downloading a file leave a row in medical_access_logs
     * with the actor, patient and address; a refused request leaves none.
     */
    public function test_opening_and_downloading_medical_data_is_logged(): void
    {
        $logs = fn () => \Illuminate\Support\Facades\DB::table('medical_access_logs');
        $session = ['active_clinic_id' => $this->clinicA->id, 'active_staff_id' => $this->receptionA->id];

        $this->actingAs($this->receptionA, 'staff')->withSession($session)
            ->getJson("/mobile/doctor-admin/patients/{$this->patientA1->id}/emr/quick")
            ->assertStatus(403);
        $this->assertSame(0, $logs()->count());

        $session['active_staff_id'] = $this->staffWithPatientsA->id;
        $this->actingAs($this->staffWithPatientsA, 'staff')->withSession($session)
            ->withServerVariables(['REMOTE_ADDR' => '10.1.2.3'])
            ->getJson("/mobile/doctor-admin/patients/{$this->patientA1->id}/emr/quick")
            ->assertOk();

        $row = $logs()->first();
        $this->assertSame('view', $row->action);
        $this->assertSame('emr', $row->subject_type);
        $this->assertSame('staff', $row->actor_type);
        $this->assertSame($this->staffWithPatientsA->id, (int) $row->actor_id);
        $this->assertSame($this->patientA1->id, (int) $row->patient_id);
        $this->assertSame($this->clinicA->id, (int) $row->clinic_id);
        $this->assertSame('10.1.2.3', $row->ip_address);

        $token = $this->patientA1->createToken("patient-token", ["clinic_id:".$this->clinicA->id])->plainTextToken;
        $this->withHeader("Authorization", "Bearer {$token}")
            ->withHeader("X-Clinic-ID", (string) $this->clinicA->id)
            ->get("/api/v1/patient/prescriptions/{$this->prescriptionA1->id}/download")
            ->assertOk();

        $row = $logs()->orderByDesc("id")->first();
        $this->assertSame("download", $row->action);
        $this->assertSame("prescription", $row->subject_type);
        $this->assertSame($this->prescriptionA1->id, (int) $row->subject_id);
        $this->assertSame("patient", $row->actor_type);
        $this->assertSame($this->patientA1->id, (int) $row->patient_id);
        $this->assertSame(2, $logs()->count());
    }

    /**
     * Test 12: Disallowed executable files are rejected during prescription/lab report upload.
     */
    public function test_disallowed_executable_files_are_rejected(): void
    {
        $token = $this->patientA1->createToken('patient-token', ['clinic_id:'.$this->clinicA->id])->plainTextToken;

        // 1. Prescription upload with .php file
        $maliciousPhpFile = UploadedFile::fake()->create('exploit.php', 100, 'application/x-php');
        $rxResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->postJson('/api/v1/patient/prescriptions', [
                'file' => $maliciousPhpFile,
                'title' => 'روشتة خبيثة',
            ]);

        $rxResponse->assertStatus(422);

        // 2. Lab Report upload with .exe file
        $maliciousExeFile = UploadedFile::fake()->create('trojan.exe', 100, 'application/x-msdownload');
        $labResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->postJson('/api/v1/patient/lab-reports', [
                'file' => $maliciousExeFile,
                'title' => 'تحليل خبيث',
            ]);

        $labResponse->assertStatus(422);
    }
}
