<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AdminPermission;
use App\Models\AdminRole;
use App\Models\LandingContactMessage;
use App\Models\LandingItem;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\Admin\AdminPermissionSetupService;
use App\Services\LandingPageService;
use Database\Seeders\LandingPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);

        app(AdminPermissionSetupService::class)->syncCatalog();
        $user = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        return $user;
    }

    public function test_public_root_renders_landing_page_in_arabic_by_default(): void
    {
        $this->seed(LandingPageSeeder::class);
        \App\Models\Package::create([
            'name' => 'الباقة الاحترافية',
            'name_en' => 'Pro Plan',
            'slug' => 'pro-plan-test',
            'description' => 'باقة متكاملة للعيادات',
            'price' => 999,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
        LandingPageService::forgetCache();

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('dir="rtl"', false);
        $response->assertSee('Google Play');
        $response->assertSee('App Store');
        $response->assertSee('support@dlinic.com');
        $response->assertSee('/refund-policy', false);
        $response->assertSee('الباقة الاحترافية');
        // No loading curtain: the page shows its content straight away (faster first paint, better for Google).
        $response->assertDontSee('lp-preloader');
        $response->assertSee('lp-chatbot-root');
        $response->assertDontSee('deletion_manifest');
        $response->assertDontSee('database_name');
    }

    public function test_landing_page_switches_to_english_ltr(): void
    {
        $this->seed(LandingPageSeeder::class);

        $response = $this->get('/?lang=en');

        $response->assertStatus(200);
        $response->assertSee('dir="ltr"', false);
        $response->assertSee('Dlinic');
    }

    public function test_native_app_request_on_root_still_routes_to_mobile_welcome(): void
    {
        $response = $this->withHeaders(['X-Native-App' => '1'])->get('/');

        $response->assertRedirect(route('mobile.preferences'));
    }

    public function test_disabled_landing_page_falls_back_to_app_only_view(): void
    {
        $this->seed(LandingPageSeeder::class);
        PlatformSetting::set('landing_enabled', '0');
        LandingPageService::forgetCache();

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewIs('public.app-only');
    }

    public function test_visitor_can_submit_contact_form_and_save_message(): void
    {
        $this->seed(LandingPageSeeder::class);

        $response = $this->post('/landing/contact', [
            'name' => 'Dr. Ahmed',
            'email' => 'ahmed@example.com',
            'phone' => '01012345678',
            'subject' => 'Clinic Onboarding',
            'message' => 'We would like to join Dlinic.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('landing_contact_messages', [
            'name' => 'Dr. Ahmed',
            'email' => 'ahmed@example.com',
            'status' => LandingContactMessage::STATUS_NEW,
        ]);
    }

    public function test_super_admin_can_manage_landing_cms_and_messages(): void
    {
        $this->seed(LandingPageSeeder::class);
        $admin = $this->createSuperAdmin();

        $this->actingAs($admin, 'web')
            ->get(route('admin.landing-page.index'))
            ->assertStatus(200)
            ->assertSee('app-menu__section');

        $this->actingAs($admin, 'web')
            ->post(route('admin.landing-page.update-settings'), [
                '_tab' => 'stores',
                'landing_contact_email' => 'hello@dlinic.com',
                'landing_google_play_enabled' => '1',
                'landing_google_play_url' => 'https://play.google.com/store/apps/details?id=com.dlinic.app',
            ])
            ->assertRedirect();

        LandingPageService::forgetCache();
        $this->get('/')->assertSee('hello@dlinic.com');

        $this->actingAs($admin, 'web')
            ->post(route('admin.landing-page.items.store'), [
                '_tab' => 'workflow_faq',
                'section' => 'faq',
                'title_ar' => 'سؤال تجريبي؟',
                'title_en' => 'Test FAQ?',
                'description_ar' => 'إجابة تجريبية',
                'description_en' => 'Test Answer',
                'sort_order' => 99,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('landing_items', [
            'section' => 'faq',
            'title_en' => 'Test FAQ?',
        ]);

        $msg = LandingContactMessage::create([
            'name' => 'Visitor',
            'email' => 'v@example.com',
            'message' => 'Hello',
            'status' => LandingContactMessage::STATUS_NEW,
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.landing-messages.show', $msg))
            ->assertStatus(200)
            ->assertSee('Visitor');

        $this->assertDatabaseHas('landing_contact_messages', [
            'id' => $msg->id,
            'status' => LandingContactMessage::STATUS_READ,
        ]);
    }
}
