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
     * Seed Paymob test payment gateways for demo clinics.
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
            // 1. Enable online-payments feature for clinic
            ClinicFeature::updateOrCreate(
                ['clinic_id' => $clinic->id, 'feature_id' => $feature->id],
                ['is_enabled' => true, 'price' => 400.00]
            );

            // 2. Seed active Paymob test credentials
            ClinicPaymentGateway::updateOrCreate(
                ['clinic_id' => $clinic->id, 'clinic_staff_id' => null],
                [
                    'gateway_name' => 'paymob',
                    'is_active' => true,
                    'api_key' => 'ZXlKaGJHY2lPaUpTVXpVeE5pSXNJblI1Y0NJNklrcFhWQ0o5LmV5SjBlWEFpT2lKbGJtNWxkQ0lzSW1saGRDSTZNVGN5TmpFMU9UYzJOU3dpYVhOeklqb2laWGh3YVhKbGN5SXNJbTVoYldVaU9pSmthV3hwYm1salgyTnZZbXh2Ym1Wa0lpd2lhWE4wSWpvaU1EUXdOelE1TURVaWZRLkFEZXhSZGFL',
                    'integration_id_card' => '4289104',
                    'integration_id_wallet' => '4289105',
                    'iframe_id' => '841209',
                    'hmac_secret' => 'B4839210984ABFC82910FE' . $clinic->id,
                    'currency' => 'EGP',
                    'extra_settings' => [
                        'cash_collection_enabled' => true,
                        'instapay_enabled' => true,
                    ],
                ]
            );
        }
    }
}
