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

    public function test_subscription_create_renders_a_real_previous_invoice_date_placeholder(): void
    {
        $this->actingAs($this->admin)->get(route('admin.subscriptions.create'))
            ->assertOk()->assertSee('<span id="lastBillingEndsSpan"></span>', false)
            ->assertDontSee('&lt;span id=', false);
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

    public function test_new_invoice_uses_selected_package_for_price_and_included_addons(): void
    {
        $feature = \Modules\Clinic\Models\Feature::factory()->create(['price_type' => 'monthly', 'price' => 80]);
        $newPackage = Package::create(['name' => 'New package', 'price' => 800, 'billing_cycle' => 'monthly', 'is_active' => true]);
        $newPackage->features()->attach($feature->id);
        \Modules\Clinic\Models\ClinicFeature::create([
            'clinic_id' => $this->clinic->id, 'feature_id' => $feature->id, 'price' => 80, 'is_enabled' => true,
        ]);
        ClinicBilling::create([
            'clinic_id' => $this->clinic->id, 'package_id' => $this->package->id, 'amount' => 500,
            'billing_cycle' => 'monthly', 'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(), 'months_count' => 1,
            'gross_amount' => 500, 'net_amount' => 500, 'payment_status' => 'paid',
        ]);
        $this->actingAs($this->admin)->post(route('admin.subscriptions.store'), [
            'clinic_id' => $this->clinic->id, 'package_id' => $newPackage->id,
            'starts_at' => now()->addMonth()->toDateString(), 'months_count' => 1,
            'payment_status' => 'pending',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clinic_billing', [
            'clinic_id' => $this->clinic->id, 'package_id' => $newPackage->id,
            'amount' => 800, 'gross_amount' => 800, 'net_amount' => 800,
        ]);
    }

    public function test_package_change_rejects_paid_invoice_before_changing_features(): void
    {
        $feature = \Modules\Clinic\Models\Feature::factory()->create(['is_active' => true]);
        $newPackage = Package::create(['name' => 'New package', 'price' => 800, 'billing_cycle' => 'monthly']);
        $newPackage->features()->attach($feature->id);
        $invoice = ClinicBilling::create([
            'clinic_id' => $this->clinic->id, 'package_id' => $this->package->id, 'amount' => 500,
            'billing_cycle' => 'monthly', 'starts_at' => now()->toDateString(), 'ends_at' => now()->addMonth()->toDateString(),
            'payment_status' => 'paid',
        ]);
        try {
            app(\Modules\Clinic\Services\ClinicService::class)->confirmPackageChange($this->clinic, $newPackage);
            $this->fail('Paid invoice should prevent package changes.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('package_id', $exception->errors());
        }
        $this->assertSame($this->package->id, $invoice->fresh()->package_id);
        $this->assertDatabaseMissing('clinic_features', ['clinic_id' => $this->clinic->id, 'feature_id' => $feature->id]);
    }

    public function test_package_change_keeps_included_features_and_skips_inactive_features(): void
    {
        $active = \Modules\Clinic\Models\Feature::factory()->create(['is_active' => true]);
        $inactive = \Modules\Clinic\Models\Feature::factory()->create(['is_active' => false]);
        $newPackage = Package::create(['name' => 'New package', 'price' => 800, 'billing_cycle' => 'monthly']);
        $newPackage->features()->attach([$active->id, $inactive->id]);

        app(\Modules\Clinic\Services\ClinicService::class)->confirmPackageChange($this->clinic, $newPackage, [$active->id]);

        $this->assertDatabaseHas('clinic_features', ['clinic_id' => $this->clinic->id, 'feature_id' => $active->id, 'is_enabled' => true]);
        $this->assertDatabaseMissing('clinic_features', ['clinic_id' => $this->clinic->id, 'feature_id' => $inactive->id]);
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

    public function test_invoice_rejects_excessive_discount_and_duration(): void
    {
        $payload = [
            'clinic_id' => $this->clinic->id, 'package_id' => $this->package->id,
            'starts_at' => now()->toDateString(), 'months_count' => 1,
            'discount_amount' => 10000, 'payment_status' => 'pending',
        ];
        $this->actingAs($this->admin)->post(route('admin.subscriptions.store'), $payload)->assertSessionHasErrors('discount_amount');
        $payload['discount_amount'] = 0;
        $payload['months_count'] = 99999999;
        $this->actingAs($this->admin)->post(route('admin.subscriptions.store'), $payload)->assertSessionHasErrors('months_count');
        $this->assertDatabaseMissing('clinic_billing', ['clinic_id' => $this->clinic->id]);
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
            'amount' => 600.00, // A forged amount must not replace the invoice price.
            'starts_at' => date('Y-m-d'),
            'months_count' => 2,
            'discount_amount' => 100,
            'payment_status' => 'paid',
        ];

        $response = $this->actingAs($this->admin)
            ->put(route('admin.subscriptions.update', $billing), $updateData);

        $response->assertRedirect(route('admin.subscriptions.index'));

        // Gross = stored price 500 * 2; discount = 100.
        $this->assertDatabaseHas('clinic_billing', [
            'id' => $billing->id,
            'amount' => 500.00,
            'gross_amount' => 1000.00,
            'discount_amount' => 100.00,
            'net_amount' => 900.00,
            'payment_status' => 'paid',
        ]);
    }

    /**
     * Test admin can renew subscription as a pending renewal request by default.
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

        $renewal = ClinicBilling::where('renewed_from_billing_id', $billing->id)->first();
        $this->assertNotNull($renewal);
        $this->assertSame('pending', $renewal->payment_status);
        $this->assertFalse($renewal->auto_renew);
        $this->assertNull($renewal->collected_by);
        $this->assertNull($renewal->payment_reference);
    }

    /**
     * Test repeating renewal on the same invoice is permanently blocked.
     */
    public function test_duplicate_renewal_on_same_invoice_is_blocked(): void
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

        $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.renew', $billing))
            ->assertRedirect(route('admin.subscriptions.index'));

        $secondResponse = $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.renew', $billing));

        $secondResponse->assertSessionHasErrors('renew');
        $this->assertDatabaseCount('clinic_billing', 2);
    }

    /**
     * Test renewing an older invoice when a newer subscription invoice exists is blocked.
     */
    public function test_renewing_superseded_invoice_is_blocked(): void
    {
        $olderBilling = ClinicBilling::create([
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

        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500.00,
            'billing_cycle' => 'monthly',
            'starts_at' => date('Y-m-d', strtotime('+1 month')),
            'ends_at' => date('Y-m-d', strtotime('+2 months')),
            'months_count' => 1,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.renew', $olderBilling));

        $response->assertSessionHasErrors('renew');
        $this->assertDatabaseCount('clinic_billing', 2);
    }

    public function test_renewing_an_older_invoice_with_the_same_end_date_is_blocked(): void
    {
        $attributes = [
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500,
            'billing_cycle' => 'monthly',
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-02-01',
            'months_count' => 1,
            'gross_amount' => 500,
            'net_amount' => 500,
            'payment_status' => 'paid',
        ];
        $older = ClinicBilling::create($attributes);
        ClinicBilling::create($attributes);

        try {
            app(\Modules\Payment\Services\BillingService::class)->renewSubscription($older);
            $this->fail('The older invoice must not be renewable.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('renew', $exception->errors());
        }
        $this->assertDatabaseCount('clinic_billing', 2);
    }

    /**
     * Test renewing an unpaid invoice is blocked.
     */
    public function test_renewing_unpaid_invoice_is_blocked(): void
    {
        $pendingBilling = ClinicBilling::create([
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

        $response = $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.renew', $pendingBilling));

        $response->assertSessionHasErrors('renew');
        $this->assertDatabaseCount('clinic_billing', 1);
    }

    /**
     * Test manual collection renewal requires payment reference and collection reason.
     */
    public function test_manual_collection_renewal_requires_reference_and_reason(): void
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
            ->post(route('admin.subscriptions.renew', $billing), [
                'renewal_mode' => 'manual_collection',
                'payment_reference' => '   ',
                'collection_reason' => '',
            ]);

        $response->assertSessionHasErrors(['payment_reference', 'collection_reason']);
        $this->assertDatabaseCount('clinic_billing', 1);
    }

    /**
     * Test manual collection renewal records paid status, reference, reason, and actor identity.
     */
    public function test_manual_collection_renewal_records_audit_trail_and_paid_status(): void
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
            ->post(route('admin.subscriptions.renew', $billing), [
                'renewal_mode' => 'manual_collection',
                'payment_reference' => 'REC-2026-991',
                'collection_reason' => 'تحصيل نقدي مؤكد في مقر العيادة',
            ]);

        $response->assertRedirect(route('admin.subscriptions.index'));
        $this->assertDatabaseCount('clinic_billing', 2);

        $renewal = ClinicBilling::where('renewed_from_billing_id', $billing->id)->first();
        $this->assertNotNull($renewal);
        $this->assertSame('paid', $renewal->payment_status);
        $this->assertFalse($renewal->auto_renew);
        $this->assertSame('REC-2026-991', $renewal->payment_reference);
        $this->assertSame('تحصيل نقدي مؤكد في مقر العيادة', $renewal->collection_reason);
        $this->assertSame($this->admin->id, $renewal->collected_by);
        $this->assertNotNull($renewal->collected_at);

        $this->assertDatabaseHas('activity_logs', [
            'clinic_id' => $this->clinic->id,
            'action' => 'renew_subscription_manual_collection',
            'causer_id' => $this->admin->id,
            'subject_id' => $renewal->id,
        ]);
    }

    /**
     * Test storing an invoice whose ends_at is later than the last invoice but whose interval still overlaps is rejected.
     */
    public function test_store_rejects_partial_overlap_even_when_new_ends_at_is_later(): void
    {
        $this->clinic->update([
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
        ]);

        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500.00,
            'billing_cycle' => 'monthly',
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-01-31',
            'months_count' => 1,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.store'), [
                'clinic_id' => $this->clinic->id,
                'package_id' => $this->package->id,
                'starts_at' => '2026-01-15',
                'months_count' => 1, // ends_at = 2026-02-15 (> 2026-01-31), still overlaps Jan 15..31
                'payment_status' => 'pending',
            ]);

        $response->assertSessionHasErrors(['starts_at']);
        $this->assertDatabaseCount('clinic_billing', 1);
    }

    /**
     * Test storing rejects enclosing overlaps while allowing adjacent and non-overlapping historical gap periods.
     */
    public function test_store_rejects_enclosing_overlap_and_allows_adjacent_and_historical_gap_periods(): void
    {
        $this->clinic->update([
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
        ]);

        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500.00,
            'billing_cycle' => 'monthly',
            'starts_at' => '2026-03-01',
            'ends_at' => '2026-04-01',
            'months_count' => 1,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'payment_status' => 'paid',
        ]);

        // Enclosing range (2026-02-15 to 2026-04-15) must be rejected
        $enclosingResponse = $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.store'), [
                'clinic_id' => $this->clinic->id,
                'package_id' => $this->package->id,
                'starts_at' => '2026-02-15',
                'months_count' => 2,
                'payment_status' => 'pending',
            ]);
        $enclosingResponse->assertSessionHasErrors(['starts_at']);

        // Non-overlapping historical gap (2026-01-01 to 2026-03-01) must be allowed
        $historicalResponse = $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.store'), [
                'clinic_id' => $this->clinic->id,
                'package_id' => $this->package->id,
                'starts_at' => '2026-01-01',
                'months_count' => 2,
                'payment_status' => 'paid',
            ]);
        $historicalResponse->assertRedirect(route('admin.subscriptions.index'));

        // Adjacent next period (2026-04-01 to 2026-05-01) must be allowed
        $adjacentResponse = $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.store'), [
                'clinic_id' => $this->clinic->id,
                'package_id' => $this->package->id,
                'starts_at' => '2026-04-01',
                'months_count' => 1,
                'payment_status' => 'pending',
            ]);
        $adjacentResponse->assertRedirect(route('admin.subscriptions.index'));

        $this->assertDatabaseCount('clinic_billing', 3);
    }

    /**
     * Test updating an older/historical invoice is permitted when newer invoices exist,
     * both for financial/status corrections and for non-overlapping period adjustments.
     */
    public function test_admin_can_correct_historical_invoice_when_newer_invoices_exist(): void
    {
        $this->clinic->update([
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
        ]);

        $olderBilling = ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500.00,
            'billing_cycle' => 'monthly',
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-02-01',
            'months_count' => 1,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'payment_status' => 'pending',
        ]);

        // Newer invoice exists after $olderBilling
        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500.00,
            'billing_cycle' => 'monthly',
            'starts_at' => '2026-03-01',
            'ends_at' => '2026-04-01',
            'months_count' => 1,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'payment_status' => 'paid',
        ]);

        // 1. Financial/status correction on $olderBilling with unchanged dates
        $statusEditResponse = $this->actingAs($this->admin)
            ->put(route('admin.subscriptions.update', $olderBilling), [
                'clinic_id' => $this->clinic->id,
                'package_id' => $this->package->id,
                'amount' => 450.00,
                'starts_at' => '2026-01-01',
                'months_count' => 1,
                'discount_amount' => 50.00,
                'payment_status' => 'paid',
            ]);
        $statusEditResponse->assertRedirect(route('admin.subscriptions.index'));

        $this->assertDatabaseHas('clinic_billing', [
            'id' => $olderBilling->id,
            'amount' => 500.00,
            'discount_amount' => 50.00,
            'net_amount' => 450.00,
            'payment_status' => 'paid',
        ]);

        // 2. Non-overlapping period adjustment on $olderBilling (moved to 2026-02-01..2026-03-01)
        $periodEditResponse = $this->actingAs($this->admin)
            ->put(route('admin.subscriptions.update', $olderBilling), [
                'clinic_id' => $this->clinic->id,
                'package_id' => $this->package->id,
                'amount' => 450.00,
                'starts_at' => '2026-02-01',
                'months_count' => 1,
                'payment_status' => 'paid',
            ]);
        $periodEditResponse->assertRedirect(route('admin.subscriptions.index'));

        $olderBilling->refresh();
        $this->assertSame('2026-02-01', $olderBilling->starts_at->format('Y-m-d'));
        $this->assertSame('2026-03-01', $olderBilling->ends_at->format('Y-m-d'));
    }

    /**
     * Test updating an invoice's period into an overlapping range with another invoice is rejected.
     */
    public function test_update_rejects_period_change_that_overlaps_another_invoice(): void
    {
        $this->clinic->update([
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
        ]);

        $firstBilling = ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500.00,
            'billing_cycle' => 'monthly',
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-02-01',
            'months_count' => 1,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'payment_status' => 'paid',
        ]);

        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500.00,
            'billing_cycle' => 'monthly',
            'starts_at' => '2026-02-01',
            'ends_at' => '2026-03-01',
            'months_count' => 1,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.subscriptions.update', $firstBilling), [
                'clinic_id' => $this->clinic->id,
                'package_id' => $this->package->id,
                'amount' => 500.00,
                'starts_at' => '2026-01-01',
                'months_count' => 2, // 2026-01-01..2026-03-01 overlaps second invoice
                'payment_status' => 'paid',
            ]);

        $response->assertSessionHasErrors(['starts_at']);

        $firstBilling->refresh();
        $this->assertSame('2026-02-01', $firstBilling->ends_at->format('Y-m-d'));
    }

    /**
     * Test renewing an invoice is rejected if the resulting period overlaps an already-existing invoice.
     */
    public function test_renew_rejects_when_next_period_overlaps_existing_newer_invoice(): void
    {
        $firstBilling = ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500.00,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'months_count' => 1,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'payment_status' => 'paid',
        ]);

        // Unlinked newer invoice covering the next month (not created via renewed_from_billing_id)
        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500.00,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->addMonth()->toDateString(),
            'ends_at' => now()->addMonths(2)->toDateString(),
            'months_count' => 1,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.renew', $firstBilling));

        $response->assertSessionHasErrors(['renew']);
        $this->assertDatabaseCount('clinic_billing', 2);
    }
}
