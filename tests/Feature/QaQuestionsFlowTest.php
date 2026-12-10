<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Notification\Models\MobilePatientNotification;
use Modules\Patient\Models\QaCategory;
use Modules\Patient\Models\QaQuestion;
use Tests\TestCase;

/**
 * Patient questions to the doctor: privacy, notifications, status badges,
 * declining and deleting, categories, and availability without the video feature.
 */
class QaQuestionsFlowTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private ClinicStaff $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        // No video-consultations feature on purpose: questions must work without it.
        $this->clinic = Clinic::factory()->create();
        $this->doctor = ClinicStaff::factory()->create([
            'clinic_id' => $this->clinic->id,
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);
    }

    private function patient(): Patient
    {
        return Patient::factory()->create(['clinic_id' => $this->clinic->id]);
    }

    private function question(array $attributes = []): QaQuestion
    {
        return QaQuestion::create($attributes + [
            'clinic_id' => $this->clinic->id,
            'doctor_id' => $this->doctor->id,
            'question' => 'سؤال تجريبي للطبيب',
            'status' => 'pending',
            'is_published' => false,
        ]);
    }

    private function asPatient(Patient $patient): static
    {
        // One device holds one account: drop a doctor login left by an earlier request in the same test.
        $this->app['auth']->forgetGuards();

        return $this->actingAs($patient, 'patient')->withSession(['active_clinic_id' => $this->clinic->id]);
    }

    private function asDoctor(): static
    {
        return $this->actingAs($this->doctor, 'staff')->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ]);
    }

    public function test_patient_cannot_open_another_patients_private_answer_by_link(): void
    {
        $private = $this->question([
            'patient_id' => $this->patient()->id,
            'question' => 'PRIVATE-QUESTION',
            'answer' => 'PRIVATE-ANSWER',
            'status' => 'answered',
        ]);

        $this->asPatient($this->patient())
            ->get('/mobile/telehealth/qa?question_id='.$private->id)
            ->assertOk()
            ->assertDontSee('PRIVATE-QUESTION')
            ->assertDontSee('PRIVATE-ANSWER');
    }

    public function test_patient_sees_own_waiting_and_declined_questions_with_their_status(): void
    {
        $patient = $this->patient();
        $this->question(['patient_id' => $patient->id, 'question' => 'MY-WAITING-QUESTION']);
        $this->question(['patient_id' => $patient->id, 'question' => 'MY-DECLINED-QUESTION', 'status' => 'rejected', 'moderation_reason' => 'DECLINE-REASON']);
        $this->question(['patient_id' => $this->patient()->id, 'question' => 'SOMEONE-ELSES-WAITING']);

        $this->asPatient($patient)
            ->get('/mobile/telehealth/qa')
            ->assertOk()
            ->assertSee('MY-WAITING-QUESTION')
            ->assertSee(__('mobile.telehealth.qa.status_pending'))
            ->assertSee('MY-DECLINED-QUESTION')
            ->assertSee('DECLINE-REASON')
            ->assertDontSee('SOMEONE-ELSES-WAITING')
            // No video-consultations feature, so no link to the chat screen.
            ->assertDontSee(__('mobile.telehealth.qa.chat_promo_title'))
            ->assertDontSee(__('mobile.telehealth.qa.live_chat_short'));
    }

    public function test_question_longer_than_the_column_gets_a_validation_error(): void
    {
        $this->asPatient($this->patient())
            ->postJson('/mobile/telehealth/qa', ['question' => str_repeat('س', 300)])
            ->assertStatus(422);

        $this->asDoctor()
            ->postJson('/mobile/doctor-admin/qa', ['question' => str_repeat('س', 300), 'answer' => 'إجابة'])
            ->assertStatus(422);
    }

    public function test_new_question_notifies_the_doctor_without_video_feature(): void
    {
        $this->asPatient($this->patient())
            ->postJson('/mobile/telehealth/qa', ['question' => 'هل أستطيع ممارسة الرياضة بعد العملية؟'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $notification = $this->doctor->fresh()->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertSame('qa_new_question', $notification->data['type']);
        $this->assertStringContainsString('/mobile/doctor-admin/qa-management', $notification->data['action_url']);
    }

    public function test_reply_notification_opens_the_question_and_has_english_text(): void
    {
        $patient = $this->patient();
        $question = $this->question(['patient_id' => $patient->id]);

        $this->asDoctor()
            ->postJson('/mobile/doctor-admin/qa/'.$question->id.'/reply', ['answer' => 'الرد', 'publish' => false])
            ->assertOk();

        $notification = MobilePatientNotification::where('patient_id', $patient->id)->latest('id')->first();
        $this->assertSame('/mobile/telehealth/qa?question_id='.$question->id, $notification->action_url);
        $this->assertSame('Your medical question was answered', $notification->title_en);
    }

    public function test_doctor_can_decline_and_delete_questions(): void
    {
        $patient = $this->patient();
        $toDecline = $this->question(['patient_id' => $patient->id]);
        $toDelete = $this->question(['patient_id' => $patient->id]);

        $this->asDoctor()
            ->postJson('/mobile/doctor-admin/qa/'.$toDecline->id.'/reject', ['reason' => 'خارج التخصص'])
            ->assertOk()
            ->assertJson(['success' => true]);
        $this->assertSame('rejected', $toDecline->fresh()->status);
        $this->assertSame('خارج التخصص', $toDecline->fresh()->moderation_reason);
        $this->assertSame('qa_rejected', MobilePatientNotification::where('patient_id', $patient->id)->latest('id')->value('type'));

        $this->asDoctor()
            ->deleteJson('/mobile/doctor-admin/qa/'.$toDelete->id)
            ->assertOk();
        $this->assertNull(QaQuestion::find($toDelete->id));
    }

    public function test_doctor_cannot_decline_or_delete_another_clinics_question(): void
    {
        $other = QaQuestion::create([
            'clinic_id' => Clinic::factory()->create()->id,
            'question' => 'سؤال عيادة أخرى',
            'status' => 'pending',
            'is_published' => false,
        ]);

        $this->asDoctor()->postJson('/mobile/doctor-admin/qa/'.$other->id.'/reject')->assertNotFound();
        $this->asDoctor()->deleteJson('/mobile/doctor-admin/qa/'.$other->id)->assertNotFound();
        $this->assertNotNull(QaQuestion::withoutGlobalScopes()->find($other->id));
    }

    public function test_doctor_manages_categories_and_patients_see_active_ones(): void
    {
        $this->asDoctor()
            ->postJson('/mobile/doctor-admin/qa-categories', ['name' => 'تصنيف-اختبار-فريد', 'name_en' => 'Unique Test Category'])
            ->assertOk();
        $category = QaCategory::where('clinic_id', $this->clinic->id)->where('name', 'تصنيف-اختبار-فريد')->firstOrFail();
        $this->assertNotEmpty($category->slug);

        $this->asDoctor()
            ->postJson('/mobile/doctor-admin/qa-categories', ['name' => 'تصنيف-اختبار-فريد'])
            ->assertStatus(422);

        $this->asPatient($this->patient())->get('/mobile/telehealth/qa')->assertSee('تصنيف-اختبار-فريد');

        $this->asDoctor()
            ->postJson('/mobile/doctor-admin/qa-categories/'.$category->id, ['name' => 'تصنيف-اختبار-فريد', 'is_active' => false])
            ->assertOk();
        $this->asPatient($this->patient())->get('/mobile/telehealth/qa')->assertDontSee('تصنيف-اختبار-فريد');

        $question = $this->question(['category_id' => $category->id]);
        $this->asDoctor()->deleteJson('/mobile/doctor-admin/qa-categories/'.$category->id)->assertOk();
        $this->assertNull(QaCategory::find($category->id));
        $this->assertNull($question->fresh()->category_id);

        $this->asDoctor()->get('/mobile/doctor-admin/qa-management')->assertOk()->assertSee(__('التصنيفات'));
    }
    public function test_patient_chat_follows_the_medical_chat_feature_not_video(): void
    {
        $enable = function (string $key): void {
            $feature = \App\Models\Feature::firstOrCreate(['key' => $key], ['name' => $key, 'is_active' => true]);
            \App\Models\ClinicFeature::updateOrCreate(
                ['clinic_id' => $this->clinic->id, 'feature_id' => $feature->id],
                ['is_enabled' => true, 'is_active' => true, 'price' => 0]
            );
        };

        $enable('video-consultations');
        $this->asPatient($this->patient())->get('/mobile/telehealth/chat')->assertForbidden();

        $enable('medical-chat');
        \App\Models\ClinicFeature::where('clinic_id', $this->clinic->id)
            ->whereHas('feature', fn ($feature) => $feature->where('key', 'video-consultations'))
            ->update(['is_enabled' => false]);
        $this->asPatient($this->patient())->get('/mobile/telehealth/chat')->assertOk();
        $this->asPatient($this->patient())->get('/mobile/telehealth/qa')->assertSee(__('mobile.telehealth.qa.live_chat_short'));
    }
}
