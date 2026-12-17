<?php

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicBilling;
use App\Models\ClinicFeature;
use App\Models\Feature;
use App\Models\Package;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Clinic\Services\ClinicFeatureService;
use Tests\TestCase;

/**
 * A feature or package a clinic already has is never taken away by the super admin:
 * deleting it only takes it off sale.
 */
class SubscribedFeaturesStayTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);
        $specialty = Specialty::create(['name' => 'باطنة', 'is_active' => true]);
        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. تجربة',
            'doctor_phone' => '01000000001',
            'name' => 'عيادة تجربة',
            'primary_color' => '#123456',
            'app_type' => 'workspace',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ]);
    }

    public function test_deleting_a_feature_a_clinic_has_keeps_it_for_that_clinic(): void
    {
        $feature = Feature::create([
            'name' => 'الحجز أونلاين', 'key' => 'online-booking-x', 'description' => 'وصف',
            'price' => 100, 'price_type' => 'monthly', 'is_active' => true,
        ]);
        ClinicFeature::create([
            'clinic_id' => $this->clinic->id, 'feature_id' => $feature->id,
            'is_enabled' => true, 'price' => 100,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.features.destroy', $feature))
            ->assertRedirect();

        $this->assertDatabaseHas('features', ['id' => $feature->id, 'is_active' => false]);
        $this->assertDatabaseHas('clinic_features', [
            'clinic_id' => $this->clinic->id, 'feature_id' => $feature->id, 'is_enabled' => true,
        ]);

        $clinic = $this->clinic->fresh();
        $this->assertTrue($clinic->hasFeature('online-booking-x'));
        \Illuminate\Support\Facades\Cache::flush();
        $this->assertArrayHasKey('online-booking-x', app(ClinicFeatureService::class)->getActiveFeaturesForAppConfig($clinic));
    }

    public function test_deleting_a_package_a_clinic_is_on_keeps_it(): void
    {
        $package = Package::create(['name' => 'الباقة الأساسية', 'price' => 500, 'billing_cycle' => 'monthly', 'is_active' => true]);
        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $package->id,
            'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
            'amount' => 500, 'gross_amount' => 500, 'net_amount' => 500,
            'months_count' => 1, 'billing_cycle' => 'monthly',
            'starts_at' => now()->toDateString(), 'ends_at' => now()->addMonth()->toDateString(),
            'payment_status' => 'paid',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.packages.destroy', $package))
            ->assertRedirect();

        $this->assertDatabaseHas('packages', ['id' => $package->id, 'is_active' => false]);
        $this->assertSame($package->id, $this->clinic->fresh()->currentPackage()?->id);
    }

    public function test_an_unused_feature_can_still_be_deleted(): void
    {
        $feature = Feature::create([
            'name' => 'ميزة غير مستخدمة', 'key' => 'unused-x', 'description' => 'وصف',
            'price' => 50, 'price_type' => 'monthly', 'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.features.destroy', $feature))
            ->assertRedirect();

        $this->assertDatabaseMissing('features', ['id' => $feature->id]);
    }
}
