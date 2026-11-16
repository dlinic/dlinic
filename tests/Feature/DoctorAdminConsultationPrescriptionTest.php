<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Notification\Models\MobilePatientNotification;
use Modules\Patient\Models\Prescription;
use Modules\VideoCall\Models\VideoCall;
use Tests\TestCase;

class DoctorAdminConsultationPrescriptionTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected ClinicStaff $doctor;
    protected ClinicStaff $authorizedStaff;
    protected ClinicStaff $unauthorizedStaff;
    protected Patient $patient;
    protected VideoCall $videoCall;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');

        $specialty = Specialty::create([
            'name' => 'طب الأطفال وحديثي الولادة',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النور التخصصية',
            'doctor_name' => 'د. خالد عبد الرحمن',
            'doctor_phone' => '01011223344',
            'primary_color' => '#10B981',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        // Enable video consultations feature for clinic
        $feature = Feature::firstOrCreate(
            ['key' => 'video-consultations'],
            ['name' => 'استشارات الفيديو', 'category' => 'consultations', 'is_active' => true]
        );
        $this->clinic->features()->syncWithoutDetaching([
            $feature->id => ['is_active' => true, 'is_enabled' => true, 'price' => 0],
        ]);

        // Create Permissions
        $videoCallPerm = Permission::firstOrCreate(
            ['key' => 'join_video_calls'],
            ['name' => 'الانضمام للمكالمات المرئية', 'is_active' => true]
        );
        $managePatientsPerm = Permission::firstOrCreate(
            ['key' => 'manage_patients'],
            ['name' => 'إدارة المرضى', 'is_active' => true]
        );

        // Doctor role & user
        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب استشاري',
        ]);
        $doctorRole->permissions()->sync([$videoCallPerm->id, $managePatientsPerm->id]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. خالد عبد الرحمن',
            'job_title' => 'استشاري طب الأطفال',
            'phone' => '01011223344',
            'email' => 'dr.khaled@clinic.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        // Authorized staff role & user
        $nurseRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مساعد طبيب مصرح',
        ]);
        $nurseRole->permissions()->sync([$videoCallPerm->id]);

        $this->authorizedStaff = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $nurseRole->id,
            'staff_type' => 'nurse',
            'name' => 'أحمد الممرض',
            'phone' => '01055554444',
            'email' => 'nurse.ahmed@clinic.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        // Unauthorized staff role & user (no video call or patient permissions)
        $receptionRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'استقبال عام',
        ]);

        $this->unauthorizedStaff = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $receptionRole->id,
            'staff_type' => 'secretary',
            'name' => 'سارة الاستقبال',
            'phone' => '01099998888',
            'email' => 'reception@clinic.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        // Patient
        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'يوسف محمد',
            'phone' => '01234567890',
            'birth_date' => '2020-05-15',
            'gender' => 'male',
        ]);

        // Video Call
        $this->videoCall = VideoCall::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'patient_name' => $this->patient->name,
            'patient_phone' => $this->patient->phone,
            'call_date' => today(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'room_id' => 'room-test-123',
            'call_status' => 'confirmed',
            'status' => 'ongoing',
        ]);
    }

    public function test_doctor_can_view_video_calls_screen_with_prescribe_button(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get(route('mobile.doctor-admin.video-calls'));

        $response->assertStatus(200);
        $response->assertSee('مكالمات الفيديو الطبية');
        $response->assertSee('إصدار توصية أو روشتة إلكترونية');
        $response->assertSee('يوسف محمد');
    }

    public function test_doctor_can_issue_electronic_prescription_and_recommendation_post_call_without_file(): void
    {
        $payload = [
            'title' => 'استشارة فيديو - التهاب اللوزتين الحاد',
            'recommendations' => 'الراحة التامة وتناول السوائل الدافئة والابتعاد عن المثلجات.',
            'medications' => [
                [
                    'name' => 'أوجمنتين 457 مجم معلق',
                    'dose' => '5 مل كل 12 ساعة بعد الأكل لمدة 7 أيام',
                ],
                [
                    'name' => 'باراسيتامول شراب 120 مجم',
                    'dose' => '5 مل عند اللزوم لتخفيض الحرارة',
                ],
            ],
            'is_refillable' => 1,
            'refills_allowed' => 2,
        ];

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson(
                route('mobile.doctor-admin.video-calls.prescription', $this->videoCall->id),
                $payload
            );

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'تم إصدار الروشتة والتوصية الطبية بنجاح وإرسالها لملف المريض.',
        ]);

        // Assert prescription saved in database
        $this->assertDatabaseHas('prescriptions', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'source' => 'doctor_issued',
            'video_call_id' => $this->videoCall->id,
            'title' => 'استشارة فيديو - التهاب اللوزتين الحاد',
            'is_refillable' => true,
            'refills_allowed' => 2,
            'refills_used' => 0,
        ]);

        $prescription = Prescription::where('video_call_id', $this->videoCall->id)->first();
        $this->assertNotNull($prescription);
        $this->assertDatabaseHas('medical_document_audits', [
            'document_type' => 'prescription',
            'document_id' => $prescription->id,
            'action' => 'created',
            'source' => 'doctor_issued',
            'actor_type' => ClinicStaff::class,
            'actor_id' => $this->doctor->id,
        ]);
        $this->assertNotEmpty($prescription->file_path);

        // Verify generated digital document exists in storage
        Storage::disk('local')->assertExists($prescription->file_path);

        // Verify content of generated HTML contains clinic, doctor, and patient details
        $htmlContent = Storage::disk('local')->get($prescription->file_path);
        $this->assertStringContainsString('عيادة النور التخصصية', $htmlContent);
        $this->assertStringContainsString('د. خالد عبد الرحمن', $htmlContent);
        $this->assertStringContainsString('يوسف محمد', $htmlContent);
        $this->assertStringContainsString('أوجمنتين 457 مجم معلق', $htmlContent);
        $this->assertStringContainsString('الراحة التامة وتناول السوائل الدافئة', $htmlContent);

        // Verify video call marked completed
        $this->videoCall->refresh();
        $this->assertEquals('completed', $this->videoCall->call_status);
        $this->assertEquals('ended', $this->videoCall->status);
        $this->assertNotNull($this->videoCall->ended_at);

        // Verify notification sent to patient
        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'prescription',
            'reference_type' => 'prescription',
            'reference_id' => $prescription->id,
        ]);
    }

    public function test_doctor_can_issue_prescription_with_uploaded_file(): void
    {
        $fakeFile = UploadedFile::fake()->create('medical_prescription.pdf', 500, 'application/pdf');

        $payload = [
            'title' => 'روشتة استشارة فيديو مع مرفق ورقي',
            'recommendations' => 'متابعة قياس الحرارة يومياً.',
            'medications' => [
                ['name' => 'بانادول', 'dose' => 'قرص كل 8 ساعات'],
            ],
            'file' => $fakeFile,
        ];

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson(
                route('mobile.doctor-admin.video-calls.prescription', $this->videoCall->id),
                $payload
            );

        $response->assertStatus(200);

        $prescription = Prescription::where('video_call_id', $this->videoCall->id)->first();
        $this->assertNotNull($prescription);
        $this->assertEquals('pdf', $prescription->file_type);
        Storage::disk('local')->assertExists($prescription->file_path);
    }

    public function test_authorized_clinic_staff_with_permission_can_issue_prescription(): void
    {
        $payload = [
            'title' => 'استشارة تمريضية ومتابعة علاجية',
            'recommendations' => 'تغيير الضماد مرتين يومياً وتطهير الجرح.',
            'medications' => [
                ['name' => 'بيتادين مطهر', 'dose' => 'دهان موضعي مرتين يومياً'],
            ],
        ];

        $response = $this->actingAs($this->authorizedStaff, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson(
                route('mobile.doctor-admin.video-calls.prescription', $this->videoCall->id),
                $payload
            );

        $response->assertStatus(200);
        $this->assertDatabaseHas('prescriptions', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'video_call_id' => $this->videoCall->id,
            'title' => 'استشارة تمريضية ومتابعة علاجية',
        ]);
    }

    public function test_unauthorized_staff_without_permission_cannot_issue_prescription(): void
    {
        $payload = [
            'title' => 'محاولة إصدار بدون صلاحية',
        ];

        $response = $this->actingAs($this->unauthorizedStaff, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson(
                route('mobile.doctor-admin.video-calls.prescription', $this->videoCall->id),
                $payload
            );

        $response->assertStatus(403);
    }

    public function test_cross_clinic_access_is_forbidden(): void
    {
        // Another clinic
        $otherClinic = Clinic::create([
            'name' => 'عيادة أخرى منفصلة',
            'doctor_name' => 'د. حسام عثمان',
            'doctor_phone' => '01077778888',
            'primary_color' => '#3B82F6',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $otherRole = Role::create([
            'clinic_id' => $otherClinic->id,
            'name' => 'طبيب',
        ]);

        $otherDoctor = ClinicStaff::create([
            'clinic_id' => $otherClinic->id,
            'role_id' => $otherRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. حسام عثمان',
            'phone' => '01077778888',
            'email' => 'dr.hossam@other.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        // Attempting to prescribe for Clinic A's video call using Clinic B doctor
        $response = $this->actingAs($otherDoctor, 'staff')
            ->withSession(['active_clinic_id' => $otherClinic->id])
            ->postJson(
                route('mobile.doctor-admin.video-calls.prescription', $this->videoCall->id),
                ['title' => 'محاولة اختراق عيادة أخرى']
            );

        // Must fail with 404 because video call does not belong to otherClinic
        $response->assertStatus(404);
    }

    public function test_validation_fails_when_title_is_missing(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson(
                route('mobile.doctor-admin.video-calls.prescription', $this->videoCall->id),
                ['title' => '']
            );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['title']);
    }

    public function test_patient_can_see_issued_consultation_prescription_in_their_archive(): void
    {
        // Issue prescription via API
        $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson(
                route('mobile.doctor-admin.video-calls.prescription', $this->videoCall->id),
                [
                    'title' => 'استشارة فيديو صدرية',
                    'recommendations' => 'استعمال البخاخ عند اللزوم.',
                    'medications' => [
                        ['name' => 'بخاخ فنتولين', 'dose' => 'بختان عند اللزوم'],
                    ],
                ]
            );

        // Patient visits prescriptions archive
        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get(route('mobile.profile.prescriptions'));

        $response->assertStatus(200);
        $response->assertSee('استشارة فيديو صدرية');
        $response->assertSee('بخاخ فنتولين');
        $response->assertSee('بختان عند اللزوم');
    }
}
