<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use Database\Seeders\FullDemoSystemSeeder;
use Database\Seeders\PlatformSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentSeederSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_setting_seeder_creates_only_an_unconfigured_paymob_placeholder(): void
    {
        $this->seed(PlatformSettingSeeder::class);

        $gateway = DB::table('platform_payment_gateways')->where('gateway_name', 'paymob')->first();

        $this->assertNotNull($gateway);
        $this->assertFalse((bool) $gateway->is_active);
        $this->assertNull($gateway->api_key);
        $this->assertNull($gateway->integration_id_card);
        $this->assertNull($gateway->integration_id_wallet);
        $this->assertNull($gateway->iframe_id);
        $this->assertNull($gateway->hmac_secret);
    }

    public function test_platform_seeder_preserves_admin_managed_app_version(): void
    {
        $rule = \App\Models\AppVersion::create([
            'platform' => 'android', 'app_type' => 'unified', 'min_supported_version' => '3.0.0',
            'latest_version' => '4.0.0', 'is_force_update' => true, 'is_active' => false,
        ]);
        $this->seed(PlatformSettingSeeder::class);
        $this->assertSame('3.0.0', $rule->fresh()->min_supported_version);
        $this->assertTrue($rule->fresh()->is_force_update);
        $this->assertFalse($rule->fresh()->is_active);
        $this->assertSame(1, \App\Models\AppVersion::where('platform', 'android')->where('app_type', 'unified')->count());
    }

    public function test_full_demo_seeder_uses_unconfigured_shared_placeholders_without_overwriting_existing_credentials(): void
    {
        $this->seed(FullDemoSystemSeeder::class);

        $yassinClinic = Clinic::query()->where('slug', 'dr-yassin-pediatrics')->firstOrFail();
        $faridaClinic = Clinic::query()->where('slug', 'dr-farida-internal')->firstOrFail();
        $doctor = \App\Models\ClinicStaff::query()
            ->where('clinic_id', $yassinClinic->id)
            ->where('staff_type', 'doctor')
            ->firstOrFail();

        $sharedRow = DB::table('clinic_payment_gateways')
            ->where('clinic_id', $yassinClinic->id)
            ->whereNull('clinic_staff_id')
            ->where('gateway_name', 'paymob')
            ->first();
        $this->assertNotNull($sharedRow);
        $this->assertFalse((bool) $sharedRow->is_active);
        $this->assertNull($sharedRow->api_key);
        $this->assertNull($sharedRow->hmac_secret);

        DB::table('clinic_payment_gateways')->where('id', $sharedRow->id)->update([
            'is_active' => true,
            'api_key' => 'test-only-shared-api-key',
            'integration_id_card' => 'test-only-card-id',
            'integration_id_wallet' => 'test-only-wallet-id',
            'iframe_id' => 'test-only-iframe-id',
            'hmac_secret' => 'test-only-hmac-secret',
            'extra_settings' => json_encode([
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'test-only-sandbox-key',
            ], JSON_THROW_ON_ERROR),
            'updated_at' => now(),
        ]);

        $doctorGateway = \Modules\Payment\Models\ClinicPaymentGateway::create([
            'clinic_id' => $yassinClinic->id,
            'clinic_staff_id' => $doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'enabled_methods' => ['card'],
                'verified_methods' => ['card'],
                'sandbox_api_key' => 'doctor-only-sandbox-key',
                'sandbox_secret_key' => 'egy_sk_test_doctorpreserve',
                'sandbox_public_key' => 'egy_pk_test_doctorpreserve',
                'sandbox_integration_id_card' => '12345',
                'sandbox_hmac_secret' => 'doctor-only-hmac-secret',
            ],
        ]);

        $this->seed(FullDemoSystemSeeder::class);

        $legacyRow = DB::table('clinic_payment_gateways')
            ->where('clinic_id', $yassinClinic->id)
            ->whereNull('clinic_staff_id')
            ->where('gateway_name', 'paymob')
            ->first();

        $this->assertNotNull($legacyRow);
        $this->assertTrue((bool) $legacyRow->is_active);
        $this->assertSame('test-only-shared-api-key', $legacyRow->api_key);
        $this->assertSame('test-only-hmac-secret', $legacyRow->hmac_secret);
        $this->assertSame('sandbox_test', json_decode($legacyRow->extra_settings, true)['mode'] ?? null);

        $this->assertSame('doctor-only-sandbox-key', $doctorGateway->fresh()->extra_settings['sandbox_api_key']);
        $this->assertTrue((bool) $doctorGateway->fresh()->is_active);

        $faridaSharedRow = DB::table('clinic_payment_gateways')
            ->where('clinic_id', $faridaClinic->id)
            ->whereNull('clinic_staff_id')
            ->where('gateway_name', 'paymob')
            ->first();
        $this->assertNotNull($faridaSharedRow);
        $this->assertFalse((bool) $faridaSharedRow->is_active);
        $this->assertNull($faridaSharedRow->api_key);
        $this->assertNull($faridaSharedRow->hmac_secret);
    }
}
