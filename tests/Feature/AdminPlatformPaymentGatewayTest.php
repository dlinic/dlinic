<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PlatformPaymentGateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Payment\Services\PaymentManager;
use Tests\TestCase;

class AdminPlatformPaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'email' => 'admin@platform.com',
            'is_super_admin' => true,
        ]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    /**
     * Test: Unauthenticated user is redirected to login.
     */
    public function test_guest_cannot_access_platform_payment_settings(): void
    {
        $response = $this->get(route('admin.platform-payment.index'));
        $response->assertRedirect();
    }

    /**
     * Test: Super admin can view platform payment gateway page.
     */
    public function test_admin_can_view_platform_payment_settings(): void
    {
        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.platform-payment.index'));

        $response->assertOk()
            ->assertSee(__('payment_gateways.header_title'))
            ->assertSee('API Key')
            ->assertSee('Integration ID');
    }

    /**
     * Test: Super admin can update platform Paymob credentials.
     */
    public function test_admin_can_update_platform_paymob_credentials(): void
    {
        $response = $this->actingAs($this->admin, 'web')
            ->post(route('admin.platform-payment.update'), [
                'is_active'             => '1',
                'mode'                  => 'test',
                'api_key'               => 'test_platform_key_abc',
                'integration_id_card'   => '100200',
                'integration_id_wallet' => '100201',
                'hmac_secret'           => 'secret_hmac_12345',
                'currency'              => 'EGP',
            ]);

        $response->assertRedirect();

        $gateway = PlatformPaymentGateway::where('gateway_name', 'paymob')->first();
        $this->assertNotNull($gateway);
        $this->assertTrue($gateway->is_active);
        $this->assertEquals('test', $gateway->mode);
        $this->assertEquals('test_platform_key_abc', $gateway->api_key);
        $this->assertEquals('100200', $gateway->integration_id_card);
        $this->assertEquals('100201', $gateway->integration_id_wallet);
        $this->assertEquals('secret_hmac_12345', $gateway->hmac_secret);
    }

    /**
     * Test: PaymentManager::forPlatform uses credentials from database.
     */
    public function test_payment_manager_for_platform_uses_saved_credentials(): void
    {
        PlatformPaymentGateway::updateOrCreate(
            ['gateway_name' => 'paymob'],
            [
                'is_active'           => true,
                'api_key'             => 'db_platform_key_xyz',
                'integration_id_card' => '777888',
                'hmac_secret'         => 'db_hmac_secret',
                'currency'            => 'EGP',
            ]
        );

        $manager = app(PaymentManager::class);
        $gateway = $manager->forPlatform('paymob');

        $this->assertEquals('paymob', $gateway->getName());

        // Verify credentials loaded into gateway driver
        $ref = new \ReflectionClass($gateway);
        $prop = $ref->getProperty('credentials');
        $prop->setAccessible(true);
        $creds = $prop->getValue($gateway);

        $this->assertEquals('db_platform_key_xyz', $creds['api_key']);
        $this->assertEquals('777888', $creds['integration_id_card']);
        $this->assertEquals('db_hmac_secret', $creds['hmac_secret']);
    }

    /**
     * Test: Super admin can test Paymob connection via AJAX.
     */
    public function test_admin_can_test_paymob_connection_via_ajax(): void
    {
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'mock_token_123'], 201),
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->postJson(route('admin.platform-payment.test'), [
                'api_key' => 'valid_api_key_test',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);
    }
}
