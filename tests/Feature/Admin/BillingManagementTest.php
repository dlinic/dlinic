<?php

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicBilling;
use App\Models\Package;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Clinic $clinic;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => 'الباقة الفضية',
            'price' => 500.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. حسام حسن',
            'doctor_phone' => '01011223344',
            'name' => 'عيادة حسام التخصصية',
            'primary_color' => '#123456',
            'app_type' => 'white_label',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+6 months')),
        ]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    /**
     * Test admin can view subscriptions index page.
     */
    public function test_admin_can_view_subscriptions_index_page(): void
    {
        $response = $this->actingAs($this->admin)
            ->get('/admin/subscriptions');

        $response->assertOk();
    }

    /**
     * Test admin can fetch clinic package details via AJAX.
     */
    public function test_admin_can_fetch_clinic_package_details(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.subscriptions.clinic-package-details', $this->clinic));

        $response->assertJson([
            'success' => true,
        ]);
    }

    /**
     * Test storing a subscription with valid calculations.
     */
    public function test_admin_can_store_subscription_invoice(): void
    {
        $data = [
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'starts_at' => date('Y-m-d'),
            'months_count' => 3,
            'discount_percent' => 10,
            'payment_status' => 'paid',
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.store'), $data);

        $response->assertRedirect(route('admin.subscriptions.index'));

        // Gross = 500 * 3 = 1500. Discount = 150. Net = 1350.
        $this->assertDatabaseHas('clinic_billing', [
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'gross_amount' => 1500.00,
            'discount_percent' => 10.00,
            'discount_amount' => 150.00,
            'net_amount' => 1350.00,
            'payment_status' => 'paid',
        ]);
    }

    /**
     * Test validation fails when both discount percentage and amount are provided.
     */
    public function test_validation_fails_when_both_discounts_provided(): void
    {
        $data = [
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'starts_at' => date('Y-m-d'),
            'months_count' => 1,
            'discount_percent' => 10,
            'discount_amount' => 50,
            'payment_status' => 'pending',
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.store'), $data);

        $response->assertSessionHasErrors(['discount_percent']);
    }

    /**
     * Test validation fails if subscription ends_at exceeds clinic contract ends_at.
     */
    public function test_validation_fails_if_subscription_exceeds_clinic_contract(): void
    {
        $data = [
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'starts_at' => date('Y-m-d'),
            'months_count' => 12, // exceeds 6 months contract
            'payment_status' => 'pending',
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.store'), $data);

        $response->assertSessionHasErrors(['months_count']);
    }

    /**
     * Test validation fails if new subscription ends_at overlaps/precedes last subscription ends_at.
     */
    public function test_validation_fails_if_subscription_overlaps_previous(): void
    {
        // First billing ends in 2 months
        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500.00,
            'billing_cycle' => 'monthly',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+2 months')),
            'months_count' => 2,
            'gross_amount' => 1000.00,
            'net_amount' => 1000.00,
            'payment_status' => 'paid',
        ]);

        // Trying to store a subscription ending in 1 month (overlaps/precedes)
        $data = [
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'starts_at' => date('Y-m-d'),
            'months_count' => 1,
            'payment_status' => 'pending',
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.store'), $data);

        $response->assertSessionHasErrors(['starts_at']);
    }

    /**
     * Test admin can update subscription.
     */
    public function test_admin_can_update_subscription(): void
    {
        $billing = ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500.00,
            'billing_cycle' => 'monthly',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 month')),
            'months_count' => 1,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'payment_status' => 'pending',
        ]);

        $updateData = [
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 600.00, // custom amount edit on update
            'starts_at' => date('Y-m-d'),
            'months_count' => 2,
            'discount_amount' => 100,
            'payment_status' => 'paid',
        ];

        $response = $this->actingAs($this->admin)
            ->put(route('admin.subscriptions.update', $billing), $updateData);

        $response->assertRedirect(route('admin.subscriptions.index'));

        // Gross = 600 * 2 = 1200. Discount = 100. Net = 1100.
        $this->assertDatabaseHas('clinic_billing', [
            'id' => $billing->id,
            'amount' => 600.00,
            'gross_amount' => 1200.00,
            'discount_amount' => 100.00,
            'net_amount' => 1100.00,
            'payment_status' => 'paid',
        ]);
    }

    /**
     * Test admin can renew subscription.
     */
    public function test_admin_can_renew_subscription(): void
    {
        $billing = ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500.00,
            'billing_cycle' => 'monthly',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 month')),
            'months_count' => 1,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.renew', $billing));

        $response->assertRedirect(route('admin.subscriptions.index'));
        $this->assertDatabaseCount('clinic_billing', 2);
    }
}
