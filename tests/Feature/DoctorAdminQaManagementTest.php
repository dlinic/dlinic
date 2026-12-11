<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Patient\Database\Seeders\QaCategoriesSeeder;
use Modules\Patient\Models\QaQuestion;
use Tests\TestCase;

class DoctorAdminQaManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected ClinicStaff $doctor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(QaCategoriesSeeder::class);

        $this->clinic = Clinic::first() ?? Clinic::factory()->create();

        $feature = \App\Models\Feature::firstOrCreate(['key' => 'video-consultations'], [
            'name' => 'مكالمات الفيديو والاستشارات الطبية',
            'is_active' => true,
        ]);
        \App\Models\ClinicFeature::firstOrCreate([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $feature->id,
        ], [
            'price' => 500.00,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        $this->doctor = ClinicStaff::factory()->create([
            'clinic_id' => $this->clinic->id,
            'name' => 'د. حسام الدين شريف',
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'password' => 'password123',
            'is_active' => true,
        ]);

        // Ensure there is at least one pending question for this clinic
        QaQuestion::create([
            'clinic_id' => $this->clinic->id,
            'doctor_id' => $this->doctor->id,
            'question' => 'سؤال معلق للاختبار بانتظار رد الطبيب؟',
            'details' => 'تفاصيل الاستفسار الطبي',
            'status' => 'pending',
            'is_published' => false,
        ]);
    }

    public function test_qa_management_screen_renders_properly(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get('/mobile/doctor-admin/qa-management');

        $response->assertStatus(200);
        $response->assertSee('أسئلة بانتظار الإجابة');
        $response->assertSee('الأسئلة الشائعة المنشورة');
        $response->assertSee('إرسال الرد واعتماده');
        $response->assertSee('نشر في بنك الأسئلة الشائعة العامة (FAQ)');

        // Ensure the deleted chat button is NOT present next to submit answer
        $response->assertDontSee('mobile.doctor-admin.chat-inbox');

        // Ensure the 3 deleted snippets are NOT present
        $response->assertDontSee('⚠️ الالتزام بالجرعة');
        $response->assertDontSee('✅ تطور طبيعي');
        $response->assertDontSee('🏥 يرجى الحضور للعيادة');

        // Ensure the "إضافة سؤال شائع" button is deleted
        $response->assertDontSee('إضافة سؤال شائع');
        $response->assertDontSee('openAddFaqModal');
    }

    public function test_doctor_replies_to_pending_question_and_publishes_to_faq(): void
    {
        $question = QaQuestion::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic->id)
            ->where('status', 'pending')
            ->first();

        if (! $question) {
            $question = QaQuestion::create([
                'clinic_id' => $this->clinic->id,
                'question' => 'سؤال معلق للاختبار؟',
                'details' => 'تفاصيل السؤال',
                'status' => 'pending',
                'is_published' => false,
            ]);
        }

        $replyText = 'هذا الرد الطبي المعتمد وتم النشر بنجاح.';

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->postJson("/mobile/doctor-admin/qa/{$question->id}/reply", [
                'answer' => $replyText,
                'publish' => true,
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $question->refresh();
        $this->assertEquals('answered', $question->status);
        $this->assertEquals($replyText, $question->answer);
        $this->assertTrue((bool) $question->is_published);
        $this->assertNotNull($question->published_at);
    }

    public function test_doctor_replies_without_publishing_to_faq(): void
    {
        $question = QaQuestion::create([
            'clinic_id' => $this->clinic->id,
            'question' => 'سؤال خاص بالمريض فقط؟',
            'details' => 'بيانات خاصة',
            'status' => 'pending',
            'is_published' => false,
        ]);

        $replyText = 'رد طبي للمريض فقط دون نشر بالأسئلة الشائعة.';

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->postJson("/mobile/doctor-admin/qa/{$question->id}/reply", [
                'answer' => $replyText,
                'publish' => false,
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $question->refresh();
        $this->assertEquals('answered', $question->status);
        $this->assertEquals($replyText, $question->answer);
        $this->assertFalse((bool) $question->is_published);
        $this->assertNull($question->published_at);
    }

    public function test_doctor_stores_new_faq_directly(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->postJson('/mobile/doctor-admin/qa', [
                'question' => 'ما هي أعراض نقص فيتامين د؟',
                'answer' => 'الشعور بالإجهاد وآلام العظام وضعف العضلات.',
                'category' => 'استشارات عامة',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('qa_questions', [
            'clinic_id' => $this->clinic->id,
            'question' => 'ما هي أعراض نقص فيتامين د؟',
            'status' => 'answered',
            'is_published' => 1,
        ]);
    }

    public function test_doctor_toggles_publish_status(): void
    {
        $faq = QaQuestion::create([
            'clinic_id' => $this->clinic->id,
            'question' => 'سؤال منشور سيتم إخفاؤه؟',
            'answer' => 'إجابة السؤال.',
            'status' => 'answered',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->postJson("/mobile/doctor-admin/qa/{$faq->id}/toggle-publish", [
                'publish' => false,
            ]);

        $response->assertOk();
        $faq->refresh();
        $this->assertFalse((bool) $faq->is_published);
    }

    public function test_staff_qa_api_pending_and_reply_endpoints(): void
    {
        $question = QaQuestion::create([
            'clinic_id' => $this->clinic->id,
            'question' => 'سؤال عبر API للموظف؟',
            'status' => 'pending',
            'is_published' => false,
        ]);

        \Laravel\Sanctum\Sanctum::actingAs($this->doctor, ['*']);

        $pendingResponse = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/staff/qa/pending');

        $pendingResponse->assertOk();
        $pendingResponse->assertJsonStructure([
            'success',
            'data',
            'meta',
        ]);

        $replyResponse = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/staff/qa/{$question->id}/reply", [
                'answer' => 'تم الرد عبر الـ API.',
                'publish' => true,
            ]);

        $replyResponse->assertOk();
        $replyResponse->assertJson([
            'success' => true,
        ]);

        $question->refresh();
        $this->assertEquals('answered', $question->status);
        $this->assertEquals('تم الرد عبر الـ API.', $question->answer);
        $this->assertTrue((bool) $question->is_published);
    }

    public function test_doctor_updates_answer_for_published_faq(): void
    {
        $faq = QaQuestion::create([
            'clinic_id' => $this->clinic->id,
            'question' => 'سؤال للتعديل؟',
            'answer' => 'إجابة قديمة.',
            'status' => 'answered',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->postJson("/mobile/doctor-admin/qa/{$faq->id}/update-answer", [
                'answer' => 'إجابة طبية محدثة ومعتمدة بالكامل.',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $faq->refresh();
        $this->assertEquals('إجابة طبية محدثة ومعتمدة بالكامل.', $faq->answer);
    }

    public function test_staff_qa_api_update_answer_endpoint(): void
    {
        $faq = QaQuestion::create([
            'clinic_id' => $this->clinic->id,
            'question' => 'سؤال للتعديل عبر API؟',
            'answer' => 'إجابة أولية.',
            'status' => 'answered',
            'is_published' => true,
        ]);

        \Laravel\Sanctum\Sanctum::actingAs($this->doctor, ['*']);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->patchJson("/api/v1/staff/qa/{$faq->id}/answer", [
                'answer' => 'تعديل الإجابة من خلال API.',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $faq->refresh();
        $this->assertEquals('تعديل الإجابة من خلال API.', $faq->answer);
    }

    public function test_patient_can_like_and_view_faq_and_reflects_in_doctor_admin(): void
    {
        $patient = Patient::factory()->create([
            'clinic_id' => $this->clinic->id,
        ]);

        $faq = QaQuestion::create([
            'clinic_id' => $this->clinic->id,
            'question' => 'سؤال فحص الإعجاب والمشاهدات؟',
            'answer' => 'إجابة طبية وافية.',
            'status' => 'answered',
            'is_published' => true,
            'views_count' => 10,
            'likes_count' => 5,
        ]);

        // 1. Like the FAQ as patient
        $likeResponse = $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson("/mobile/telehealth/qa/faqs/{$faq->id}/like");

        $likeResponse->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'is_liked' => true,
                    'likes_count' => 6,
                ],
            ]);

        // 2. Increment view as patient
        $viewResponse = $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson("/mobile/telehealth/qa/faqs/{$faq->id}/view");

        $viewResponse->assertOk()
            ->assertJson([
                'success' => true,
                'views_count' => 11,
            ]);

        // 3. Doctor screen reflects exact live likes and views
        $doctorScreen = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get('/mobile/doctor-admin/qa-management');

        $doctorScreen->assertOk();
        $doctorScreen->assertSee('11 مشاهدة');
        $doctorScreen->assertSee('6 إعجاب');
    }

    public function test_reply_time_is_real_and_hidden_without_answers(): void
    {
        $open = fn () => $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id, 'active_doctor_id' => $this->doctor->id])
            ->get('/mobile/doctor-admin/qa-management');

        // Nothing answered yet: no made-up figure.
        $open()->assertOk()->assertDontSee('متوسط وقت الرد');

        // One question answered three hours after it came in.
        $question = QaQuestion::create([
            'clinic_id' => $this->clinic->id,
            'doctor_id' => $this->doctor->id,
            'question' => 'سؤال تمت الإجابة عليه؟',
            'answer' => 'إجابة الطبيب',
            'status' => 'published',
            'is_published' => true,
        ]);
        $question->forceFill(['created_at' => now()->subHours(5), 'published_at' => now()->subHours(2)])->saveQuietly();

        $open()->assertOk()
            ->assertSee('متوسط وقت الرد: '.\Carbon\CarbonInterval::minutes(180)->cascade()->forHumans(['parts' => 1]), false)
            ->assertDontSee('متوسط وقت الرد: ساعتان', false);
    }
}
