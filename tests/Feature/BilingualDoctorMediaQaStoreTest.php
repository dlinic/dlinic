<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Service;
use App\Services\Admin\ClinicFeatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\Clinic\Models\StoreProduct;
use Modules\ClinicVideo\Models\ClinicVideo;
use Modules\ClinicVideo\Models\Story;
use Modules\ClinicVideo\Models\VideoCategory;
use Modules\Patient\Models\QaQuestion;
use Tests\TestCase;

class BilingualDoctorMediaQaStoreTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private Branch $branch;

    private ClinicStaff $doctor;

    private Patient $patient;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Storage::fake('public');

        $this->clinic = Clinic::create([
            'name' => 'عيادة الاختبار',
            'doctor_name' => 'د. اختبار',
            'doctor_phone' => '01091110001',
            'primary_color' => '#0284c7',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01091110002',
            'address' => 'القاهرة',
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. اختبار',
            'phone' => '01091110001',
            'password' => bcrypt('password123'),
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);
        $this->doctor->branches()->sync([$this->branch->id]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض الاختبار',
            'phone' => '01091110003',
            'status' => 'active',
        ]);

        $service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'title' => 'استشارة',
            'price' => 0,
            'is_active' => true,
        ]);

        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'service_id' => $service->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => today()->toDateString(),
            'start_time' => now()->format('H:i:s'),
            'end_time' => now()->addMinutes(30)->format('H:i:s'),
            'status' => 'confirmed',
        ]);

        $feature = Feature::create([
            'name' => 'الفيديوهات التعريفية القصيرة',
            'key' => 'clinic-stories-video',
            'price' => 0,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $feature->id,
            'is_enabled' => true,
            'price' => 0,
        ]);

        // The store pages are gated on the clinic-store feature too.
        $storeFeature = Feature::firstOrCreate(['key' => 'clinic-store'], [
            'name' => 'متجر العيادة',
            'price' => 0,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);
        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $storeFeature->id,
            'is_enabled' => true,
            'price' => 0,
        ]);

        $this->token = $this->doctor->createToken('bilingual-media-qa', [
            'guard:clinic_staff',
            'clinic:'.$this->clinic->id,
        ])->plainTextToken;
    }

    public function test_store_products_persist_english_fields_and_update_non_destructively(): void
    {
        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->postJson('/mobile/doctor-admin/store-products', [
                'name' => 'جهاز قياس الضغط',
                'name_en' => '  Blood Pressure Monitor  ',
                'category' => 'أجهزة قياس',
                'category_en' => 'Measurement Devices',
                'description_en' => 'Digital blood pressure monitor.',
                'features_en' => "Large display\nMemory for 60 readings",
                'price' => '450',
                'stock' => 12,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $product = StoreProduct::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic->id)
            ->where('name', 'جهاز قياس الضغط')
            ->firstOrFail();

        $this->assertSame('Blood Pressure Monitor', $product->name_en);
        $this->assertSame('Measurement Devices', $product->category_en);
        $this->assertSame('Digital blood pressure monitor.', $product->description_en);
        $this->assertSame(['Large display', 'Memory for 60 readings'], $product->features_en);

        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->postJson('/mobile/doctor-admin/store-products/'.$product->id.'/update', [
                'price' => '500',
                'stock' => 10,
            ])
            ->assertOk();

        $product->refresh();
        $this->assertSame('Blood Pressure Monitor', $product->name_en);
        $this->assertSame('Measurement Devices', $product->category_en);
        $this->assertSame('Digital blood pressure monitor.', $product->description_en);
        $this->assertSame(['Large display', 'Memory for 60 readings'], $product->features_en);

        // Blank English input must sanitize to null instead of an empty string.
        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->postJson('/mobile/doctor-admin/store-products/'.$product->id.'/update', [
                'price' => '500',
                'stock' => 10,
                'name_en' => '   ',
                'features_en' => "\n  \n",
            ])
            ->assertOk();

        $product->refresh();
        $this->assertNull($product->name_en);
        $this->assertNull($product->features_en);
        $this->assertSame('Measurement Devices', $product->category_en);
    }

    public function test_qa_hub_and_staff_api_persist_english_fields_non_destructively(): void
    {
        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->postJson('/mobile/doctor-admin/qa', [
                'question' => 'ما هي الجرعة المناسبة؟',
                'question_en' => 'What is the correct dose?',
                'answer' => 'حسب إرشادات الطبيب.',
                'answer_en' => 'Follow the doctor instructions.',
                'doctor_note_en' => 'Review after one week.',
                'tags_en' => "dose\ntreatment",
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $faq = QaQuestion::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic->id)
            ->where('question', 'ما هي الجرعة المناسبة؟')
            ->firstOrFail();

        $this->assertSame('What is the correct dose?', $faq->question_en);
        $this->assertSame('Follow the doctor instructions.', $faq->answer_en);
        $this->assertSame('Review after one week.', $faq->doctor_note_en);
        $this->assertSame(['dose', 'treatment'], $faq->tags_en);

        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->postJson('/mobile/doctor-admin/qa/'.$faq->id.'/update-answer', [
                'answer' => 'إجابة عربية محدثة.',
            ])
            ->assertOk();

        $faq->refresh();
        $this->assertSame('Follow the doctor instructions.', $faq->answer_en);
        $this->assertSame('Review after one week.', $faq->doctor_note_en);
        $this->assertSame(['dose', 'treatment'], $faq->tags_en);

        Sanctum::actingAs($this->doctor, ['clinic:'.$this->clinic->id]);

        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/staff/qa/faqs', [
                'question' => 'سؤال عبر واجهة الطاقم',
                'question_en' => 'Staff API question',
                'answer' => 'إجابة عبر واجهة الطاقم',
                'answer_en' => 'Staff API answer',
                'details_en' => 'Optional details',
                'doctor_note_en' => 'Staff note',
                'tags_en' => ['api', 'faq'],
            ])
            ->assertCreated();

        $apiFaq = QaQuestion::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic->id)
            ->where('question', 'سؤال عبر واجهة الطاقم')
            ->firstOrFail();

        $this->assertSame('Staff API answer', $apiFaq->answer_en);
        $this->assertSame(['api', 'faq'], $apiFaq->tags_en);

        $this->withHeaders($this->apiHeaders())
            ->patchJson('/api/v1/staff/qa/'.$apiFaq->id.'/answer', [
                'answer' => 'إجابة عربية محدثة عبر API',
            ])
            ->assertOk();

        $apiFaq->refresh();
        $this->assertSame('Staff API answer', $apiFaq->answer_en);
        $this->assertSame('Staff note', $apiFaq->doctor_note_en);

        // Blank English input on a subsequent API edit clears only the sent field.
        $this->withHeaders($this->apiHeaders())
            ->patchJson('/api/v1/staff/qa/'.$apiFaq->id.'/answer', [
                'answer' => 'إجابة عربية أخيرة',
                'answer_en' => '   ',
            ])
            ->assertOk();

        $apiFaq->refresh();
        $this->assertNull($apiFaq->answer_en);
        $this->assertSame('Staff note', $apiFaq->doctor_note_en);
    }

    public function test_video_categories_persist_english_name_non_destructively(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:'.$this->clinic->id]);

        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/clinic-video-categories', [
                'name' => 'نصائح عامة',
                'name_en' => '  General Tips  ',
            ])
            ->assertCreated();

        $category = VideoCategory::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic->id)
            ->where('name', 'نصائح عامة')
            ->firstOrFail();

        $this->assertSame('General Tips', $category->name_en);

        $this->withHeaders($this->apiHeaders())
            ->putJson('/api/v1/clinic-video-categories/'.$category->id, [
                'name' => 'نصائح عامة محدثة',
            ])
            ->assertOk();

        $this->assertSame('General Tips', $category->refresh()->name_en);

        $this->withHeaders($this->apiHeaders())
            ->putJson('/api/v1/clinic-video-categories/'.$category->id, [
                'name' => 'نصائح عامة محدثة',
                'name_en' => '   ',
            ])
            ->assertOk();

        $this->assertNull($category->refresh()->name_en);
    }

    public function test_clinic_videos_and_stories_persist_english_fields(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:'.$this->clinic->id]);

        $this->withHeaders($this->apiHeaders())
            ->post('/api/v1/clinic-videos', [
                'video' => UploadedFile::fake()->create('clinic-tour.mp4', 2000, 'video/mp4'),
                'title' => 'جولة بالعيادة',
                'title_en' => '  Clinic Tour  ',
                'description' => 'وصف عربي',
                'description_en' => 'English clinic tour description',
                'hashtags_en' => "tour\nclinic",
                'duration_seconds' => 30,
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $video = ClinicVideo::where('clinic_id', $this->clinic->id)->firstOrFail();
        $this->assertSame('Clinic Tour', $video->title_en);
        $this->assertSame('English clinic tour description', $video->description_en);
        $this->assertSame(['tour', 'clinic'], $video->hashtags_en);

        $this->withHeaders($this->apiHeaders())
            ->post('/api/v1/doctor/stories', [
                'video' => UploadedFile::fake()->create('story.mp4', 2000, 'video/mp4'),
                'title' => 'حالة اليوم',
                'title_en' => 'Today Story',
                'duration_seconds' => 20,
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $story = Story::where('clinic_id', $this->clinic->id)->firstOrFail();
        $this->assertSame('Today Story', $story->title_en);
    }

    public function test_patient_diet_instructions_persist_english_fields(): void
    {
        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->post('/mobile/doctor-admin/patients/'.$this->patient->id.'/diet-instructions', [
                'category' => 'الحمية والتغذية',
                'category_en' => 'Nutrition',
                'title' => 'نظام غذائي متوازن',
                'title_en' => 'Balanced Diet',
                'summary' => 'ملخص عربي',
                'summary_en' => 'English summary',
                'tips' => "شرب الماء\nالمشي يومياً",
                'tips_en' => "Drink water\nWalk daily",
                'color' => 'emerald',
            ])
            ->assertRedirect();

        $this->patient->refresh();
        $instructions = $this->patient->notes['care_instructions'] ?? [];
        $this->assertCount(1, $instructions);
        $instruction = $instructions[0];

        $this->assertSame('Balanced Diet', $instruction['title_en']);
        $this->assertSame('English summary', $instruction['summary_en']);
        $this->assertSame('Nutrition', $instruction['category_en']);
        $this->assertSame(['Drink water', 'Walk daily'], $instruction['tips_en']);
    }

    public function test_doctor_admin_media_qa_views_hide_english_inputs_when_bilingual_disabled(): void
    {
        $this->setBilingualContent(false);

        foreach ($this->bilingualViewFields() as $path => $fieldIds) {
            $response = $this->actingAs($this->doctor, 'staff')
                ->withSession($this->doctorSession())
                ->get($path);

            $response->assertOk();

            foreach ($fieldIds as $fieldId) {
                $response->assertDontSee('id="'.$fieldId.'"', false);
            }
        }
    }

    public function test_doctor_admin_media_qa_views_reveal_english_inputs_when_bilingual_enabled(): void
    {
        $this->setBilingualContent(true);

        foreach ($this->bilingualViewFields() as $path => $fieldIds) {
            $response = $this->actingAs($this->doctor, 'staff')
                ->withSession($this->doctorSession())
                ->get($path);

            $response->assertOk();

            foreach ($fieldIds as $fieldId) {
                $response->assertSee('id="'.$fieldId.'"', false);
            }

            $response->assertSee('dir="ltr"', false);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function bilingualViewFields(): array
    {
        return [
            '/mobile/doctor-admin/store-products' => [
                'new-product-name-en',
                'new-product-cat-en',
                'new-product-description-en',
                'new-product-features-en',
                'edit-product-name-en',
            ],
            '/mobile/doctor-admin/qa-management' => ['edit-faq-answer-en'],
            '/mobile/doctor-admin/video-categories' => ['category-name-en-input'],
            '/mobile/doctor-admin/videos-upload' => [
                'video-title-en',
                'video-description-en',
                'video-hashtags-en',
            ],
            '/mobile/doctor-admin/stories' => ['story-title-en'],
            '/mobile/doctor-admin/patients/'.$this->patient->id.'/diet-instructions' => [
                'diet-category-en',
                'diet-title-en',
                'diet-summary-en',
                'diet-tips-en',
            ],
        ];
    }

    private function setBilingualContent(bool $enabled): void
    {
        DB::table('clinic_settings')->updateOrInsert(
            [
                'clinic_id' => $this->clinic->id,
                'key' => ClinicFeatureService::SETTING_BILINGUAL_CONTENT,
            ],
            [
                'value' => $enabled ? '1' : '0',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        ClinicFeatureService::forgetClinicCaches($this->clinic->id, $this->clinic->slug);
        Cache::flush();
    }

    private function doctorSession(): array
    {
        return [
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ];
    }

    private function apiHeaders(): array
    {
        return [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer '.$this->token,
            'X-Clinic-ID' => (string) $this->clinic->id,
        ];
    }
}
