<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middleware\SetApiLocale;
use App\Models\Clinic;
use App\Services\Admin\ClinicFeatureService;
use App\Support\LocalizationSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Modules\Appointment\Models\Service;
use Modules\Clinic\Models\StoreProduct;
use Modules\ClinicVideo\Models\ClinicVideo;
use Tests\TestCase;

class HasLocalizedAttributesTest extends TestCase
{
    use RefreshDatabase;

    private string $originalLocale;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalLocale = app()->getLocale();
        config(['clinicapps.multi_language_enabled' => true]);
    }

    protected function tearDown(): void
    {
        app()->setLocale($this->originalLocale);
        config(['clinicapps.multi_language_enabled' => false]);
        Cache::flush();

        parent::tearDown();
    }

    public function test_english_translation_is_returned_when_present(): void
    {
        $service = new Service(['title' => 'استشارة قلب', 'title_en' => 'Cardiology Consultation']);

        $this->assertSame('Cardiology Consultation', $service->localized('title', 'en'));
        $this->assertSame('Cardiology Consultation', $service->localized('title', 'en-US'));
    }

    public function test_english_null_or_whitespace_falls_back_to_arabic(): void
    {
        $service = new Service(['title' => 'استشارة قلب', 'title_en' => null]);
        $this->assertSame('استشارة قلب', $service->localized('title', 'en'));

        $whitespace = new Service(['title' => 'استشارة قلب', 'title_en' => "   \t\n"]);
        $this->assertSame('استشارة قلب', $whitespace->localized('title', 'en'));
    }

    public function test_arabic_locale_strictly_returns_base_value(): void
    {
        $service = new Service(['title' => 'استشارة قلب', 'title_en' => 'Cardiology Consultation']);

        $this->assertSame('استشارة قلب', $service->localized('title', 'ar'));
    }

    public function test_array_json_attributes_localize_with_fallback(): void
    {
        $product = new StoreProduct([
            'features' => ['عربي 1', 'عربي 2'],
            'features_en' => ['English 1'],
        ]);

        $this->assertSame(['English 1'], $product->localized('features', 'en'));
        $this->assertSame(['عربي 1', 'عربي 2'], $product->localized('features', 'ar'));

        $productWithoutEnglish = new StoreProduct(['features' => ['عربي 1']]);
        $this->assertSame(['عربي 1'], $productWithoutEnglish->localized('features', 'en'));

        $video = new ClinicVideo(['hashtags' => ['#طب'], 'hashtags_en' => ['#medicine']]);
        $this->assertSame(['#medicine'], $video->localized('hashtags', 'en'));

        $settings = new ClinicAppointmentSetting([
            'preparation_instructions' => ['title' => 'تحضير', 'items' => ['صيام']],
            'preparation_instructions_en' => ['title' => 'Preparation', 'items' => ['Fasting']],
        ]);
        $this->assertSame(['title' => 'Preparation', 'items' => ['Fasting']], $settings->localized('preparation_instructions', 'en'));

        $settingsWithoutEnglish = new ClinicAppointmentSetting([
            'preparation_instructions' => ['title' => 'تحضير'],
        ]);
        $this->assertSame(['title' => 'تحضير'], $settingsWithoutEnglish->localized('preparation_instructions', 'en'));
    }

    public function test_localize_for_edit_returns_both_variants(): void
    {
        $service = new Service(['title' => 'استشارة قلب', 'title_en' => 'Cardiology Consultation']);

        $this->assertSame([
            'ar' => 'استشارة قلب',
            'en' => 'Cardiology Consultation',
        ], $service->localizeForEdit('title'));
    }

    public function test_select_localized_expands_only_requested_columns(): void
    {
        $service = new Service;
        $columns = $service->localizedColumns(['id', 'title', 'price']);

        $this->assertSame(['id', 'title', 'title_en', 'price'], $columns);

        $sql = $service->newQuery()->selectLocalized(['id', 'title', 'price'])->toSql();

        $this->assertStringContainsString('title_en', $sql);
        $this->assertStringNotContainsString('description_en', $sql);
    }

    public function test_search_localized_matches_arabic_and_english_columns(): void
    {
        $query = (new Service)->newQuery()->searchLocalized('قلب', ['title', 'description']);
        $sql = $query->toSql();

        $this->assertStringContainsString('title', $sql);
        $this->assertStringContainsString('title_en', $sql);
        $this->assertStringContainsString('description', $sql);
        $this->assertStringContainsString('description_en', $sql);
        $this->assertCount(4, $query->getBindings());
    }

    public function test_localization_sanitizer_normalizes_blank_input(): void
    {
        $this->assertNull(LocalizationSanitizer::nullableString(null));
        $this->assertNull(LocalizationSanitizer::nullableString(''));
        $this->assertNull(LocalizationSanitizer::nullableString("   \n"));
        $this->assertSame('Dental Checkup', LocalizationSanitizer::nullableString('  Dental Checkup  '));

        $this->assertNull(LocalizationSanitizer::nullableArray(null));
        $this->assertNull(LocalizationSanitizer::nullableArray(['', '   ', null]));
        $this->assertSame(['A', 'B'], LocalizationSanitizer::nullableArray([' A ', '', 'B']));
    }

    public function test_set_api_locale_resolves_query_header_and_disabled_flag(): void
    {
        $middleware = new SetApiLocale;

        $request = Request::create('/api/v1/test?lang=en');
        $middleware->handle($request, static fn () => response('ok'));
        $this->assertSame('en', app()->getLocale());

        app()->setLocale('ar');
        $request = Request::create('/api/v1/test', 'GET', [], [], [], ['HTTP_ACCEPT_LANGUAGE' => 'en-US,en;q=0.9']);
        $middleware->handle($request, static fn () => response('ok'));
        $this->assertSame('en', app()->getLocale());

        config(['clinicapps.multi_language_enabled' => false]);
        app()->setLocale('en');
        $request = Request::create('/api/v1/test?lang=en');
        $middleware->handle($request, static fn () => response('ok'));
        $this->assertSame('ar', app()->getLocale());
    }

    public function test_bilingual_content_setting_defaults_false_and_respects_cache_invalidation(): void
    {
        $clinic = Clinic::create([
            'name' => 'عيادة الاختبار',
            'doctor_name' => 'د. اختبار',
            'doctor_phone' => '01000000001',
            'primary_color' => '#10b981',
        ]);

        $service = app(ClinicFeatureService::class);

        $this->assertFalse($service->isBilingualContentEnabled($clinic));

        DB::table('clinic_settings')->insert([
            'clinic_id' => $clinic->id,
            'key' => ClinicFeatureService::SETTING_BILINGUAL_CONTENT,
            'value' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        ClinicFeatureService::forgetClinicCaches($clinic->id);
        $this->assertTrue($service->isBilingualContentEnabled($clinic));

        DB::table('clinic_settings')
            ->where('clinic_id', $clinic->id)
            ->where('key', ClinicFeatureService::SETTING_BILINGUAL_CONTENT)
            ->update(['value' => '0']);

        // Cached value is retained until the clinic caches are explicitly invalidated.
        $this->assertTrue($service->isBilingualContentEnabled($clinic));

        ClinicFeatureService::forgetClinicCaches($clinic->id);
        $this->assertFalse($service->isBilingualContentEnabled($clinic));
    }

    public function test_bilingual_content_setting_falls_back_to_doctor_settings_json(): void
    {
        $clinic = Clinic::create([
            'name' => 'عيادة الاختبار الثاني',
            'doctor_name' => 'د. اختبار',
            'doctor_phone' => '01000000002',
            'primary_color' => '#0284c7',
        ]);

        DB::table('clinic_settings')->insert([
            'clinic_id' => $clinic->id,
            'key' => 'doctor_settings',
            'value' => json_encode([ClinicFeatureService::SETTING_BILINGUAL_CONTENT => true], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertTrue(app(ClinicFeatureService::class)->isBilingualContentEnabled($clinic));
    }

    public function test_central_and_tenant_english_columns_exist_after_migrations(): void
    {
        $expectations = [
            ['clinics', ['name_en', 'doctor_name_en', 'description_en']],
            ['specialties', ['name_en', 'description_en']],
            ['features', ['name_en', 'description_en']],
            ['packages', ['name_en', 'description_en']],
            ['permissions', ['name_en', 'description_en']],
            ['app_versions', ['update_title_en', 'update_message_en']],
            ['clinic_policies', ['title_en', 'content_en']],
            ['in_app_banners', ['title_en', 'subtitle_en', 'badge_text_en']],
            ['push_notification_templates', ['name_en', 'title_template_en', 'body_template_en']],
            ['platform_broadcasts', ['title_en', 'message_en']],
            ['mobile_patient_notifications', ['title_en', 'message_en', 'action_label_en']],
            ['clinic_apps', ['app_name_en', 'store_description_en', 'store_keywords_en']],
            ['branches', ['name_en', 'address_en']],
            ['roles', ['name_en']],
            ['clinic_staff', ['name_en', 'title_en', 'specialty_en', 'featured_certificate_en', 'memberships_en', 'bio_en']],
            ['doctor_certificates', ['name_en', 'institution_en']],
            ['doctor_awards', ['title_en', 'organization_en']],
            ['clinic_store_products', ['name_en', 'category_en', 'description_en', 'features_en']],
            ['clinic_store_order_items', ['product_name_en']],
            ['categories', ['name_en']],
            ['services', ['title_en', 'estimated_duration_en', 'description_en', 'instructions_en']],
            ['clinic_appointment_settings', ['vacation_message_en', 'preparation_instructions_en']],
            ['schedule_exceptions', ['reason_en']],
            ['video_categories', ['name_en']],
            ['clinic_videos', ['title_en', 'description_en', 'hashtags_en']],
            ['stories', ['title_en']],
            ['qa_categories', ['name_en']],
            ['qa_questions', ['question_en', 'details_en', 'answer_en', 'doctor_note_en', 'tags_en']],
        ];

        foreach ($expectations as [$table, $columns]) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");

            foreach ($columns as $column) {
                $this->assertTrue(Schema::hasColumn($table, $column), "Missing column: {$table}.{$column}");
            }
        }
    }
}
