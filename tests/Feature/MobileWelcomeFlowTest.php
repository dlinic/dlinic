<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileWelcomeFlowTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'أمراض القلب والأوعية الدموية',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة د. أحمد خليل التخصصية',
            'doctor_name' => 'د. أحمد خليل',
            'doctor_phone' => '01000000000',
            'primary_color' => '#2563eb',
            'slug' => 'dr-ahmed-khalil',
            'status' => 'active',
        ]);
    }

    public function test_gateway_redirects_new_visitor_to_preferences(): void
    {
        $response = $this->get('/mobile');

        $response->assertRedirect(route('mobile.preferences'));
    }

    public function test_gateway_redirects_configured_visitor_to_onboarding(): void
    {
        $response = $this->withUnencryptedCookie('myclinic_preferences_configured', '1')
            ->get('/mobile');

        $response->assertRedirect(route('mobile.onboarding'));
    }

    public function test_gateway_redirects_returning_visitor_to_login_if_seen_onboarding(): void
    {
        $response = $this->withUnencryptedCookie('myclinic_preferences_configured', '1')
            ->withUnencryptedCookie('myclinic_has_seen_onboarding', '1')
            ->get('/mobile');

        $response->assertRedirect(route('mobile.login'));
    }

    public function test_onboarding_welcome_screen_renders_successfully_with_clinic_data(): void
    {
        $response = $this->get('/mobile/onboarding?clinic_id='.$this->clinic->id);

        $response->assertOk();
        $response->assertSee('عيادة د. أحمد خليل');
        $response->assertSee('أمراض القلب والأوعية الدموية');
        $response->assertSee('تخطي');
        $response->assertSee('/mobile/register?clinic_id='.$this->clinic->id);
        $response->assertSee('/mobile/login?clinic_id='.$this->clinic->id);
    }

    public function test_onboarding_welcome_screen_renders_neutral_state_when_no_clinic_id(): void
    {
        $response = $this->get('/mobile/onboarding');

        $response->assertOk();
        $response->assertSee('منصة العيادة الذكية');
        $response->assertDontSee('د. أحمد خليل');
        $response->assertSee('/mobile/register');
        $response->assertSee('/mobile/login');
    }

    public function test_auth_welcome_screen_renders_successfully_with_clinic_and_actions(): void
    {
        $response = $this->get('/mobile/auth-welcome?clinic_id='.$this->clinic->id);

        $response->assertOk();
        $response->assertSee('عيادة د. أحمد خليل');
        $response->assertSee('/mobile/login?clinic_id='.$this->clinic->id);
        $response->assertSee('/mobile/register?clinic_id='.$this->clinic->id);
        $response->assertDontSee('المتابعة كزائر لحجز موعد سريع');
        $response->assertSee('/mobile/scan-qr');
    }

    public function test_auth_welcome_screen_renders_neutral_state_when_no_clinic_id(): void
    {
        $response = $this->get('/mobile/auth-welcome');

        $response->assertOk();
        $response->assertSee('منصة العيادة الذكية');
        $response->assertDontSee('د. أحمد خليل');
        $response->assertSee('/mobile/login');
        $response->assertSee('/mobile/register');
    }

    public function test_active_doctor_screen_renders_with_security_skeleton_and_no_guest_leakage(): void
    {
        $response = $this->get(route('mobile.active-doctor'));

        $response->assertOk();
        $response->assertDontSee('د. أحمد خليل');
        $response->assertSee('active-doctor-skeleton');
        $response->assertSee('active-doctor-unauth');
    }

    public function test_choose_doctor_screen_renders_with_security_skeleton_and_no_guest_leakage(): void
    {
        $response = $this->get(route('mobile.choose-doctor'));

        $response->assertOk();
        $response->assertSee('اختيار وتغيير الطبيب');
        $response->assertDontSee('د. أحمد خليل');
        $response->assertDontSee('د. طارق السعيد');
        $response->assertSee('gateway-loading-skeleton');
    }

    public function test_onboarding_contains_zero_remote_unsplash_images_and_no_dummy_branch_data(): void
    {
        $response = $this->get('/mobile/onboarding');

        $response->assertOk();
        $content = $response->getContent();

        // 1. Assert zero remote Unsplash references
        $this->assertStringNotContainsString('images.unsplash.com', $content);
        $this->assertStringNotContainsString('unsplash', strtolower($content));

        // 2. Assert zero dummy hardcoded branches
        $this->assertStringNotContainsString('المعادي • التجمع الخامس', $content);

        // 3. Assert local images/slides render without external dependencies
        $this->assertStringContainsString('slide1.jpg', $content);
        $this->assertStringContainsString('slide2.jpg', $content);
        $this->assertStringContainsString('slide3.jpg', $content);
    }

    public function test_onboarding_hero_slide_supports_zero_slides_gracefully(): void
    {
        $rendered = \Illuminate\Support\Facades\Blade::render(
            '<x-mobile.onboarding.hero-slide :slides="[]" />'
        );

        $this->assertStringContainsString('id="onboarding-no-slides"', $rendered);
        $this->assertStringNotContainsString('data-slide-index', $rendered);
    }

    public function test_onboarding_hero_slide_and_dots_support_single_slide(): void
    {
        $singleSlide = [
            [
                'id' => 1,
                'featureName' => 'شريحة فردية',
                'title' => 'عنوان تجريبي',
                'description' => 'وصف تجريبي',
                'icon' => 'verified',
            ],
        ];

        $renderedSlide = \Illuminate\Support\Facades\Blade::render(
            '<x-mobile.onboarding.hero-slide :slides="$slides" />',
            ['slides' => $singleSlide]
        );

        $renderedDots = \Illuminate\Support\Facades\Blade::render(
            '<x-mobile.onboarding.dots-indicator :count="1" :active="0" />'
        );

        $this->assertStringContainsString('data-slide-index="0"', $renderedSlide);
        $this->assertStringNotContainsString('data-slide-index="1"', $renderedSlide);
        $this->assertStringContainsString('hidden', $renderedDots);
    }

    public function test_onboarding_hero_slide_and_dots_support_n_slides(): void
    {
        $nSlides = [
            ['id' => 1, 'featureName' => 'ميزة 1', 'title' => 'عنوان 1', 'description' => 'وصف 1', 'icon' => 'star'],
            ['id' => 2, 'featureName' => 'ميزة 2', 'title' => 'عنوان 2', 'description' => 'وصف 2', 'icon' => 'favorite'],
            ['id' => 3, 'featureName' => 'ميزة 3', 'title' => 'عنوان 3', 'description' => 'وصف 3', 'icon' => 'thumb_up'],
            ['id' => 4, 'featureName' => 'ميزة 4', 'title' => 'عنوان 4', 'description' => 'وصف 4', 'icon' => 'bolt'],
        ];

        $renderedSlide = \Illuminate\Support\Facades\Blade::render(
            '<x-mobile.onboarding.hero-slide :slides="$slides" />',
            ['slides' => $nSlides]
        );

        $renderedDots = \Illuminate\Support\Facades\Blade::render(
            '<x-mobile.onboarding.dots-indicator :count="count($slides)" :active="0" />',
            ['slides' => $nSlides]
        );

        $this->assertStringContainsString('data-slide-index="0"', $renderedSlide);
        $this->assertStringContainsString('data-slide-index="1"', $renderedSlide);
        $this->assertStringContainsString('data-slide-index="2"', $renderedSlide);
        $this->assertStringContainsString('data-slide-index="3"', $renderedSlide);
        $this->assertStringNotContainsString('hidden', $renderedDots);
        $this->assertStringContainsString('data-dot-index="3"', $renderedDots);
    }

    public function test_onboarding_hero_slide_escapes_html_in_titles_preventing_xss(): void
    {
        $maliciousSlide = [
            [
                'id' => 1,
                'featureName' => 'حماية أمنية',
                'title' => '<img src=x onerror=alert(1)>',
                'description' => 'وصف عادي',
                'icon' => 'security',
            ],
        ];

        $rendered = \Illuminate\Support\Facades\Blade::render(
            '<x-mobile.onboarding.hero-slide :slides="$slides" />',
            ['slides' => $maliciousSlide]
        );

        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $rendered);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $rendered);
    }
}
