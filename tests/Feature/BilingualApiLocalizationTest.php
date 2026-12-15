<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppVersion;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicStaff;
use App\Models\InAppBanner;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\Category;
use App\Models\Service;
use App\Models\Story;
use App\Models\VideoCategory;
use App\Models\ClinicVideo;
use App\Models\QaQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Modules\Clinic\Models\ClinicPolicy;
use Modules\Clinic\Services\ClinicFeatureService;
use Modules\Patient\Models\QaCategory;
use Tests\TestCase;

class BilingualApiLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private Branch $branch;

    private Specialty $specialty;

    private Patient $patient;

    private ClinicStaff $doctor;

    private Category $category;

    private Service $service;

    private VideoCategory $videoCategory;

    private ClinicVideo $video;

    private Story $story;

    private QaCategory $qaCategory;

    private QaQuestion $question;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['clinicapps.multi_language_enabled' => true]);

        $this->specialty = Specialty::create([
            'name' => 'أمراض القلب',
            'name_en' => 'Cardiology',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $this->specialty->id,
            'name' => 'عيادة النور',
            'name_en' => 'Noor Clinic',
            'doctor_name' => 'د. أحمد سالم',
            'doctor_name_en' => 'Dr. Ahmed Salem',
            'description' => 'وصف العيادة',
            'description_en' => 'Clinic description',
            'doctor_phone' => '01090000111',
            'primary_color' => '#0284c7',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'تطبيق النور',
            'app_name_en' => 'Noor App',
            'primary_color' => '#0284c7',
            'secondary_color' => '#0d9488',
            'android_package_name' => 'com.noor.clinic',
            'ios_bundle_id' => 'com.noor.clinic.ios',
            'version' => '1.0.0',
            'build_number' => 1,
            'status' => 'ready',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'name_en' => 'Main Branch',
            'address' => 'القاهرة',
            'address_en' => 'Cairo',
            'phone' => '01090000112',
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب مالك',
            'name_en' => 'Doctor Owner',
            'is_default' => true,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. أحمد سالم',
            'name_en' => 'Dr. Ahmed Salem',
            'title' => 'استشاري القلب',
            'title_en' => 'Cardiology Consultant',
            'specialty' => 'أمراض القلب',
            'specialty_en' => 'Cardiology',
            'featured_certificate' => 'زمالة القلب',
            'featured_certificate_en' => 'Cardiology Fellowship',
            'bio' => 'سيرة الطبيب',
            'bio_en' => 'Doctor biography',
            'experience_years' => 15,
            'phone' => '01090000111',
            'password' => bcrypt('password123'),
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        $this->doctor->certificates()->create([
            'clinic_id' => $this->clinic->id,
            'name' => 'بكالوريوس الطب',
            'name_en' => 'Bachelor of Medicine',
            'institution' => 'جامعة القاهرة',
            'institution_en' => 'Cairo University',
            'year' => 2010,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض الاختبار',
            'phone' => '01090000113',
            'status' => 'active',
        ]);

        $this->category = Category::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'تصنيف الخدمات',
            'name_en' => 'Services Category',
        ]);

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'category_id' => $this->category->id,
            'title' => 'استشارة قلب',
            'title_en' => 'Cardiology Consultation',
            'estimated_duration' => '30 دقيقة',
            'estimated_duration_en' => '30 minutes',
            'description' => 'وصف الخدمة',
            'description_en' => 'Service description',
            'instructions' => 'تعليمات التحضير',
            'instructions_en' => 'Preparation instructions',
            'price' => 200,
            'is_active' => true,
        ]);

        $this->videoCategory = VideoCategory::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'نصائح طبية',
            'name_en' => 'Medical Tips',
        ]);

        $this->video = ClinicVideo::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'video_category_id' => $this->videoCategory->id,
            'title' => 'فيديو تعريفي',
            'title_en' => 'Intro Video',
            'description' => 'وصف الفيديو',
            'description_en' => 'Video description',
            'hashtags' => ['#صحة'],
            'hashtags_en' => ['#health'],
            'video_path' => 'clinic_videos/test.mp4',
            'duration_seconds' => 30,
            'uploaded_at' => now(),
            'expires_at' => now()->addDay(),
        ]);

        $this->story = Story::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'title' => 'ستوري العيادة',
            'title_en' => 'Clinic Story',
            'video_path' => 'stories/test.mp4',
            'duration_seconds' => 15,
            'uploaded_at' => now(),
            'expires_at' => now()->addDay(),
        ]);

        $this->qaCategory = QaCategory::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أسئلة عامة',
            'name_en' => 'General Questions',
            'slug' => 'general',
            'is_active' => true,
        ]);

        $this->question = QaQuestion::create([
            'clinic_id' => $this->clinic->id,
            'doctor_id' => $this->doctor->id,
            'category_id' => $this->qaCategory->id,
            'question' => 'ما هو السؤال؟',
            'question_en' => 'What is the question?',
            'details' => 'تفاصيل السؤال',
            'details_en' => 'Question details',
            'answer' => 'إجابة الطبيب',
            'answer_en' => 'Doctor answer',
            'doctor_note' => 'ملاحظة الطبيب',
            'doctor_note_en' => 'Doctor note',
            'tags' => ['وسم'],
            'tags_en' => ['tag'],
            'status' => 'answered',
            'is_published' => true,
            'is_anonymous' => true,
            'published_at' => now(),
        ]);

        ClinicPolicy::create([
            'clinic_id' => $this->clinic->id,
            'type' => ClinicPolicy::TYPE_TERMS,
            'title' => 'الشروط والأحكام',
            'title_en' => 'Terms and Conditions',
            'content' => 'محتوى الشروط',
            'content_en' => 'Terms content',
        ]);

        InAppBanner::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'بانر العيادة',
            'title_en' => 'Clinic Banner',
            'subtitle' => 'عنوان فرعي',
            'subtitle_en' => 'Banner subtitle',
            'badge_text' => 'شارة',
            'badge_text_en' => 'Badge',
            'is_active' => true,
            'display_order' => 1,
        ]);

        AppVersion::create([
            'platform' => 'android',
            'app_type' => 'patient',
            'min_supported_version' => '1.0.0',
            'latest_version' => '1.1.0',
            'is_force_update' => false,
            'is_active' => true,
            'update_title' => 'تحديث متوفر',
            'update_title_en' => 'Update Available',
            'update_message' => 'يرجى التحديث',
            'update_message_en' => 'Please update the app',
        ]);
    }

    protected function tearDown(): void
    {
        config(['clinicapps.multi_language_enabled' => false]);
        Cache::flush();

        parent::tearDown();
    }

    public function test_set_api_locale_works_end_to_end_on_real_api_routes(): void
    {
        $byQuery = $this->getJson('/api/v1/clinic-app/config?clinic_id='.$this->clinic->id.'&lang=en');
        $byQuery->assertOk()->assertJsonPath('clinic.name', 'Noor Clinic');

        $byHeader = $this->withHeader('Accept-Language', 'en-US,en;q=0.9')
            ->getJson('/api/v1/clinic-app/config?clinic_id='.$this->clinic->id);
        $byHeader->assertOk()->assertJsonPath('clinic.name', 'Noor Clinic');

        $arabic = $this->getJson('/api/v1/clinic-app/config?clinic_id='.$this->clinic->id.'&lang=ar');
        $arabic->assertOk()->assertJsonPath('clinic.name', 'عيادة النور');

        config(['clinicapps.multi_language_enabled' => false]);
        Cache::flush();

        $forcedArabic = $this->getJson('/api/v1/clinic-app/config?clinic_id='.$this->clinic->id.'&lang=en');
        $forcedArabic->assertOk()
            ->assertJsonPath('clinic.name', 'عيادة النور')
            ->assertJsonPath('multi_language_enabled', false);
    }

    public function test_clinic_app_config_localizes_clinic_and_app_name(): void
    {
        $response = $this->getJson('/api/v1/clinic-app/config?clinic_id='.$this->clinic->id.'&lang=en');

        $response->assertOk()
            ->assertJsonPath('clinic.name', 'Noor Clinic')
            ->assertJsonPath('clinic.doctor_name', 'Dr. Ahmed Salem')
            ->assertJsonPath('clinic.description', 'Clinic description')
            ->assertJsonPath('clinic.specialty', 'Cardiology')
            ->assertJsonPath('app_config.app_name', 'Noor App');
    }

    public function test_patient_doctor_profile_localizes_localizable_fields_and_certificates(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor?lang=en');

        $response->assertOk()
            ->assertJsonPath('data.name', 'Dr. Ahmed Salem')
            ->assertJsonPath('data.title', 'Cardiology Consultant')
            ->assertJsonPath('data.specialty', 'Cardiology')
            ->assertJsonPath('data.featured_certificate', 'Cardiology Fellowship')
            ->assertJsonPath('data.bio', 'Doctor biography')
            ->assertJsonPath('data.certificates.0.name', 'Bachelor of Medicine')
            ->assertJsonPath('data.certificates.0.institution', 'Cairo University');

        $arabic = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor?lang=ar');

        $arabic->assertOk()
            ->assertJsonPath('data.name', 'د. أحمد سالم')
            ->assertJsonPath('data.title', 'استشاري القلب')
            ->assertJsonPath('data.certificates.0.name', 'بكالوريوس الطب');
    }

    public function test_patient_branches_localize_name_and_address(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/branches?lang=en');

        $response->assertOk()
            ->assertJsonPath('data.0.name', 'Main Branch')
            ->assertJsonPath('data.0.address', 'Cairo');

        $arabic = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/branches?lang=ar');

        $arabic->assertOk()
            ->assertJsonPath('data.0.name', 'الفرع الرئيسي')
            ->assertJsonPath('data.0.address', 'القاهرة');
    }

    public function test_services_and_categories_localize_nested_relations(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);

        $services = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/services?lang=en');

        $services->assertOk()
            ->assertJsonPath('data.0.title', 'Cardiology Consultation')
            ->assertJsonPath('data.0.estimated_duration', '30 minutes')
            ->assertJsonPath('data.0.description', 'Service description')
            ->assertJsonPath('data.0.instructions', 'Preparation instructions')
            ->assertJsonPath('data.0.category.name', 'Services Category')
            ->assertJsonPath('data.0.branch.name', 'Main Branch');

        $categories = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/categories?lang=en');

        $categories->assertOk()
            ->assertJsonPath('data.0.name', 'Services Category')
            ->assertJsonPath('data.0.services.0.title', 'Cardiology Consultation');

        $arabic = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/services?lang=ar');

        $arabic->assertOk()
            ->assertJsonPath('data.0.title', 'استشارة قلب')
            ->assertJsonPath('data.0.category.name', 'تصنيف الخدمات');
    }

    public function test_clinic_videos_and_stories_localize(): void
    {
        // Stories are a package feature: this clinic has it (the lock itself is tested elsewhere).
        $this->enableClinicFeatureKeys((int) $this->clinic->id, ['clinic-stories-video']);
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);

        $videos = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/clinic-videos?lang=en');

        $videos->assertOk()
            ->assertJsonPath('data.videos.0.title', 'Intro Video')
            ->assertJsonPath('data.videos.0.description', 'Video description')
            ->assertJsonPath('data.videos.0.hashtags.0', '#health')
            ->assertJsonPath('data.videos.0.branch_name', 'Main Branch')
            ->assertJsonPath('data.videos.0.category_name', 'Medical Tips')
            ->assertJsonPath('data.videos.0.category.name', 'Medical Tips')
            ->assertJsonPath('data.categories.0.name', 'Medical Tips');

        $stories = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/stories?lang=en');

        $stories->assertOk()
            ->assertJsonPath('data.0.title', 'Clinic Story')
            ->assertJsonPath('data.0.branch_name', 'Main Branch');

        $arabic = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/clinic-videos?lang=ar');

        $arabic->assertOk()
            ->assertJsonPath('data.videos.0.title', 'فيديو تعريفي')
            ->assertJsonPath('data.videos.0.category_name', 'نصائح طبية');
    }

    public function test_qa_payloads_localize_without_weakening_anonymous_masking(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/qa/faqs?lang=en');

        $response->assertOk()
            ->assertJsonPath('data.0.q', 'What is the question?')
            ->assertJsonPath('data.0.a', 'Doctor answer')
            ->assertJsonPath('data.0.doctor_note', 'Doctor note')
            ->assertJsonPath('data.0.tags.0', 'tag')
            ->assertJsonPath('data.0.category_name', 'General Questions');

        // Patient-facing QA payloads must never expose patient identity.
        $this->assertArrayNotHasKey('patient', $response->json('data.0'));
        $this->assertArrayNotHasKey('patient_id', $response->json('data.0'));

        $categories = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/qa/categories?lang=en');

        $categories->assertOk();
        $general = collect($categories->json('data'))->firstWhere('slug', 'general');
        $this->assertNotNull($general);
        $this->assertSame('General Questions', $general['name']);

        $arabic = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/qa/faqs?lang=ar');

        $arabic->assertOk()
            ->assertJsonPath('data.0.q', 'ما هو السؤال؟')
            ->assertJsonPath('data.0.a', 'إجابة الطبيب');
    }

    public function test_mobile_banners_localize(): void
    {
        $response = $this->getJson('/api/v1/mobile/banners?clinic_id='.$this->clinic->id.'&lang=en');

        $response->assertOk()
            ->assertJsonPath('data.0.title', 'Clinic Banner')
            ->assertJsonPath('data.0.subtitle', 'Banner subtitle')
            ->assertJsonPath('data.0.badge_text', 'Badge');

        $arabic = $this->getJson('/api/v1/mobile/banners?clinic_id='.$this->clinic->id.'&lang=ar');

        $arabic->assertOk()
            ->assertJsonPath('data.0.title', 'بانر العيادة')
            ->assertJsonPath('data.0.subtitle', 'عنوان فرعي');
    }

    public function test_public_terms_localize_title_content_and_clinic_identity(): void
    {
        $response = $this->getJson('/api/v1/public/terms?clinic_id='.$this->clinic->id.'&lang=en');

        $response->assertOk()
            ->assertJsonPath('data.title', 'Terms and Conditions')
            ->assertJsonPath('data.content', 'Terms content')
            ->assertJsonPath('data.clinic_name', 'Noor Clinic')
            ->assertJsonPath('data.doctor_name', 'Dr. Ahmed Salem');

        $arabic = $this->getJson('/api/v1/public/terms?clinic_id='.$this->clinic->id.'&lang=ar');

        $arabic->assertOk()
            ->assertJsonPath('data.title', 'الشروط والأحكام')
            ->assertJsonPath('data.content', 'محتوى الشروط')
            ->assertJsonPath('data.clinic_name', 'عيادة النور');
    }

    public function test_app_version_check_localizes_update_title_and_message(): void
    {
        $response = $this->getJson('/api/v1/app/version-check?platform=android&app_type=patient&version=1.0.0&lang=en');

        $response->assertOk()
            ->assertJsonPath('data.title', 'Update Available')
            ->assertJsonPath('data.message', 'Please update the app');

        $arabic = $this->getJson('/api/v1/app/version-check?platform=android&app_type=patient&version=1.0.0&lang=ar');

        $arabic->assertOk()
            ->assertJsonPath('data.title', 'تحديث متوفر')
            ->assertJsonPath('data.message', 'يرجى التحديث');
    }

    public function test_english_falls_back_to_arabic_when_translation_is_missing(): void
    {
        $this->doctor->update(['bio_en' => null]);
        $this->service->update(['instructions_en' => null]);
        $this->question->update(['answer_en' => null]);
        $this->clinic->update(['name_en' => null]);
        ClinicFeatureService::forgetClinicCaches((int) $this->clinic->id, $this->clinic->slug);

        $clinicConfig = $this->getJson('/api/v1/clinic-app/config?clinic_id='.$this->clinic->id.'&lang=en');
        $clinicConfig->assertOk()->assertJsonPath('clinic.name', 'عيادة النور');

        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);

        $doctor = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor?lang=en');
        $doctor->assertOk()->assertJsonPath('data.bio', 'سيرة الطبيب');

        $services = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/services?lang=en');
        $services->assertOk()->assertJsonPath('data.0.instructions', 'تعليمات التحضير');

        $qa = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/qa/faqs?lang=en');
        $qa->assertOk()->assertJsonPath('data.0.a', 'إجابة الطبيب');
    }
}
