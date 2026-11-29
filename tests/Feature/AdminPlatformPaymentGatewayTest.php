<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PlatformPaymentGateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

        $this->admin = User::factory()->rootAdmin()->create([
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

    public function test_platform_payment_page_masks_secrets_and_never_renders_raw_keys_in_html(): void
    {
        PlatformPaymentGateway::create([
            'gateway_name' => 'paymob',
            'is_active' => true,
            'mode' => 'test',
            'api_key' => 'super_secret_platform_api_key_9876',
            'integration_id_card' => '5944069',
            'hmac_secret' => 'super_secret_platform_hmac_4321',
            'currency' => 'EGP',
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.platform-payment.index'));

        $response->assertOk()
            ->assertDontSee('super_secret_platform_api_key_9876')
            ->assertDontSee('super_secret_platform_hmac_4321')
            ->assertSee('••••••••9876')
            ->assertSee('••••••••4321')
            ->assertSee('5944069');
    }

    public function test_platform_gateway_secrets_are_encrypted_in_database_and_hidden_from_serialization(): void
    {
        $apiKey = 'platform_encrypted_api_key_1234';
        $hmacSecret = 'platform_encrypted_hmac_5678';
        $sandboxApiKey = 'platform_sandbox_api_key_9012';
        $sandboxHmac = 'platform_sandbox_hmac_3456';

        $gateway = PlatformPaymentGateway::create([
            'gateway_name' => 'paymob',
            'is_active' => true,
            'mode' => 'test',
            'api_key' => $apiKey,
            'integration_id_card' => '100200',
            'hmac_secret' => $hmacSecret,
            'currency' => 'EGP',
            'extra_settings' => [
                'sandbox_api_key' => $sandboxApiKey,
                'sandbox_hmac_secret' => $sandboxHmac,
            ],
        ]);

        $stored = DB::table('platform_payment_gateways')->where('id', $gateway->id)->first();
        $this->assertNotNull($stored);
        $this->assertNotSame($apiKey, $stored->api_key);
        $this->assertNotSame($hmacSecret, $stored->hmac_secret);
        $this->assertStringNotContainsString($apiKey, (string) $stored->api_key);
        $this->assertStringNotContainsString($hmacSecret, (string) $stored->hmac_secret);
        $this->assertStringNotContainsString($sandboxApiKey, (string) $stored->extra_settings);
        $this->assertStringNotContainsString($sandboxHmac, (string) $stored->extra_settings);

        $fresh = $gateway->fresh();
        $this->assertSame($apiKey, $fresh->api_key);
        $this->assertSame($hmacSecret, $fresh->hmac_secret);
        $this->assertSame($sandboxApiKey, $fresh->extra_settings['sandbox_api_key']);
        $this->assertSame($sandboxHmac, $fresh->extra_settings['sandbox_hmac_secret']);

        $serialized = $fresh->toArray();
        $this->assertArrayNotHasKey('api_key', $serialized);
        $this->assertArrayNotHasKey('hmac_secret', $serialized);
        $this->assertArrayNotHasKey('extra_settings', $serialized);
        $encoded = json_encode($serialized, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString($apiKey, $encoded);
        $this->assertStringNotContainsString($hmacSecret, $encoded);
        $this->assertStringNotContainsString($sandboxApiKey, $encoded);
    }

    public function test_plaintext_or_corrupt_platform_gateway_secrets_fail_closed(): void
    {
        $gateway = PlatformPaymentGateway::create([
            'gateway_name' => 'paymob',
            'is_active' => true,
            'mode' => 'test',
            'api_key' => 'initial_encrypted_key',
            'integration_id_card' => '100200',
            'hmac_secret' => 'initial_encrypted_hmac',
            'currency' => 'EGP',
        ]);

        DB::table('platform_payment_gateways')->where('id', $gateway->id)->update([
            'api_key' => 'legacy_plaintext_key',
            'hmac_secret' => 'legacy_plaintext_hmac',
            'extra_settings' => json_encode([
                'sandbox_api_key' => 'legacy_plaintext_sandbox_key',
            ], JSON_THROW_ON_ERROR),
        ]);

        $loaded = $gateway->fresh();
        $this->assertNull($loaded->api_key);
        $this->assertNull($loaded->hmac_secret);
        $this->assertNull($loaded->extra_settings['sandbox_api_key']);
        $this->assertFalse($loaded->isConfigured());
    }

    public function test_updating_non_secret_settings_with_blank_secrets_preserves_existing_keys(): void
    {
        PlatformPaymentGateway::create([
            'gateway_name' => 'paymob',
            'is_active' => true,
            'mode' => 'test',
            'api_key' => 'existing_platform_key_1111',
            'integration_id_card' => '100200',
            'integration_id_wallet' => '100201',
            'hmac_secret' => 'existing_platform_hmac_2222',
            'currency' => 'EGP',
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->post(route('admin.platform-payment.update'), [
                'is_active' => '1',
                'mode' => 'live',
                'api_key' => '',
                'integration_id_card' => '555666',
                'integration_id_wallet' => '555667',
                'hmac_secret' => null,
                'currency' => 'USD',
            ]);

        $response->assertRedirect()->assertSessionHasNoErrors();

        $gateway = PlatformPaymentGateway::where('gateway_name', 'paymob')->firstOrFail();
        $this->assertTrue($gateway->is_active);
        $this->assertSame('live', $gateway->mode);
        $this->assertSame('USD', $gateway->currency);
        $this->assertSame('555666', $gateway->integration_id_card);
        $this->assertSame('555667', $gateway->integration_id_wallet);
        $this->assertSame('existing_platform_key_1111', $gateway->api_key);
        $this->assertSame('existing_platform_hmac_2222', $gateway->hmac_secret);
    }

    public function test_updating_only_one_secret_replaces_it_without_clearing_the_other(): void
    {
        PlatformPaymentGateway::create([
            'gateway_name' => 'paymob',
            'is_active' => true,
            'mode' => 'test',
            'api_key' => 'old_platform_key_1111',
            'integration_id_card' => '100200',
            'hmac_secret' => 'old_platform_hmac_2222',
            'currency' => 'EGP',
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->post(route('admin.platform-payment.update'), [
                'is_active' => '1',
                'mode' => 'test',
                'api_key' => 'new_platform_key_9999',
                'integration_id_card' => '100200',
                'hmac_secret' => '',
                'currency' => 'EGP',
            ]);

        $response->assertRedirect()->assertSessionHasNoErrors();

        $gateway = PlatformPaymentGateway::where('gateway_name', 'paymob')->firstOrFail();
        $this->assertSame('new_platform_key_9999', $gateway->api_key);
        $this->assertSame('old_platform_hmac_2222', $gateway->hmac_secret);
    }

    public function test_activating_gateway_without_stored_secrets_fails_validation_and_never_flashes_secrets(): void
    {
        $response = $this->actingAs($this->admin, 'web')
            ->post(route('admin.platform-payment.update'), [
                'is_active' => '1',
                'mode' => 'test',
                'api_key' => '',
                'integration_id_card' => '100200',
                'hmac_secret' => '',
                'currency' => 'EGP',
            ]);

        $response->assertRedirect()->assertSessionHasErrors(['api_key', 'hmac_secret']);

        $badModeResponse = $this->actingAs($this->admin, 'web')
            ->post(route('admin.platform-payment.update'), [
                'is_active' => '1',
                'mode' => 'invalid_mode',
                'api_key' => 'secret_must_not_flash',
                'hmac_secret' => 'hmac_must_not_flash',
            ]);

        $badModeResponse->assertRedirect()->assertSessionHasErrors(['mode']);
        $this->assertNull(session()->getOldInput('api_key'));
        $this->assertNull(session()->getOldInput('hmac_secret'));
    }

    public function test_ajax_connection_test_uses_saved_encrypted_api_key_when_input_is_blank(): void
    {
        PlatformPaymentGateway::create([
            'gateway_name' => 'paymob',
            'is_active' => true,
            'mode' => 'test',
            'api_key' => 'saved_encrypted_api_key_7777',
            'integration_id_card' => '100200',
            'hmac_secret' => 'saved_encrypted_hmac_8888',
            'currency' => 'EGP',
        ]);

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => function ($request) {
                $this->assertSame('saved_encrypted_api_key_7777', $request['api_key'] ?? null);

                return Http::response(['token' => 'mock_token_from_saved_key'], 201);
            },
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->postJson(route('admin.platform-payment.test'), [
                'api_key' => '',
            ]);

        $response->assertOk()->assertJsonPath('success', true);
    }

    public function test_encryption_migration_encrypts_legacy_plaintext_rows_without_data_loss(): void
    {
        $id = DB::table('platform_payment_gateways')->insertGetId([
            'gateway_name' => 'paymob',
            'is_active' => true,
            'mode' => 'test',
            'api_key' => 'legacy_plain_api_key_5555',
            'integration_id_card' => '100200',
            'hmac_secret' => 'legacy_plain_hmac_6666',
            'currency' => 'EGP',
            'extra_settings' => json_encode([
                'sandbox_api_key' => 'legacy_plain_sandbox_key',
                'sandbox_hmac_secret' => 'legacy_plain_sandbox_hmac',
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_11_28_000000_encrypt_existing_platform_payment_gateway_secrets.php');
        $migration->up();

        $raw = DB::table('platform_payment_gateways')->where('id', $id)->first();
        $this->assertNotSame('legacy_plain_api_key_5555', $raw->api_key);
        $this->assertNotSame('legacy_plain_hmac_6666', $raw->hmac_secret);
        $this->assertStringNotContainsString('legacy_plain_sandbox_key', (string) $raw->extra_settings);

        $model = PlatformPaymentGateway::findOrFail($id);
        $this->assertSame('legacy_plain_api_key_5555', $model->api_key);
        $this->assertSame('legacy_plain_hmac_6666', $model->hmac_secret);
        $this->assertSame('legacy_plain_sandbox_key', $model->extra_settings['sandbox_api_key']);
        $this->assertSame('legacy_plain_sandbox_hmac', $model->extra_settings['sandbox_hmac_secret']);
    }
}
