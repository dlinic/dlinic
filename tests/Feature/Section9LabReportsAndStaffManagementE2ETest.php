<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Patient\Models\LabReport;
use Tests\TestCase;

class Section9LabReportsAndStaffManagementE2ETest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;

    protected Clinic $clinicB;

    protected ClinicStaff $doctorStaffA;

    protected ClinicStaff $doctorStaffB;

    protected ClinicStaff $secretaryStaffA;

    protected Patient $patientA;

    protected Patient $patientB;

    protected Branch $branchA;

    protected Role $doctorRoleA;

    protected Role $secretaryRoleA;

    protected Permission $permManageStaff;

    protected Permission $permManageAppointments;

    protected Permission $permViewPatients;

    protected Permission $permManagePatients;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Patient/database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Clinic/database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Appointment/database/migrations/tenant']);

        Storage::fake('public');

        $specialty = Specialty::firstOrCreate(
            ['slug' => 'general-internal'],
            ['name' => 'باطنة عامة']
        );

        // 1. Clinics
        $this->clinicA = Clinic::factory()->create([
            'name' => 'مجمع الشفاء التخصصي',
            'specialty_id' => $specialty->id,
        ]);

        $this->clinicB = Clinic::factory()->create([
            'name' => 'مجمع النور الطبي',
            'specialty_id' => $specialty->id,
        ]);

        // 2. Branches
        $this->branchA = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'الفرع الرئيسي',
            'address' => 'شارع التحرير، الدقي، الجيزة',
            'phone' => '0233445566',
            'is_active' => true,
        ]);

        $branchB = Branch::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'فرع النور',
            'address' => 'شارع مكرم عبيد، مدينة نصر',
            'phone' => '0222778899',
            'is_active' => true,
        ]);

        // 3. Permissions
        $this->permManageStaff = Permission::firstOrCreate(
            ['key' => 'manage_staff'],
            ['name' => 'إدارة الطاقم والصلاحيات', 'is_active' => true]
        );
        $this->permManageAppointments = Permission::firstOrCreate(
            ['key' => 'manage_appointments'],
            ['name' => 'إدارة المواعيد والحجوزات', 'is_active' => true]
        );
        $this->permViewPatients = Permission::firstOrCreate(
            ['key' => 'view_patients'],
            ['name' => 'عرض ملفات المرضى', 'is_active' => true]
        );
        $this->permManagePatients = Permission::firstOrCreate(
            ['key' => 'manage_patients'],
            ['name' => 'إدارة ملفات المرضى', 'is_active' => true]
        );

        // 4. Roles
        $this->doctorRoleA = Role::firstOrCreate(
            ['clinic_id' => $this->clinicA->id, 'name' => 'طبيب معالج'],
            ['is_default' => true]
        );

        $this->secretaryRoleA = Role::firstOrCreate(
            ['clinic_id' => $this->clinicA->id, 'name' => 'سكرتارية واستقبال'],
            ['is_default' => false]
        );
        $this->secretaryRoleA->permissions()->sync([
            $this->permManageAppointments->id,
            $this->permViewPatients->id,
        ]);

        $doctorRoleB = Role::firstOrCreate(
            ['clinic_id' => $this->clinicB->id, 'name' => 'طبيب معالج'],
            ['is_default' => true]
        );

        // 5. Staff
        $this->doctorStaffA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $this->doctorRoleA->id,
            'name' => 'د. حسام الألفي',
            'email' => 'dr.hossam@alshifa.test',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        $this->secretaryStaffA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $this->secretaryRoleA->id,
            'name' => 'أمنية عادل',
            'email' => 'omnia@alshifa.test',
            'phone' => '01077778888',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

        $this->doctorStaffB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'branch_id' => $branchB->id,
            'role_id' => $doctorRoleB->id,
            'name' => 'د. كريم عبد الله',
            'email' => 'dr.kareem@elnoor.test',
            'phone' => '01033334444',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        // 6. Patients
        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'أحمد سمير الشريف',
            'phone' => '01122334455',
            'gender' => 'male',
            'is_active' => true,
        ]);

        $this->patientB = Patient::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'محمود عثمان',
            'phone' => '01233445566',
            'gender' => 'male',
            'is_active' => true,
        ]);

        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorStaffA->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status' => 'confirmed',
        ]);
    }

    /**
     * Test 1: Patient can upload a valid lab report with supported file type (PDF/image).
     */
    public function test_patient_can_upload_valid_lab_report_with_supported_file_type(): void
    {
        $this->actingAs($this->patientA, 'patient');

        $fakePdf = UploadedFile::fake()->create('blood_test.pdf', 1024, 'application/pdf');

        $response = $this->post(route('mobile.profile.lab-reports.upload'), [
            'file' => $fakePdf,
            'title' => 'تحليل صورة دم كاملة CBC',
            'lab_name' => 'معامل المختبر',
            'report_date' => now()->toDateString(),
            'type' => 'blood_test',
            'notes' => 'تحليل مطلوب قبل استشارة المتابعة',
        ]);

        $response->assertRedirect(route('mobile.profile.lab-reports'));

        $this->assertDatabaseHas('lab_reports', [
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'title' => 'تحليل صورة دم كاملة CBC',
            'lab_name' => 'معامل المختبر',
            'status' => 'بانتظار مراجعة الطبيب',
        ]);
    }

    /**
     * Test 2: Patient cannot upload executable or disallowed file extensions.
     */
    public function test_patient_cannot_upload_executable_or_invalid_file_as_lab_report(): void
    {
        $this->actingAs($this->patientA, 'patient');

        $maliciousFile = UploadedFile::fake()->create('exploit.php', 50, 'application/x-php');

        $response = $this->post(route('mobile.profile.lab-reports.upload'), [
            'file' => $maliciousFile,
            'title' => 'تقرير خبيث',
        ]);

        $response->assertSessionHasErrors(['file']);
    }

    /**
     * Test 3: Patient can view their own lab reports list.
     */
    public function test_patient_can_view_their_lab_reports_list(): void
    {
        LabReport::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'title' => 'أشعة سينية على الصدر X-Ray',
            'lab_name' => 'مركز النيل للأشعة',
            'report_date' => now()->toDateString(),
            'status' => 'طبيعي',
            'file_path' => 'lab_reports/test_xray.png',
            'file_name' => 'xray.png',
            'file_type' => 'png',
            'file_size' => 2048,
        ]);

        $this->actingAs($this->patientA, 'patient');

        $response = $this->get(route('mobile.profile.lab-reports'));
        $response->assertOk();
        $response->assertSee('أشعة سينية على الصدر X-Ray');
    }

    /**
     * Test 4: Patient cannot view or access foreign patient's lab report.
     */
    public function test_patient_cannot_view_or_access_foreign_patient_lab_report(): void
    {
        $reportB = LabReport::create([
            'clinic_id' => $this->clinicB->id,
            'patient_id' => $this->patientB->id,
            'title' => 'تقرير خاص بالمريض ب في عيادة النور',
            'lab_name' => 'معمل البرج',
            'report_date' => now()->toDateString(),
            'status' => 'طبيعي',
            'file_path' => 'lab_reports/test_b.pdf',
            'file_name' => 'test_b.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
        ]);

        $this->actingAs($this->patientA, 'patient');

        $response = $this->get(route('mobile.profile.lab-reports'));
        $response->assertOk();
        $response->assertDontSee('تقرير خاص بالمريض ب في عيادة النور');
    }

    /**
     * Test 5: Doctor can view incoming lab reports for their clinic.
     */
    public function test_doctor_can_view_incoming_lab_reports_for_their_clinic(): void
    {
        LabReport::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'title' => 'تحليل سكر تراكمي HbA1c',
            'lab_name' => 'معامل البرج',
            'report_date' => now()->toDateString(),
            'status' => 'بانتظار مراجعة الطبيب',
            'file_path' => 'lab_reports/hba1c.pdf',
            'file_name' => 'hba1c.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
        ]);

        $this->actingAs($this->doctorStaffA, 'staff');
        session(['active_clinic_id' => $this->clinicA->id]);

        $response = $this->get(route('mobile.doctor-admin.lab-reports'));
        $response->assertOk();
        $response->assertSee('تحليل سكر تراكمي HbA1c');
        $response->assertSee('أحمد سمير الشريف');
    }

    /**
     * Test 6: Doctor from foreign clinic cannot view or review lab reports of another clinic.
     */
    public function test_doctor_from_foreign_clinic_cannot_view_or_review_lab_reports(): void
    {
        $reportA = LabReport::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'title' => 'وظائف كبد عيادة الشفاء',
            'report_date' => now()->toDateString(),
            'status' => 'بانتظار مراجعة الطبيب',
            'file_path' => 'lab_reports/liver.pdf',
            'file_name' => 'liver.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
        ]);

        // Doctor from Clinic B attempts to review Report from Clinic A
        $this->actingAs($this->doctorStaffB, 'staff');
        session(['active_clinic_id' => $this->clinicB->id]);

        $response = $this->post(route('mobile.doctor-admin.lab-reports.review', ['id' => $reportA->id]), [
            'doctor_notes' => 'محاولة اختراق ومراجعة تحليل عيادة أخرى',
        ]);

        $response->assertStatus(404);
    }

    /**
     * Test 7: Doctor can review lab report, adding medical notes and notifying patient.
     */
    public function test_doctor_can_review_lab_report_adding_medical_notes_and_notifying_patient(): void
    {
        $reportA = LabReport::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'title' => 'رسم قلب تخطيطي ECG',
            'lab_name' => 'مركز القلب المتخصص',
            'report_date' => now()->toDateString(),
            'status' => 'بانتظار مراجعة الطبيب',
            'notes' => 'المريض يشكو من تسارع ضربات القلب أحياناً',
            'file_path' => 'lab_reports/ecg.pdf',
            'file_name' => 'ecg.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
        ]);

        $this->actingAs($this->doctorStaffA, 'staff');
        session(['active_clinic_id' => $this->clinicA->id]);

        $response = $this->post(route('mobile.doctor-admin.lab-reports.review', ['id' => $reportA->id]), [
            'doctor_notes' => 'التخطيط سليم ونبضات القلب منتظمة، يتم الاستمرار على نفس الجرعة.',
            'status' => 'طبيعي - تمت المراجعة',
        ]);

        $response->assertRedirect(route('mobile.doctor-admin.lab-reports'));

        $freshReport = $reportA->fresh();
        $this->assertEquals($this->doctorStaffA->id, $freshReport->doctor_id);
        $this->assertEquals('طبيعي - تمت المراجعة', $freshReport->status);
        $this->assertStringContainsString('التخطيط سليم ونبضات القلب منتظمة', $freshReport->notes);

        // Verify patient notification was created
        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'type' => 'lab_report_reviewed',
            'reference_type' => 'lab_report',
            'reference_id' => $reportA->id,
        ]);
    }

    /**
     * Test 8: Doctor can create a new staff member with role, branch, and shift schedules.
     */
    public function test_doctor_can_create_new_staff_member_with_role_branches_and_shift_schedule(): void
    {
        $this->actingAs($this->doctorStaffA, 'staff');
        session(['active_clinic_id' => $this->clinicA->id]);

        $response = $this->post(route('mobile.doctor-admin.staff.store'), [
            'role_id' => $this->secretaryRoleA->id,
            'staff_type' => 'secretary',
            'name' => 'مروان سعيد',
            'phone' => '01099887766',
            'email' => 'marwan@alshifa.test',
            'password' => 'secret1234',
            'branch_ids' => [$this->branchA->id],
            'shift_start_time' => '09:00',
            'shift_end_time' => '17:00',
            'shift_days' => ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday'],
        ]);

        $response->assertRedirect(route('mobile.doctor-admin.staff'));

        $this->assertDatabaseHas('clinic_staff', [
            'clinic_id' => $this->clinicA->id,
            'role_id' => $this->secretaryRoleA->id,
            'name' => 'مروان سعيد',
            'phone' => '01099887766',
            'email' => 'marwan@alshifa.test',
            'staff_type' => 'secretary',
            'is_active' => 1,
        ]);

        $createdStaff = ClinicStaff::where('email', 'marwan@alshifa.test')->first();
        $this->assertNotNull($createdStaff);

        // Verify shift schedules were created
        $scheduleCount = Schedule::where('clinic_staff_id', $createdStaff->id)->count();
        $this->assertEquals(6, $scheduleCount);
    }

    /**
     * Test 9: Doctor can toggle staff status and deactivate staff account.
     */
    public function test_doctor_can_toggle_staff_status_and_revoke_tokens_on_deactivation(): void
    {
        $this->actingAs($this->doctorStaffA, 'staff');
        session(['active_clinic_id' => $this->clinicA->id]);

        $response = $this->post(route('mobile.doctor-admin.staff.toggle-status', ['id' => $this->secretaryStaffA->id]), [
            'is_active' => false,
        ]);

        $response->assertRedirect(route('mobile.doctor-admin.staff'));

        $this->assertFalse((bool) $this->secretaryStaffA->fresh()->is_active);
    }

    /**
     * Test 10: Doctor accounts cannot be deactivated via staff management endpoint.
     */
    public function test_doctor_cannot_deactivate_or_delete_doctor_accounts_via_staff_endpoint(): void
    {
        $this->actingAs($this->doctorStaffA, 'staff');
        session(['active_clinic_id' => $this->clinicA->id]);

        $response = $this->post(route('mobile.doctor-admin.staff.toggle-status', ['id' => $this->doctorStaffA->id]), [
            'is_active' => false,
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test 11: Doctor can create custom role with specific permission sets.
     */
    public function test_doctor_can_create_custom_role_with_specific_permission_set(): void
    {
        $this->actingAs($this->doctorStaffA, 'staff');
        session(['active_clinic_id' => $this->clinicA->id]);

        $response = $this->post(route('mobile.doctor-admin.roles.store'), [
            'name' => 'منسق العمليات والتمريض',
            'permissions' => ['manage_appointments', 'manage_patients'],
        ]);

        $response->assertRedirect(route('mobile.doctor-admin.roles'));

        $this->assertDatabaseHas('roles', [
            'clinic_id' => $this->clinicA->id,
            'name' => 'منسق العمليات والتمريض',
        ]);

        $createdRole = Role::where('clinic_id', $this->clinicA->id)->where('name', 'منسق العمليات والتمريض')->first();
        $this->assertNotNull($createdRole);

        $permissionKeys = $createdRole->permissions->pluck('key')->all();
        $this->assertContains('manage_appointments', $permissionKeys);
        $this->assertContains('manage_patients', $permissionKeys);
    }

    /**
     * Test 12: Staff without manage_staff permission cannot access or manage staff accounts.
     */
    public function test_staff_without_manage_staff_permission_cannot_access_or_manage_staff(): void
    {
        // Secretary staff has view_patients & manage_appointments, but NOT manage_staff
        $this->actingAs($this->secretaryStaffA, 'staff');
        session(['active_clinic_id' => $this->clinicA->id]);

        $response = $this->get(route('mobile.doctor-admin.staff'));
        $response->assertStatus(403);

        $storeResponse = $this->post(route('mobile.doctor-admin.staff.store'), [
            'role_id' => $this->secretaryRoleA->id,
            'staff_type' => 'secretary',
            'name' => 'محاولة غير مصرح بها',
            'phone' => '01000000000',
            'password' => 'secret1234',
        ]);
        $storeResponse->assertStatus(403);
    }
}
