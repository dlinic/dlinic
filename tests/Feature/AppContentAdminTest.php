<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\Admin\AdminPermissionSetupService;
use App\Services\AppContentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Modules\Clinic\Models\ClinicPolicy;
use Tests\TestCase;

class AppContentAdminTest extends TestCase
{
    use RefreshDatabase;

    private function rootAdmin(): User
    {
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        app(AdminPermissionSetupService::class)->syncCatalog();

        return User::factory()->rootAdmin()->create(['is_super_admin' => true, 'is_suspended' => false]);
    }

    public function test_admin_sees_both_tabs_with_built_in_texts_as_hints(): void
    {
        $admin = $this->rootAdmin();

        $this->actingAs($admin, 'web')->get(route('admin.app-content.index'))
            ->assertOk()
            ->assertSee(__('mobile.onboarding.slides.1.title', [], 'ar'));

        $this->actingAs($admin, 'web')->get(route('admin.app-content.index', ['group' => 'clinic']))
            ->assertOk()
            ->assertSee('content[clinic_default_terms][ar]', false);

        $this->actingAs($admin, 'web')->get(route('admin.app-content.index', ['group' => 'platform']))
            ->assertOk()
            ->assertSee('content[platform_privacy][ar]', false)
            ->assertSee('content[platform_terms][ar]', false)
            ->assertSee('content[platform_refund][ar]', false);
    }

    public function test_built_in_texts_apply_until_the_admin_writes_one(): void
    {
        $this->assertNull(AppContentService::text('onboarding_slide1_title', 'ar'));
        $this->assertSame(
            ClinicPolicy::builtInContent(ClinicPolicy::TYPE_TERMS, null, 'ar'),
            ClinicPolicy::getDefaultContent(ClinicPolicy::TYPE_TERMS, null, 'ar')
        );
        $this->assertCount(6, ClinicAppointmentSetting::defaultPreparationInstructions()['items']);
    }

    public function test_saved_texts_replace_the_defaults_and_empty_fields_restore_them(): void
    {
        $admin = $this->rootAdmin();

        $this->actingAs($admin, 'web')->post(route('admin.app-content.update'), [
            'group' => 'clinic',
            'content' => [
                'clinic_default_terms' => ['ar' => 'شروط {clinic} مع {doctor}', 'en' => ''],
                'clinic_default_preparation' => ['ar' => "تعليمة أولى\n\nتعليمة تانية", 'en' => ''],
            ],
        ])->assertRedirect(route('admin.app-content.index', ['group' => 'clinic']));
        PlatformSetting::resetInMemoryCache();

        $this->assertSame('شروط  مع ', ClinicPolicy::getDefaultContent(ClinicPolicy::TYPE_TERMS, null, 'ar'));
        // English keeps the built-in text because no English text was written.
        $this->assertSame(
            ClinicPolicy::builtInContent(ClinicPolicy::TYPE_TERMS, null, 'en'),
            ClinicPolicy::getDefaultContent(ClinicPolicy::TYPE_TERMS, null, 'en')
        );
        app()->setLocale('ar');
        $this->assertSame(['تعليمة أولى', 'تعليمة تانية'], ClinicAppointmentSetting::defaultPreparationInstructions()['items']);

        // Saving the welcome tab keeps the clinic texts.
        $this->actingAs($admin, 'web')->post(route('admin.app-content.update'), [
            'group' => 'welcome',
            'content' => ['onboarding_slide1_title' => ['ar' => 'أهلاً', 'en' => 'Hello']],
        ])->assertRedirect();
        PlatformSetting::resetInMemoryCache();
        $this->assertSame('Hello', AppContentService::text('onboarding_slide1_title', 'en'));
        $this->assertNotNull(AppContentService::text('clinic_default_terms', 'ar'));

        // Clearing a field brings the built-in text back.
        $this->actingAs($admin, 'web')->post(route('admin.app-content.update'), [
            'group' => 'clinic',
            'content' => ['clinic_default_terms' => ['ar' => '', 'en' => '']],
        ])->assertRedirect();
        PlatformSetting::resetInMemoryCache();
        $this->assertNull(AppContentService::text('clinic_default_terms', 'ar'));
    }

    public function test_admin_without_the_permission_cannot_open_the_screen(): void
    {
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        app(AdminPermissionSetupService::class)->syncCatalog();
        $admin = User::factory()->create(['is_super_admin' => true, 'is_suspended' => false]);

        $this->actingAs($admin, 'web')->get(route('admin.app-content.index'))->assertForbidden();
    }
}
