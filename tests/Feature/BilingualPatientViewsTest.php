<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\InAppBanner;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Service;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\ClinicPolicy;
use Modules\Clinic\Models\StoreProduct;
use Modules\Patient\Models\QaCategory;
use Modules\Patient\Models\QaQuestion;
use Tests\TestCase;

class BilingualPatientViewsTest extends TestCase
{
    use RefreshDatabase;

    private Specialty $specialty;

    private Clinic $clinic;

    private Branch $branch;

    private ClinicStaff $doctor;

    private Patient $patient;

    private Category $category;

    private Service $service;

    private StoreProduct $product;

    private QaCategory $qaCategory;

    private QaQuestion $question;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['clinicapps.multi_language_enabled' => true]);
        $this->ensureStoreSchema();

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
        $this->doctor->branches()->sync([$this->branch->id]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض الاختبار',
            'phone' => '01090000113',
            'status' => 'active',
            'notes' => [
                'care_instructions' => [
                    [
                        'id' => 1,
                        'title' => 'خطة الرعاية',
                        'title_en' => 'Care Plan',
                        'summary' => 'ملخص الخطة',
                        'summary_en' => 'Care plan summary',
                        'tips' => ['تناول الدواء'],
                        'tips_en' => ['Take your medication'],
                        'category' => 'الحمية والتغذية',
                        'category_en' => 'Diet & Nutrition',
                    ],
                ],
            ],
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

        $this->product = StoreProduct::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'جهاز قياس الضغط',
            'name_en' => 'Blood Pressure Monitor',
            'category' => 'أجهزة قياس',
            'category_en' => 'Measurement Devices',
            'description' => 'جهاز رقمي لقياس الضغط',
            'description_en' => 'Digital blood pressure monitor',
            'features' => ['شاشة كبيرة'],
            'features_en' => ['Large display'],
            'price' => 450,
            'stock' => 10,
            'is_visible' => true,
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

        ClinicPolicy::create([
            'clinic_id' => $this->clinic->id,
            'type' => ClinicPolicy::TYPE_PRIVACY,
            'title' => 'سياسة الخصوصية',
            'title_en' => 'Privacy Policy',
            'content' => 'محتوى الخصوصية',
            'content_en' => 'Privacy content',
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

        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'service_id' => $this->service->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => today()->addDay()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        $this->enableClinicFeatures();
    }

    protected function tearDown(): void
    {
        config(['clinicapps.multi_language_enabled' => false]);
        Cache::flush();

        parent::tearDown();
    }

    public function test_patient_mobile_web_routes_render_english_database_content(): void
    {
        $this->actingAs($this->patient, 'patient');

        $this->get($this->uri('/mobile/home'))
            ->assertOk()
            ->assertSee('Noor Clinic')
            ->assertSee('Dr. Ahmed Salem')
            ->assertSee('Clinic Banner')
            ->assertSee('Main Branch')
            ->assertSee('Cairo');

        $this->get($this->uri('/mobile/doctor-profile'))
            ->assertOk()
            ->assertSee('Dr. Ahmed Salem')
            ->assertSee('Cardiology Consultant')
            ->assertSee('Cardiology Fellowship')
            ->assertSee('Doctor biography')
            ->assertSee('Cardiology Consultation')
            ->assertSee('Main Branch')
            ->assertSee('Cairo');

        $this->get($this->uri('/mobile/booking'))
            ->assertOk()
            ->assertSee('Cardiology Consultation')
            ->assertSee('Main Branch')
            ->assertSee('Dr. Ahmed Salem');

        $this->get($this->uri('/mobile/store'))
            ->assertOk()
            ->assertSee('Blood Pressure Monitor')
            ->assertSee('Measurement Devices');

        $this->get($this->uri('/mobile/telehealth/qa'))
            ->assertOk()
            ->assertSee('What is the question?')
            ->assertSee('Doctor answer')
            ->assertSee('General Questions')
            // A published answer can be liked, never shared (user decision).
            ->assertSee('btn-faq-like', false)
            ->assertDontSee('btn-copy-answer', false);

        $this->get($this->uri('/mobile/profile/diet-instructions'))
            ->assertOk()
            ->assertSee('Care Plan')
            ->assertSee('Care plan summary')
            ->assertSee('Take your medication')
            ->assertSee('Diet & Nutrition');

        $this->get($this->uri('/mobile/profile/terms'))
            ->assertOk()
            ->assertSee('Terms and Conditions')
            ->assertSee('Terms content')
            ->assertSee('Privacy Policy')
            ->assertSee('Privacy content');
    }

    public function test_missing_english_database_content_falls_back_to_arabic(): void
    {
        $this->clinic->update([
            'name_en' => null,
            'doctor_name_en' => null,
        ]);
        $this->branch->update(['name_en' => null, 'address_en' => null]);
        $this->doctor->update([
            'name_en' => null,
            'title_en' => null,
            'specialty_en' => null,
            'featured_certificate_en' => null,
            'bio_en' => null,
        ]);
        $this->service->update([
            'title_en' => null,
            'description_en' => null,
            'estimated_duration_en' => null,
            'instructions_en' => null,
        ]);
        $this->category->update(['name_en' => null]);
        $this->product->update([
            'name_en' => null,
            'category_en' => null,
            'description_en' => null,
            'features_en' => null,
        ]);
        $this->qaCategory->update(['name_en' => null]);
        $this->question->update([
            'question_en' => null,
            'answer_en' => null,
            'doctor_note_en' => null,
            'tags_en' => null,
        ]);
        InAppBanner::query()->where('clinic_id', $this->clinic->id)->update([
            'title_en' => null,
            'subtitle_en' => null,
            'badge_text_en' => null,
        ]);
        ClinicPolicy::withoutGlobalScopes()->where('clinic_id', $this->clinic->id)->update([
            'title_en' => null,
            'content_en' => null,
        ]);
        $this->patient->update([
            'notes' => [
                'care_instructions' => [[
                    'id' => 1,
                    'title' => 'خطة الرعاية',
                    'title_en' => null,
                    'summary' => 'ملخص الخطة',
                    'summary_en' => null,
                    'tips' => ['تناول الدواء'],
                    'tips_en' => null,
                    'category' => 'الحمية والتغذية',
                    'category_en' => null,
                ]],
            ],
        ]);
        Cache::flush();

        $this->actingAs($this->patient, 'patient');

        $this->get($this->uri('/mobile/home'))
            ->assertOk()
            ->assertSee('عيادة النور')
            ->assertSee('الفرع الرئيسي')
            ->assertSee('بانر العيادة');

        $this->get($this->uri('/mobile/doctor-profile'))
            ->assertOk()
            ->assertSee('د. أحمد سالم')
            ->assertSee('استشاري القلب')
            ->assertSee('زمالة القلب')
            ->assertSee('سيرة الطبيب')
            ->assertSee('استشارة قلب');

        $this->get($this->uri('/mobile/store'))
            ->assertOk()
            ->assertSee('جهاز قياس الضغط')
            ->assertSee('أجهزة قياس');

        $this->get($this->uri('/mobile/telehealth/qa'))
            ->assertOk()
            ->assertSee('ما هو السؤال؟')
            ->assertSee('إجابة الطبيب')
            ->assertSee('أسئلة عامة');

        $this->get($this->uri('/mobile/profile/diet-instructions'))
            ->assertOk()
            ->assertSee('خطة الرعاية')
            ->assertSee('ملخص الخطة')
            ->assertSee('تناول الدواء')
            ->assertSee('الحمية والتغذية');

        $this->get($this->uri('/mobile/profile/terms'))
            ->assertOk()
            ->assertSee('الشروط والأحكام')
            ->assertSee('محتوى الشروط')
            ->assertSee('سياسة الخصوصية')
            ->assertSee('محتوى الخصوصية');
    }

    public function test_arabic_locale_and_disabled_flag_render_arabic_database_content(): void
    {
        $this->actingAs($this->patient, 'patient');

        $this->get($this->uri('/mobile/home', 'ar'))
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl"', false)
            ->assertSee('عيادة النور')
            ->assertSee('بانر العيادة');

        $this->get($this->uri('/mobile/doctor-profile', 'ar'))
            ->assertOk()
            ->assertSee('د. أحمد سالم')
            ->assertSee('استشاري القلب')
            ->assertSee('استشارة قلب');

        $this->get($this->uri('/mobile/booking', 'ar'))
            ->assertOk()
            ->assertSee('استشارة قلب')
            ->assertSee('الفرع الرئيسي');

        $this->get($this->uri('/mobile/store', 'ar'))
            ->assertOk()
            ->assertSee('جهاز قياس الضغط')
            ->assertSee('أجهزة قياس');

        $this->get($this->uri('/mobile/telehealth/qa', 'ar'))
            ->assertOk()
            ->assertSee('ما هو السؤال؟')
            ->assertSee('إجابة الطبيب');

        $this->get($this->uri('/mobile/profile/diet-instructions', 'ar'))
            ->assertOk()
            ->assertSee('خطة الرعاية')
            ->assertSee('ملخص الخطة');

        $this->get($this->uri('/mobile/profile/terms', 'ar'))
            ->assertOk()
            ->assertSee('الشروط والأحكام')
            ->assertSee('محتوى الشروط');

        // Disabling the global flag must force Arabic even when ?lang=en is requested.
        config(['clinicapps.multi_language_enabled' => false]);
        Cache::flush();

        $this->get($this->uri('/mobile/home', 'en'))
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl"', false)
            ->assertSee('عيادة النور')
            ->assertDontSee('Noor Clinic');
    }

    public function test_store_checkout_snapshots_english_product_name_and_preserves_localized_history(): void
    {
        $this->actingAs($this->patient, 'patient');

        $this->postJson('/mobile/store/cart/items', [
            'clinic_id' => $this->clinic->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
        ])->assertOk()->assertJsonPath('success', true);

        $checkout = $this->postJson('/mobile/store/checkout', [
            'clinic_id' => $this->clinic->id,
            'customer_name' => $this->patient->name,
            'customer_phone' => $this->patient->phone,
            'delivery_address' => 'Cairo',
        ]);

        $checkout->assertOk()->assertJsonPath('success', true);
        $orderNumber = (string) $checkout->json('order.id');
        $this->assertNotSame('', $orderNumber);

        $orderId = \Modules\Clinic\Models\StoreOrder::where('order_number', $orderNumber)->value('id');
        $this->assertDatabaseHas('clinic_store_order_items', [
            'order_id' => $orderId,
            'product_id' => $this->product->id,
            'product_name' => 'جهاز قياس الضغط',
            'product_name_en' => 'Blood Pressure Monitor',
            'quantity' => 2,
        ]);

        // Mutating the source catalog must not rewrite the historical order snapshot.
        $this->product->update([
            'name' => 'جهاز قياس ضغط محدث',
            'name_en' => 'Updated Blood Pressure Monitor',
        ]);

        $this->get('/mobile/store/order-tracking?'.http_build_query([
            'clinic_id' => $this->clinic->id,
            'order_id' => $orderNumber,
            'lang' => 'en',
        ]))
            ->assertOk()
            ->assertSee('Blood Pressure Monitor')
            ->assertDontSee('Updated Blood Pressure Monitor');
    }

    private function uri(string $path, string $lang = 'en'): string
    {
        return $path.'?'.http_build_query([
            'clinic_id' => $this->clinic->id,
            'lang' => $lang,
        ]);
    }

    private function enableClinicFeatures(): void
    {
        foreach (['online-booking', 'video-consultations', 'health-tracker', 'clinic-store'] as $featureKey) {
            $feature = Feature::firstOrCreate(
                ['key' => $featureKey],
                [
                    'name' => $featureKey,
                    'description' => $featureKey,
                    'price' => 0,
                    'price_type' => 'monthly',
                    'is_active' => true,
                ]
            );

            ClinicFeature::firstOrCreate(
                ['clinic_id' => $this->clinic->id, 'feature_id' => $feature->id],
                ['price' => 0, 'is_enabled' => true, 'is_active' => true]
            );
        }

        Cache::flush();
    }

    private function ensureStoreSchema(): void
    {
        if (! Schema::hasTable('clinic_store_products')) {
            $this->artisan('migrate', [
                '--path' => 'Modules/Clinic/database/migrations/tenant/2026_10_29_000002_create_clinic_store_tables.php',
            ]);
        }

        if (Schema::hasTable('clinic_store_order_items') && ! Schema::hasColumn('clinic_store_order_items', 'product_name_en')) {
            $this->artisan('migrate', [
                '--path' => 'Modules/Clinic/database/migrations/tenant/2026_12_03_000001_add_english_columns_to_tenant_clinic_tables.php',
            ]);
        }
    }
}
