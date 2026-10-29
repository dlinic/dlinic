<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Patient\Database\Seeders\QaCategoriesSeeder;
use Modules\Patient\Models\QaQuestion;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TelehealthQaApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = \App\Models\Specialty::create([
            'name' => 'أمراض القلب والقسطرة',
            'is_active' => true,
        ]);

        $user = \App\Models\User::create([
            'name' => 'د. أحمد خليل',
            'email' => 'dr.ahmed@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->clinic = Clinic::create([
            'name' => 'عيادة د. أحمد خليل',
            'doctor_name' => 'د. أحمد خليل',
            'doctor_phone' => '01012345679',
            'specialty_id' => $specialty->id,
            'user_id' => $user->id,
            'slug' => 'dr-ahmed-khalil',
            'primary_color' => '#0284C7',
            'status' => 'active',
        ]);

        $this->seed(QaCategoriesSeeder::class);
    }

    public function test_can_get_qa_overview(): void
    {
        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/telehealth/qa/overview');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'data' => [
                    'doctor_name',
                    'stats' => ['total_answers', 'patients_helped'],
                    'categories',
                    'faqs',
                ],
            ]);
    }

    public function test_can_get_categories_list_with_counts(): void
    {
        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/telehealth/qa/categories');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $categories = $response->json('data');
        $this->assertNotEmpty($categories);
        $this->assertEquals('الكل', $categories[0]['name']);
    }

    public function test_can_filter_faqs_by_category(): void
    {
        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/telehealth/qa/faqs?category_id=bp');

        $response->assertStatus(200);
        $faqs = $response->json('data');
        $this->assertNotEmpty($faqs);

        foreach ($faqs as $faq) {
            $this->assertEquals('bp', $faq['category_id']);
        }
    }

    public function test_can_search_faqs_by_keyword(): void
    {
        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/telehealth/qa/faqs?search=نغزات');

        $response->assertStatus(200);
        $faqs = $response->json('data');
        $this->assertNotEmpty($faqs);
        $this->assertStringContainsString('نغزات', $faqs[0]['q']);
    }

    public function test_can_submit_patient_question(): void
    {
        $payload = [
            'title' => 'هل خفقان القلب بعد شرب القهوة طبيعي؟',
            'details' => 'أشعر بتسارع مفاجئ في ضربات القلب بعد تناول القهوة التركية، هل يستدعي فحصاً؟',
            'ask_category' => 'ضغط الدم والنبض',
            'is_anonymous' => true,
        ];

        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد محمود',
            'phone' => '01012345678',
        ]);
        Sanctum::actingAs($patient, ['*']);
        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/telehealth/qa/questions', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'pending',
                ],
            ]);

        $this->assertDatabaseHas('qa_questions', [
            'question' => 'هل خفقان القلب بعد شرب القهوة طبيعي؟',
            'status' => 'pending',
            'is_published' => false,
        ]);
    }

    public function test_validation_fails_on_empty_question(): void
    {
        $response = $this->postJson('/api/v1/telehealth/qa/questions', [
            'title' => 'قصير', // less than min 5
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_can_toggle_like_on_faq(): void
    {
        $faq = QaQuestion::published()->first();
        $this->assertNotNull($faq);
        $initialLikes = $faq->likes_count;

        // 1. Like
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد محمود',
            'phone' => '01012345678',
        ]);
        Sanctum::actingAs($patient, ['*']);
        $headers = ['X-Clinic-ID' => $this->clinic->id];

        $response = $this->withHeaders($headers)->postJson("/api/v1/telehealth/qa/faqs/{$faq->id}/like", [
            'device_uuid' => 'test-device-123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'is_liked' => true,
                    'likes_count' => $initialLikes + 1,
                ],
            ]);

        // 2. Unlike
        $response2 = $this->withHeaders($headers)->postJson("/api/v1/telehealth/qa/faqs/{$faq->id}/like", [
            'device_uuid' => 'test-device-123',
        ]);

        $response2->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'is_liked' => false,
                    'likes_count' => $initialLikes,
                ],
            ]);
    }

    public function test_can_increment_view_count(): void
    {
        $faq = QaQuestion::published()->first();
        $initialViews = $faq->views_count;

        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson("/api/v1/telehealth/qa/faqs/{$faq->id}/view");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'views_count' => $initialViews + 1,
                ],
            ]);

        $this->assertEquals($initialViews + 1, $faq->fresh()->views_count);
    }

    public function test_patient_can_get_their_submitted_questions(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد محمود',
            'phone' => '01012345678',
        ]);

        QaQuestion::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patient->id,
            'question' => 'سؤال المريض التجريبي الخاص',
            'details' => 'تفاصيل السؤال الخاص',
            'status' => 'pending',
            'is_published' => false,
        ]);

        $response = $this->actingAs($patient, 'patient')
            ->getJson('/api/v1/telehealth/qa/my-questions');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $questions = $response->json('data');
        $this->assertCount(1, $questions);
        $this->assertEquals('سؤال المريض التجريبي الخاص', $questions[0]['question']);
        $this->assertEquals('قيد المراجعة لدى الطبيب', $questions[0]['status_label']);
    }
}
