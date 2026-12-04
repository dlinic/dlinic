<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\Feature;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Modules\Payment\Models\ClinicPaymentGateway;

class DemoPaymentGatewaySeeder extends Seeder
{
    /**
     * Enable online-payment entitlements without creating shared or simulated accounts.
     */
    public function run(): void
    {
        if (! Schema::hasTable('clinic_payment_gateways')) {
            return;
        }

        $feature = Feature::firstOrCreate(
            ['key' => 'online-payments'],
            ['name' => 'المدفوعات الإلكترونية', 'is_active' => true, 'price' => 400.00, 'price_type' => 'monthly']
        );

        $clinics = Clinic::where('status', 'active')->get();

        foreach ($clinics as $clinic) {
            // 1. Enable online-payments feature for clinic. Bypass the active-tenant
            // global scope so seeding is deterministic for every clinic in one run.
            ClinicFeature::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $clinic->id, 'feature_id' => $feature->id],
                ['is_enabled' => true, 'price' => 400.00]
            );

        }

        // Never create mock/shared gateways. Scrub legacy clinic-wide rows so
        // appointment payments require an explicit, doctor-scoped Paymob account.
        ClinicPaymentGateway::withoutGlobalScopes()
            ->whereIn('clinic_id', $clinics->modelKeys())
            ->whereNull('clinic_staff_id')
            ->where('gateway_name', 'paymob')
            ->update([
                'is_active' => false,
                'api_key' => null,
                'integration_id_card' => null,
                'integration_id_wallet' => null,
                'iframe_id' => null,
                'hmac_secret' => null,
                'extra_settings' => json_encode(['mode' => 'unconfigured'], JSON_THROW_ON_ERROR),
            ]);
    }
}
