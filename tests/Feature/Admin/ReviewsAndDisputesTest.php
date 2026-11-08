<?php

namespace Tests\Feature\Admin;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\PatientDispute;
use App\Models\Review;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReviewsAndDisputesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Clinic $clinic;
    protected Patient $patient;
    protected Appointment $appointment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->create();

        $specialty = Specialty::create([
            'name' => 'طب الأسنان',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. سارة عادل',
            'doctor_phone' => '01033445566',
            'name' => 'عيادة الأسنان الحديثة',
            'primary_color' => '#123456',
            'app_type' => 'white_label',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد محمود',
            'phone' => '01077889900',
        ]);

        $branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01077889900',
            'address' => 'شارع التحرير، الدقي، الجيزة',
        ]);

        $this->appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'branch_id' => $branch->id,
            'appointment_date' => now()->subDay()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'completed',
        ]);
    }

    public function test_guest_cannot_access_reviews_or_disputes(): void
    {
        $this->get('/admin/reviews')->assertRedirect('/login');
        $this->get('/admin/disputes')->assertRedirect('/login');
    }

    public function test_admin_can_view_reviews_index_with_stats(): void
    {
        Review::create([
            'appointment_id' => $this->appointment->id,
            'patient_id'     => $this->patient->id,
            'clinic_id'      => $this->clinic->id,
            'rating'         => 1,
            'comment'        => 'تجربة سيئة جداً وتأخير ساعة كاملة!',
            'is_published'   => true,
        ]);

        $response = $this->actingAs($this->admin, 'web')->get('/admin/reviews');

        $response->assertStatus(200);
        $response->assertViewIs('admin.reviews.index');
        $response->assertSee('إدارة التقييمات والمراجعات');
        $response->assertSee('تجربة سيئة جداً وتأخير ساعة كاملة!');
    }

    public function test_admin_can_hide_and_show_malicious_review(): void
    {
        $review = Review::create([
            'appointment_id' => $this->appointment->id,
            'patient_id'     => $this->patient->id,
            'clinic_id'      => $this->clinic->id,
            'rating'         => 1,
            'comment'        => 'تقييم كيدي غير حقيقي من منافس',
            'is_published'   => true,
        ]);

        // Hide review
        $response = $this->actingAs($this->admin, 'web')
            ->post("/admin/reviews/{$review->id}/toggle-publish");

        $response->assertStatus(302);
        $this->assertFalse($review->fresh()->is_published);

        // Show review again
        $this->actingAs($this->admin, 'web')
            ->post("/admin/reviews/{$review->id}/toggle-publish");

        $this->assertTrue($review->fresh()->is_published);
    }

    public function test_admin_can_update_review_moderation_note(): void
    {
        $review = Review::create([
            'appointment_id' => $this->appointment->id,
            'patient_id'     => $this->patient->id,
            'clinic_id'      => $this->clinic->id,
            'rating'         => 1,
            'comment'        => 'كلام بذيء',
            'is_published'   => true,
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->put("/admin/reviews/{$review->id}/moderation", [
                'is_published'    => '0',
                'moderation_note' => 'تم إخفاؤه لاحتوائه على ألفاظ غير لائقة',
            ]);

        $response->assertStatus(302);
        $this->assertFalse($review->fresh()->is_published);
        $this->assertEquals('تم إخفاؤه لاحتوائه على ألفاظ غير لائقة', $review->fresh()->moderation_note);
    }

    public function test_admin_can_delete_review_permanently(): void
    {
        $review = Review::create([
            'appointment_id' => $this->appointment->id,
            'patient_id'     => $this->patient->id,
            'clinic_id'      => $this->clinic->id,
            'rating'         => 1,
            'comment'        => 'سب وقذف',
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->delete("/admin/reviews/{$review->id}");

        $response->assertRedirect('/admin/reviews');
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_admin_can_view_disputes_index_and_details(): void
    {
        $dispute = PatientDispute::create([
            'patient_id'     => $this->patient->id,
            'clinic_id'      => $this->clinic->id,
            'appointment_id' => $this->appointment->id,
            'dispute_type'   => 'refund',
            'subject'        => 'طلب استرداد قيمة الكشف',
            'description'    => 'تم إلغاء الموعد من طرف العيادة ولم يتم رد المبلغ حتى الآن.',
            'status'         => 'open',
            'priority'       => 'high',
        ]);

        $indexRes = $this->actingAs($this->admin, 'web')->get('/admin/disputes');
        $indexRes->assertStatus(200);
        $indexRes->assertSee('طلب استرداد قيمة الكشف');

        $showRes = $this->actingAs($this->admin, 'web')->get("/admin/disputes/{$dispute->id}");
        $showRes->assertStatus(200);
        $showRes->assertSee('طلب استرداد قيمة الكشف');
        $showRes->assertSee('تم إلغاء الموعد من طرف العيادة');
    }

    public function test_admin_can_resolve_dispute_with_notes(): void
    {
        $dispute = PatientDispute::create([
            'patient_id'     => $this->patient->id,
            'clinic_id'      => $this->clinic->id,
            'appointment_id' => $this->appointment->id,
            'dispute_type'   => 'medical_service',
            'subject'        => 'شكوى سوء معاملة',
            'description'    => 'حدث خلاف مع السكرتارية',
            'status'         => 'under_review',
            'priority'       => 'medium',
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->put("/admin/disputes/{$dispute->id}", [
                'status'      => 'resolved',
                'priority'    => 'medium',
                'admin_notes' => 'تم التواصل مع الطبيب والاعتذار للمريض وتحديد موعد مجاني بديل.',
            ]);

        $response->assertRedirect("/admin/disputes/{$dispute->id}");

        $fresh = $dispute->fresh();
        $this->assertEquals('resolved', $fresh->status);
        $this->assertNotNull($fresh->resolved_at);
        $this->assertEquals($this->admin->id, $fresh->resolved_by);
        $this->assertStringContainsString('تم التواصل مع الطبيب', $fresh->admin_notes);
    }

    public function test_patient_can_submit_dispute_via_api(): void
    {
        Sanctum::actingAs($this->patient, ['*']);

        $payload = [
            'clinic_id'      => $this->clinic->id,
            'appointment_id' => $this->appointment->id,
            'dispute_type'   => 'refund',
            'subject'        => 'عدم وصول الاسترداد لمحفظتي',
            'description'    => 'قمت بالدفع عبر فودافون كاش ولم يصلني الاسترداد.',
        ];

        $response = $this->postJson('/api/v1/patient/disputes', $payload);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('patient_disputes', [
            'patient_id'   => $this->patient->id,
            'clinic_id'    => $this->clinic->id,
            'dispute_type' => 'refund',
            'subject'      => 'عدم وصول الاسترداد لمحفظتي',
            'status'       => 'open',
        ]);
    }

    public function test_patient_can_list_their_disputes_via_api(): void
    {
        PatientDispute::create([
            'patient_id'     => $this->patient->id,
            'clinic_id'      => $this->clinic->id,
            'dispute_type'   => 'behavior',
            'subject'        => 'شكوى سابقة',
            'description'    => 'تفاصيل الشكوى',
            'status'         => 'open',
        ]);

        Sanctum::actingAs($this->patient, ['*']);

        $response = $this->getJson('/api/v1/patient/disputes');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
        $response->assertJsonFragment(['subject' => 'شكوى سابقة']);
    }
}
