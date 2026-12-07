<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicFeature;
use App\Models\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Clinic\Services\ClinicAppService;
use Modules\Clinic\Services\ClinicFeatureService;
use Modules\Payment\Services\BillingService;
use Tests\TestCase;

/**
 * Super-admin search boxes find rows by clinic / doctor name without a
 * cross-connection whereHas('clinic') sub-query.
 */
class AdminClinicSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_clinic_ids_matching_search_checks_names_and_escapes_wildcards(): void
    {
        $match = Clinic::factory()->create(['name' => 'Nile Smile Center', 'doctor_name' => 'Dr. Hany']);
        Clinic::factory()->create(['name' => 'Other Place', 'doctor_name' => 'Dr. Mona']);

        $this->assertSame([$match->id], Clinic::idsMatchingSearch('smile'));
        $this->assertSame([$match->id], Clinic::idsMatchingSearch('Hany'));
        $this->assertSame([], Clinic::idsMatchingSearch('%'));
        $this->assertSame([], Clinic::idsMatchingSearch('   '));
    }

    public function test_apps_and_features_search_by_clinic_name(): void
    {
        $match = Clinic::factory()->create(['name' => 'Nile Smile Center']);
        $other = Clinic::factory()->create(['name' => 'Other Place']);

        ClinicApp::query()->forceCreate(['primary_color' => '#0875D1', 'secondary_color' => '#00A6B5', 'version' => '1.0.0', 'build_number' => 1, 'status' => 'draft', 'clinic_id' => $match->id, 'app_name' => 'Alpha', 'android_package_name' => 'com.clinic.alpha', 'ios_bundle_id' => 'com.clinic.alpha']);
        ClinicApp::query()->forceCreate(['primary_color' => '#0875D1', 'secondary_color' => '#00A6B5', 'version' => '1.0.0', 'build_number' => 1, 'status' => 'draft', 'clinic_id' => $other->id, 'app_name' => 'Beta', 'android_package_name' => 'com.clinic.beta', 'ios_bundle_id' => 'com.clinic.beta']);

        $apps = app(ClinicAppService::class)->getPaginated(['search' => 'Smile']);
        $this->assertSame([$match->id], collect($apps->items())->pluck('clinic_id')->map(fn ($id) => (int) $id)->all());

        $feature = Feature::factory()->create(['name' => 'Zeta', 'key' => 'zeta_key']);
        ClinicFeature::factory()->create(['clinic_id' => $match->id, 'feature_id' => $feature->id]);
        ClinicFeature::factory()->create(['clinic_id' => $other->id, 'feature_id' => $feature->id]);

        $features = app(ClinicFeatureService::class)->getPaginatedClinicFeatures(['search' => 'Smile']);
        $this->assertSame([$match->id], collect($features->items())->pluck('clinic_id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_subscriptions_and_payments_search_do_not_crash(): void
    {
        Clinic::factory()->create(['name' => 'Nile Smile Center']);

        $billing = app(BillingService::class);

        $this->assertSame(0, $billing->getPaginatedSubscriptions(['search' => 'Smile'])->total());
        $this->assertSame(0, $billing->getPaginatedPatientPayments(['search' => 'Smile'])->total());
    }
}
