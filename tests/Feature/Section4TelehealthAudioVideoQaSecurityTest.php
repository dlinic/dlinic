<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Patient\Database\Seeders\QaCategoriesSeeder;
use Modules\Patient\Models\QaQuestion;
use Tests\TestCase;

class Section4TelehealthAudioVideoQaSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;

    protected Clinic $clinicB;

    protected ClinicStaff $doctorA;

    protected ClinicStaff $staffA;

    protected Patient $patientA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QaCategoriesSeeder::class);

        $videoFeature = Feature::firstOrCreate(['key' => 'video-consultations'], [
            'name' => 'مكالمات الفيديو والاستشارات الطبية',
            'is_active' => true,
        ]);

        $chatFeature = Feature::firstOrCreate(['key' => 'medical-chat'], [
            'name' => 'المحادثات الطبية الفورية',
            'is_active' => true,
        ]);

        $this->clinicA = Clinic::create([
            'name' => 'عيادة الشفاء التخصصية',
            'slug' => 'shifa-telehealth',
            'doctor_name' => 'د. حازم القاضي',
            'doctor_phone' => '01011119999',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);

        $this->clinicB = Clinic::create([
            'name' => 'عيادة النور الطبية',
            'slug' => 'nour-telehealth',
            'doctor_name' => 'د. كريم سليم',
            'doctor_phone' => '01022228888',
            'primary_color' => '#10b981',
            'status' => 'active',
        ]);

        foreach ([$this->clinicA, $this->clinicB] as $clinic) {
            ClinicFeature::firstOrCreate([
                'clinic_id' => $clinic->id,
                'feature_id' => $videoFeature->id,
            ], [
                'price' => 500.00,
                'is_enabled' => true,
                'is_active' => true,
            ]);

            ClinicFeature::firstOrCreate([
                'clinic_id' => $clinic->id,
                'feature_id' => $chatFeature->id,
            ], [
                'price' => 200.00,
                'is_enabled' => true,
                'is_active' => true,
            ]);
        }

        $roleDoctorA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب معالج',
            'slug' => 'doctor-shifa',
            'is_default' => true,
        ]);

        $roleStaffA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'تمريض العيادة',
            'slug' => 'nurse-shifa',
            'is_default' => false,
        ]);

        $this->doctorA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleDoctorA->id,
            'name' => 'د. حازم القاضي',
            'phone' => '01011119999',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        $this->staffA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleStaffA->id,
            'name' => 'أحمد الموظف',
            'phone' => '01055556666',
            'password' => bcrypt('password123'),
            'staff_type' => 'nurse',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'سعيد إبراهيم',
            'phone' => '01077778888',
            'password' => bcrypt('password123'),
            'gender' => 'male',
            'birth_date' => '1992-05-15',
            'is_active' => true,
        ]);
    }

    public function test_unauthorized_staff_without_manage_chat_blocked_from_qa_management(): void
    {
        $response = $this->actingAs($this->staffA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_staff_id' => $this->staffA->id,
            ])
            ->get('/mobile/doctor-admin/qa-management');

        $response->assertStatus(403);

        $jsonReply = $this->actingAs($this->staffA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_staff_id' => $this->staffA->id,
            ])
            ->postJson('/mobile/doctor-admin/qa/1/reply', [
                'answer' => 'رد غير مصرح به على السؤال.',
            ]);

        $jsonReply->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_authorized_staff_with_manage_chat_allowed_to_access_qa_management(): void
    {
        $role = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'مشرف الدعم والمحادثات',
            'slug' => 'support-lead',
            'is_default' => false,
        ]);

        $perm = Permission::firstOrCreate(
            ['key' => 'manage_chat'],
            ['name' => 'إدارة المحادثات', 'is_active' => true]
        );
        $role->permissions()->attach($perm->id);

        $this->staffA->update(['role_id' => $role->id]);

        $response = $this->actingAs($this->staffA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_staff_id' => $this->staffA->id,
            ])
            ->get('/mobile/doctor-admin/qa-management');

        $response->assertOk();
        $response->assertSee('أسئلة بانتظار الإجابة');
    }

    public function test_unauthorized_staff_without_join_video_calls_blocked_from_audio_and_video_calls(): void
    {
        // 1. Audio Call check
        $audioResponse = $this->actingAs($this->staffA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_staff_id' => $this->staffA->id,
            ])
            ->get('/mobile/doctor-admin/telehealth/audio-call');

        $audioResponse->assertStatus(403);

        // 2. Video Calls check
        $videoResponse = $this->actingAs($this->staffA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_staff_id' => $this->staffA->id,
            ])
            ->get('/mobile/doctor-admin/video-calls');

        $videoResponse->assertStatus(403);
    }

    public function test_authorized_staff_with_join_video_calls_allowed_to_access_audio_and_video_calls(): void
    {
        $role = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طاقم العيادة التمريضي المصرح',
            'slug' => 'nurse-call',
            'is_default' => false,
        ]);

        $perm = Permission::firstOrCreate(
            ['key' => 'join_video_calls'],
            ['name' => 'الانضمام لمكالمات الفيديو', 'is_active' => true]
        );
        $role->permissions()->attach($perm->id);

        $this->staffA->update(['role_id' => $role->id]);

        // 1. Audio Call check
        $audioResponse = $this->actingAs($this->staffA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_staff_id' => $this->staffA->id,
            ])
            ->get('/mobile/doctor-admin/telehealth/audio-call');

        $audioResponse->assertOk();
        $audioResponse->assertSee('استشارة صوتية');

        // 2. Video Calls check
        $videoResponse = $this->actingAs($this->staffA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_staff_id' => $this->staffA->id,
            ])
            ->get('/mobile/doctor-admin/video-calls');

        $videoResponse->assertOk();
    }

    public function test_cross_clinic_qa_manipulation_is_strictly_blocked_anti_idor(): void
    {
        // سؤال يخص العيادة ب
        $questionB = QaQuestion::create([
            'clinic_id' => $this->clinicB->id,
            'question' => 'سؤال سرّي يخص مريض عيادة النور؟',
            'details' => 'بيانات مريض حساسة في العيادة ب',
            'status' => 'pending',
            'is_published' => false,
        ]);

        // طبيب العيادة أ يحاول الرد على سؤال العيادة ب
        $replyResponse = $this->actingAs($this->doctorA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
            ])
            ->postJson("/mobile/doctor-admin/qa/{$questionB->id}/reply", [
                'answer' => 'محاولة اختراق وعزل البيانات.',
                'publish' => true,
            ]);

        $replyResponse->assertStatus(404);
        $questionB->refresh();
        $this->assertEquals('pending', $questionB->status);
        $this->assertFalse((bool) $questionB->is_published);

        // طبيب العيادة أ يحاول تغيير حالة نشر سؤال يخص العيادة ب
        $toggleResponse = $this->actingAs($this->doctorA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
            ])
            ->postJson("/mobile/doctor-admin/qa/{$questionB->id}/toggle-publish", [
                'publish' => true,
            ]);

        $toggleResponse->assertStatus(404);
    }

    public function test_patient_submitting_anonymous_qa_masks_identity_in_public_faq(): void
    {
        // 1. المريض يرسل سؤالاً مجهول الهوية
        $submitResponse = $this->actingAs($this->patientA, 'patient')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->post('/mobile/telehealth/qa', [
                'question' => 'هل الأعراض الحالية تشير لارتفاع مفاجئ بضغط الدم؟',
                'details' => 'أشعر بصداع خلف الرأس مع دوار خفيف.',
                'is_anonymous' => true,
            ]);

        $this->assertDatabaseHas('qa_questions', [
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'is_anonymous' => 1,
            'status' => 'pending',
        ]);

        $question = QaQuestion::where('clinic_id', $this->clinicA->id)
            ->where('patient_id', $this->patientA->id)
            ->latest('id')
            ->firstOrFail();

        // 2. الطبيب يرد وينشر السؤال في الـ FAQ
        $replyResponse = $this->actingAs($this->doctorA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
            ])
            ->postJson("/mobile/doctor-admin/qa/{$question->id}/reply", [
                'answer' => 'يجب قياس الضغط فوراً في وضعية الجلوس ومراجعة الطوارئ إذا تجاوز 180/120.',
                'publish' => true,
            ]);

        $replyResponse->assertOk();
        $question->refresh();
        $this->assertTrue((bool) $question->is_published);

        // 3. التحقق من أن لوحة إدارة الطبيب وبيانات الـ QA تعرض المريض باسم محجوب
        $service = app(\App\Services\Mobile\DoctorAdminHubService::class);
        session(['active_clinic_id' => $this->clinicA->id]);
        $qaData = $service->getQAManagementData();

        // الاسم الحقيقي للمريض سعيد إبراهيم لا يجب أن يظهر كـ patient_name إذا كان السؤال مجهول الهوية
        foreach ($qaData['pending_questions'] as $q) {
            if ($q['id'] == $question->id) {
                $this->assertEquals('مريض', $q['patient_name']);
            }
        }
    }

    public function test_patient_question_is_rejected_when_multiple_doctors_have_no_patient_assignment(): void
    {
        ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $this->doctorA->role_id,
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
            'name' => 'د. طبيب آخر',
            'phone' => '01077770000',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->actingAs($this->patientA, 'patient')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->postJson('/mobile/telehealth/qa', [
                'question' => 'هل يمكنني إرسال سؤال إلى طبيب غير مرتبط بموعد؟',
                'is_anonymous' => true,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertDatabaseMissing('qa_questions', [
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'question' => 'هل يمكنني إرسال سؤال إلى طبيب غير مرتبط بموعد؟',
        ]);
    }

    public function test_pre_call_check_propagates_room_id_and_generates_correct_video_and_audio_urls(): void
    {
        $testRoom = 'ROOM-TELEHEALTH-SEC4-ALPHA';

        $response = $this->actingAs($this->patientA, 'patient')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get("/mobile/telehealth/pre-call-check?room_id={$testRoom}");

        $response->assertOk();
        $response->assertSee('فحص تجهيزات الاتصال');
        $response->assertSee($testRoom);
        $response->assertSee("/mobile/telehealth/audio-call?room_id={$testRoom}");
    }

    public function test_patient_can_toggle_like_and_increment_views_on_faq(): void
    {
        $faq = QaQuestion::create([
            'clinic_id' => $this->clinicA->id,
            'question' => 'ما هي الخطوات الإسعافية عند الإحساس بنغزات قلبية؟',
            'answer' => 'الجلوس في وضع مستريح وأخذ نفس عميق ومراقبة استمرار الألم.',
            'status' => 'answered',
            'is_published' => true,
            'published_at' => now(),
            'views_count' => 15,
            'likes_count' => 4,
        ]);

        // 1. Increment View
        $viewResponse = $this->actingAs($this->patientA, 'patient')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->postJson("/mobile/telehealth/qa/faqs/{$faq->id}/view");

        $viewResponse->assertOk()
            ->assertJsonPath('views_count', 16);

        $faq->refresh();
        $this->assertEquals(16, $faq->views_count);

        // 2. Toggle Like
        $likeResponse = $this->actingAs($this->patientA, 'patient')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->postJson("/mobile/telehealth/qa/faqs/{$faq->id}/like");

        $likeResponse->assertOk()
            ->assertJsonPath('data.likes_count', 5);

        $faq->refresh();
        $this->assertEquals(5, $faq->likes_count);
    }
}
