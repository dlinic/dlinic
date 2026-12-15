<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffPatientManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;

    protected Clinic $clinic2;

    protected Branch $branch1;

    protected Branch $branch2;

    protected ClinicStaff $doctor;

    protected ClinicStaff $nurseViewOnly;

    protected ClinicStaff $secretaryManage;

    protected ClinicStaff $staffNoPerms;

    protected Patient $patient1;

    protected Patient $patient2;

    protected Patient $otherClinicPatient;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'طب وجراحة العيون',
            'is_active' => true,
        ]);

        // Clinic 1
        $this->clinic1 = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'مركز النور للعيون',
            'doctor_name' => 'د. خالد عبد الرحمن',
            'doctor_phone' => '01001112223',
            'primary_color' => '#0284c7',
            'slug' => 'al-nour-eye',
            'status' => 'active',
        ]);

        // Clinic 2
        $this->clinic2 = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الأمل التخصصية',
            'doctor_name' => 'د. سارة فؤاد',
            'doctor_phone' => '01009998887',
            'primary_color' => '#10b981',
            'slug' => 'al-amal-clinic',
            'status' => 'active',
        ]);

        // Branches
        $this->branch1 = Branch::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'فرع مدينة نصر',
            'address' => 'شارع عباس العقاد، القاهرة',
            'phone' => '0222700000',
            'is_active' => true,
        ]);

        $this->branch2 = Branch::create([
            'clinic_id' => $this->clinic2->id,
            'name' => 'فرع المعادي',
            'address' => 'شارع النصر، المعادي',
            'phone' => '0225100000',
            'is_active' => true,
        ]);

        // Permissions in DB
        $viewPerm = Permission::firstOrCreate(
            ['key' => 'view_patients'],
            [
                'name' => 'عرض بيانات المرضى والملفات الطبية',
                'description' => 'الاطلاع على سجلات المرضى والبيانات الشخصية وتاريخ الزيارات الطبية.',
                'is_active' => true,
            ]
        );

        $managePerm = Permission::firstOrCreate(
            ['key' => 'manage_patients'],
            [
                'name' => 'إدارة وتحديث بيانات المرضى',
                'description' => 'تحديث بيانات التواصل والملاحظات التشغيلية لمرضى العيادة.',
                'is_active' => true,
            ]
        );

        // Roles
        $doctorRole = Role::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'طبيب',
            'is_default' => true,
        ]);

        $nurseRole = Role::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'تمريض متابعة',
            'is_default' => false,
        ]);
        $nurseRole->permissions()->attach($viewPerm->id);

        $secretaryRole = Role::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'سكرتارية واستقبال',
            'is_default' => false,
        ]);
        $secretaryRole->permissions()->attach([$viewPerm->id, $managePerm->id]);

        $restrictedRole = Role::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'موظف أرشيف مقيد',
            'is_default' => false,
        ]);

        // Staff
        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic1->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. خالد عبد الرحمن',
            'phone' => '01001112223',
            'email' => 'doctor@nour.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $this->nurseViewOnly = ClinicStaff::create([
            'clinic_id' => $this->clinic1->id,
            'role_id' => $nurseRole->id,
            'staff_type' => 'nurse',
            'name' => 'ممرضة فاطمة محمود',
            'phone' => '01011112222',
            'email' => 'fatma@nour.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $this->secretaryManage = ClinicStaff::create([
            'clinic_id' => $this->clinic1->id,
            'role_id' => $secretaryRole->id,
            'staff_type' => 'secretary',
            'name' => 'أحمد إبراهيم (استقبال)',
            'phone' => '01022223333',
            'email' => 'ahmed@nour.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $this->staffNoPerms = ClinicStaff::create([
            'clinic_id' => $this->clinic1->id,
            'role_id' => $restrictedRole->id,
            'staff_type' => 'nurse',
            'name' => 'عمر ياسر',
            'phone' => '01033334444',
            'email' => 'omar@nour.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        // Patients in Clinic 1
        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'محمود مصطفى السيد',
            'phone' => '01055556666',
            'email' => 'mahmoud@example.com',
            'notes' => 'مريض يعاني من حساسية موسمية في العين',
            'phone_verified_at' => now(),
        ]);

        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'مريم طارق الشامي',
            'phone' => '01077778888',
            'email' => 'mariam@example.com',
            'notes' => 'تفضل المواعيد الصباحية دائماً',
            'phone_verified_at' => now(),
        ]);

        Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient2->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
        ]);

        // Patient in Clinic 2 (Multi-tenancy check)
        $this->otherClinicPatient = Patient::create([
            'clinic_id' => $this->clinic2->id,
            'name' => 'كريم عصام الدين',
            'phone' => '01099990000',
            'email' => 'karim@example.com',
            'notes' => 'مريض خاص بعيادة الأمل',
            'phone_verified_at' => now(),
        ]);

        // Create appointments for Patient 1 in Clinic 1
        Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => Carbon::yesterday()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'completed',
            'notes' => 'فحص قاع العين الأول',
        ]);

        Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'notes' => 'مراجعة قياس النظر',
        ]);
    }

    /** @test */
    public function doctor_can_list_and_search_clinic_patients()
    {
        $token = $this->doctor->createToken('doc_token', ['guard:staff'])->plainTextToken;

        // 1. List all patients of clinic 1
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/staff/patients');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data.patients')
            ->assertJsonPath('data.pagination.total', 2);

        // 2. Search by name
        $searchNameResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/staff/patients?search=مريم');

        $searchNameResponse->assertStatus(200)
            ->assertJsonCount(1, 'data.patients')
            ->assertJsonPath('data.patients.0.name', 'مريم طارق الشامي');

        // 3. Search by phone
        $searchPhoneResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/staff/patients?search=01055556666');

        $searchPhoneResponse->assertStatus(200)
            ->assertJsonCount(1, 'data.patients')
            ->assertJsonPath('data.patients.0.phone', '01055556666')
            ->assertJsonPath('data.patients.0.total_appointments', 2)
            ->assertJsonPath('data.patients.0.last_appointment.branch_name', 'فرع مدينة نصر');
    }

    /** @test */
    public function doctor_can_view_patient_file_with_statistics_and_history()
    {
        $token = $this->doctor->createToken('doc_token', ['guard:staff'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/staff/patients/{$this->patient1->id}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.patient.id', $this->patient1->id)
            ->assertJsonPath('data.patient.name', 'محمود مصطفى السيد')
            ->assertJsonPath('data.patient.notes', 'مريض يعاني من حساسية موسمية في العين')
            ->assertJsonPath('data.statistics.total_appointments', 2)
            ->assertJsonPath('data.statistics.completed_visits_count', 1)
            ->assertJsonPath('data.statistics.upcoming_appointments_count', 1)
            ->assertJsonCount(2, 'data.appointments')
            ->assertJsonPath('data.appointments.0.doctor.name', 'د. خالد عبد الرحمن')
            ->assertJsonPath('data.appointments.0.branch.name', 'فرع مدينة نصر');
    }

    /** @test */
    public function nurse_with_view_patients_permission_can_view_but_cannot_update()
    {
        $nurseToken = $this->nurseViewOnly->createToken('nurse_token', ['guard:staff'])->plainTextToken;

        // Can list patients
        $listResponse = $this->withHeader('Authorization', 'Bearer '.$nurseToken)
            ->getJson('/api/v1/staff/patients');
        $listResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        // Can view patient file
        $showResponse = $this->withHeader('Authorization', 'Bearer '.$nurseToken)
            ->getJson("/api/v1/staff/patients/{$this->patient1->id}");
        $showResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        // CANNOT update patient contact / notes
        $updateResponse = $this->withHeader('Authorization', 'Bearer '.$nurseToken)
            ->putJson("/api/v1/staff/patients/{$this->patient1->id}", [
                'name' => 'اسم معدل',
                'phone' => '01055556666',
            ]);

        $updateResponse->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'ليس لديك صلاحية لتعديل وإدارة بيانات المرضى.');
    }

    /** @test */
    public function secretary_with_manage_patients_permission_can_update_contact_but_not_the_medical_notes()
    {
        // Patient notes hold medical details (allergies, chronic conditions): a secretary without the
        // medical records permission updates the contact details, the notes stay as they were.
        $this->patient1->forceFill(['notes' => ['allergies' => 'بنسلين']])->save();
        $secToken = $this->secretaryManage->createToken('sec_token', ['guard:staff'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$secToken)
            ->putJson("/api/v1/staff/patients/{$this->patient1->id}", [
                'name' => 'محمود مصطفى السيد المعدل',
                'phone' => '01055559999',
                'email' => 'mahmoud.updated@example.com',
                'notes' => 'تم تحديث الملاحظات التشغيلية: يحتاج نظارة قراءة بعد فحص اليوم.',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'تم تحديث بيانات المريض بنجاح.')
            ->assertJsonPath('data.name', 'محمود مصطفى السيد المعدل')
            ->assertJsonPath('data.phone', '01055559999')
            ->assertJsonPath('data.email', 'mahmoud.updated@example.com')
            ->assertJsonPath('data.notes', null);

        $this->assertDatabaseHas('patients', [
            'id' => $this->patient1->id,
            'name' => 'محمود مصطفى السيد المعدل',
            'phone' => '01055559999',
        ]);
        $this->assertSame(['allergies' => 'بنسلين'], $this->patient1->fresh()->notes);
    }

    /** @test */
    public function staff_without_permissions_is_rejected_with_403()
    {
        $token = $this->staffNoPerms->createToken('no_perm_token', ['guard:staff'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/staff/patients');

        $response->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'ليس لديك صلاحية لعرض بيانات ومتابعة المرضى.');
    }

    /** @test */
    public function patient_token_cannot_access_staff_patients_endpoints()
    {
        $patientToken = $this->patient1->createToken('pat_token', ['guard:patient'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$patientToken)
            ->getJson('/api/v1/staff/patients');

        $response->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'هذا الإجراء متاح لطاقم العيادة فقط.');
    }

    /** @test */
    public function cross_clinic_data_isolation_returns_404_for_patients_from_other_clinics()
    {
        $doctorToken = $this->doctor->createToken('doc_token', ['guard:staff'])->plainTextToken;

        // Doctor of clinic 1 tries to view patient belonging to clinic 2
        $response = $this->withHeader('Authorization', 'Bearer '.$doctorToken)
            ->getJson("/api/v1/staff/patients/{$this->otherClinicPatient->id}");

        $response->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'المريض غير موجود في هذه العيادة.');

        // Doctor of clinic 1 tries to update patient belonging to clinic 2
        $updateResponse = $this->withHeader('Authorization', 'Bearer '.$doctorToken)
            ->putJson("/api/v1/staff/patients/{$this->otherClinicPatient->id}", [
                'name' => 'محاولة اختراق عيادة أخرى',
                'phone' => '01099990000',
            ]);

        $updateResponse->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'المريض غير موجود في هذه العيادة.');
    }

    /** @test */
    public function update_validates_phone_uniqueness_within_clinic()
    {
        $doctorToken = $this->doctor->createToken('doc_token', ['guard:staff'])->plainTextToken;

        // Trying to update patient1 with patient2's phone number
        $response = $this->withHeader('Authorization', 'Bearer '.$doctorToken)
            ->putJson("/api/v1/staff/patients/{$this->patient1->id}", [
                'name' => 'محمود',
                'phone' => $this->patient2->phone, // duplicate
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['phone']);
    }
}
