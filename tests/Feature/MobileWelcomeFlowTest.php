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

    public function test_gateway_redirects_new_visitor_to_onboarding(): void
    {
        $response = $this->get('/mobile');

        $response->assertRedirect(route('mobile.onboarding'));
    }

    public function test_gateway_redirects_returning_visitor_to_login_if_seen_onboarding(): void
    {
        $response = $this->withCookie('myclinic_has_seen_onboarding', '1')
            ->get('/mobile');

        $response->assertRedirect(route('mobile.login'));
    }

    public function test_onboarding_welcome_screen_renders_successfully_with_clinic_data(): void
    {
        $response = $this->get('/mobile/onboarding');

        $response->assertOk();
        $response->assertSee('عيادة د. أحمد خليل');
        $response->assertSee('أمراض القلب والأوعية الدموية');
        $response->assertDontSee('تخطي');
        $response->assertSee('/mobile/register');
        $response->assertSee('/mobile/login');
    }

    public function test_auth_welcome_screen_renders_successfully_with_clinic_and_actions(): void
    {
        $response = $this->get('/mobile/auth-welcome');

        $response->assertOk();
        $response->assertSee('عيادة د. أحمد خليل');
        $response->assertSee('/mobile/login');
        $response->assertSee('/mobile/register');
        $response->assertDontSee('المتابعة كزائر لحجز موعد سريع');
        $response->assertSee('/mobile/workspaces');
    }

    public function test_active_doctor_screen_renders_with_enter_and_change_actions(): void
    {
        $response = $this->get(route('mobile.active-doctor'));

        $response->assertOk();
        $response->assertSee('د. أحمد خليل');
        $response->assertSee('أمراض القلب والأوعية الدموية');
        $response->assertSee('طبيبك الحالي النشط');
        $response->assertSee('دخول للعيادة');
        $response->assertSee('تغيير الطبيب أو العيادة');
        $response->assertSee('/mobile/home');
        $response->assertSee('/mobile/choose-doctor');
    }

    public function test_choose_doctor_screen_renders_with_back_action_and_selection_list(): void
    {
        $response = $this->get(route('mobile.choose-doctor'));

        $response->assertOk();
        $response->assertSee('اختيار وتغيير الطبيب');
        $response->assertSee('د. أحمد خليل');
        $response->assertSee('د. طارق السعيد');
        $response->assertSee('/mobile/active-doctor');
        $response->assertSee('دخول للعيادة');
    }
}
