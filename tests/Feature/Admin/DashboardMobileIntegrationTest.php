<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\DeviceToken;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Payment\Models\ClinicPaymentGateway;
use Modules\Payment\Services\PaymentManager;
use Tests\TestCase;

class DashboardMobileIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Clinic $clinic;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->create([
            'is_super_admin' => true,
        ]);

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. حسام الدين',
            'doctor_phone' => '01011223344',
            'name' => 'عيادة الأمل للأطفال',
            'primary_color' => '#0284c7',
            'app_type' => 'white_label',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد محمود',
            'phone' => '01099887766',
        ]);
    }

    /**
     * Points 1, 2, 4, 6: Ensure Reviews, Disputes, Family Members, and Home Visit are completely deleted from routes.
     */
    public function test_reviews_and_disputes_routes_are_deleted(): void
    {
        $this->actingAs($this->admin, 'web')->get('/admin/reviews')->assertStatus(404);
        $this->actingAs($this->admin, 'web')->get('/admin/disputes')->assertStatus(404);
        $this->getJson('/api/v1/patient/disputes')->assertStatus(404);
        // family-members was implemented in Section 3
        $this->get('/mobile/booking/home-visit')->assertStatus(404);
    }

    /**
     * Point 1: App Versioning & Force Update API check.
     */
    public function test_app_version_check_endpoint(): void
    {
        $response = $this->getJson('/api/v1/app/version-check?platform=android&version=1.0.0&app_type=patient');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'force_update',
                    'update_available',
                    'client_version',
                    'latest_version',
                ],
            ]);
    }

    /**
     * Point 4: Mobile Device FCM token storage endpoint.
     */
    public function test_mobile_device_token_storage(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->postJson('/mobile/device-token', [
                'device_token' => 'fcm_sample_test_token_123456',
                'platform'     => 'android',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('device_tokens', [
            'token' => 'fcm_sample_test_token_123456',
            'platform' => 'android',
            'tokenable_id' => $this->patient->id,
        ]);
    }

    /**
     * Point 5: Global Clinic Suspension Middleware blocks access to suspended clinics.
     */
    public function test_suspended_clinic_is_intercepted_by_middleware(): void
    {
        $this->clinic->update(['status' => 'suspended']);

        // Authenticated patient belonging to suspended clinic attempting to view home
        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/services?clinic_id=' . $this->clinic->id);

        $response->assertStatus(403);
        $response->assertViewIs('mobile.clinic-suspended');

        // Whitelist route should remain accessible so patient can pick another clinic
        $exemptResponse = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/workspaces');

        $exemptResponse->assertStatus(200);
    }

    /**
     * Point 6: Dynamic Feature Flags enforce hiding disabled features.
     */
    public function test_disabled_feature_is_detected(): void
    {
        // Medical chat is not attached to this clinic yet
        $this->assertFalse($this->clinic->hasFeature('medical-chat'));
        $this->assertFalse($this->clinic->hasFeature('clinic-store'));
    }

    /**
     * Point 7: Clinic Payment Gateway Dashboard overview and live payment validation.
     */
    public function test_admin_can_access_clinic_payment_gateways_overview(): void
    {
        $response = $this->actingAs($this->admin, 'web')
            ->get('/admin/clinic-payment-gateways');

        $response->assertStatus(200)
            ->assertViewIs('admin.clinic_gateways.index')
            ->assertSee('بوابات دفع العيادات')
            ->assertSee($this->clinic->name);
    }

    /**
     * Point 7: Payment methods selector only offers cash when online payments feature is inactive.
     */
    public function test_payment_methods_selector_live_check(): void
    {
        $paymentManager = app(PaymentManager::class);
        $methods = $paymentManager->getAvailablePaymentMethods($this->clinic);

        // Since online-payments feature is not enabled for this clinic, only cash should be returned
        $this->assertCount(1, $methods);
        $this->assertEquals('cash', $methods[0]['id']);
    }
}
