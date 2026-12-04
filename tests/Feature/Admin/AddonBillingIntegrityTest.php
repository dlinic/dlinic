<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicBilling;
use App\Models\Feature;
use App\Models\Package;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Admin\DashboardService;
use App\Services\Admin\FeatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Payment\Models\PaymentWebhookLog;
use Modules\Payment\Models\PlatformPaymentGateway;
use Modules\Payment\Services\BillingService;
use Tests\TestCase;

class AddonBillingIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Specialty $specialty;

    private Package $package;

    private Clinic $clinic;

    private Feature $oneTimeFeature;

    private Feature $monthlyFeature;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $this->specialty = Specialty::create([
            'name' => 'طب العيون',
            'is_active' => true,
        ]);

        // Create and delete ID 1 so our active package has ID != 1, proving no hardcoded fallback to package_id = 1.
        $deletedPkg = Package::create([
            'name' => 'باقة محذوفة',
            'price' => 100.00,
            'billing_cycle' => 'monthly',
            'is_active' => false,
        ]);
        $deletedPkg->delete();

        $this->package = Package::create([
            'name' => 'الباقة الاحترافية',
            'price' => 500.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $this->specialty->id,
            'doctor_name' => 'د. طارق منصور',
            'doctor_phone' => '01088776655',
            'name' => 'عيادة النور',
            'primary_color' => '#0f766e',
            'app_type' => 'white_label',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonths(6)->toDateString(),
        ]);

        $this->oneTimeFeature = Feature::create([
            'name' => 'تطبيق مستقل مخصص',
            'key' => 'custom_white_label_addon',
            'price' => 750.00,
            'price_type' => 'one_time',
            'is_active' => true,
        ]);

        $this->monthlyFeature = Feature::create([
            'name' => 'الرسائل النصية الشهرية',
            'key' => 'monthly_sms_addon',
            'price' => 150.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);
    }

    public function test_enabling_one_time_addon_creates_single_accurate_invoice_without_corrupting_package(): void
    {
        $subscription = ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
            'amount' => 500.00,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'months_count' => 1,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'payment_status' => 'paid',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.clinic-features.toggle'), [
                'clinic_id' => $this->clinic->id,
                'feature_id' => $this->oneTimeFeature->id,
                'is_enabled' => 1,
                'price' => 900.00,
            ])
            ->assertRedirect();

        $addonInvoice = ClinicBilling::addons()
            ->where('clinic_id', $this->clinic->id)
            ->where('feature_id', $this->oneTimeFeature->id)
            ->first();

        $this->assertNotNull($addonInvoice);
        $this->assertNull($addonInvoice->package_id);
        $this->assertSame(ClinicBilling::TYPE_ADDON, $addonInvoice->invoice_type);
        $this->assertSame(ClinicBilling::CYCLE_ONE_TIME, $addonInvoice->billing_cycle);
        $this->assertSame(0, $addonInvoice->months_count);
        $this->assertNull($addonInvoice->ends_at);
        $this->assertFalse($addonInvoice->auto_renew);
        $this->assertSame('pending', $addonInvoice->payment_status);
        $this->assertSame('900.00', (string) $addonInvoice->amount);
        $this->assertSame('900.00', (string) $addonInvoice->gross_amount);
        $this->assertSame('900.00', (string) $addonInvoice->net_amount);

        // Lazy & eager activeSubscription must still resolve to the clinic's subscription, not the add-on.
        $freshClinic = $this->clinic->fresh();
        $this->assertSame($subscription->id, $freshClinic->activeSubscription->id);
        $this->assertSame($this->package->id, $freshClinic->currentPackage()->id);

        $eagerClinic = Clinic::with('activeSubscription.package')->findOrFail($this->clinic->id);
        $this->assertSame($subscription->id, $eagerClinic->activeSubscription->id);
        $this->assertSame($this->package->id, $eagerClinic->activeSubscription->package->id);
    }

    public function test_toggling_and_re_enabling_one_time_addon_never_creates_duplicate_invoices(): void
    {
        // 1. Initial enable creates one pending invoice.
        $this->actingAs($this->admin)
            ->post(route('admin.clinic-features.toggle'), [
                'clinic_id' => $this->clinic->id,
                'feature_id' => $this->oneTimeFeature->id,
                'is_enabled' => 1,
                'price' => 750.00,
            ])
            ->assertRedirect();

        $this->assertSame(1, ClinicBilling::addons()->where('clinic_id', $this->clinic->id)->count());

        // 2. Saving notes while already enabled must not duplicate.
        $this->actingAs($this->admin)
            ->post(route('admin.clinic-features.toggle'), [
                'clinic_id' => $this->clinic->id,
                'feature_id' => $this->oneTimeFeature->id,
                'is_enabled' => 1,
                'price' => 750.00,
                'notes' => 'تحديث ملاحظات فقط',
            ])
            ->assertRedirect();

        $this->assertSame(1, ClinicBilling::addons()->where('clinic_id', $this->clinic->id)->count());

        // 3. Disable and re-enable while pending must keep the single pending invoice (updating price if changed).
        $this->actingAs($this->admin)
            ->post(route('admin.clinic-features.toggle'), [
                'clinic_id' => $this->clinic->id,
                'feature_id' => $this->oneTimeFeature->id,
                'is_enabled' => 0,
                'notes' => 'تعطيل مؤقت',
            ])
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->post(route('admin.clinic-features.toggle'), [
                'clinic_id' => $this->clinic->id,
                'feature_id' => $this->oneTimeFeature->id,
                'is_enabled' => 1,
                'price' => 800.00,
            ])
            ->assertRedirect();

        $this->assertSame(1, ClinicBilling::addons()->where('clinic_id', $this->clinic->id)->count());
        $pendingInvoice = ClinicBilling::addons()->where('clinic_id', $this->clinic->id)->first();
        $this->assertSame('800.00', (string) $pendingInvoice->net_amount);

        // 4. Mark paid, then disable and re-enable via all entry points -> still 1 invoice!
        $pendingInvoice->update(['payment_status' => 'paid']);

        $this->actingAs($this->admin)
            ->post(route('admin.clinics.toggle-feature', ['clinic' => $this->clinic, 'feature' => $this->oneTimeFeature]), [
                'is_enabled' => 0,
            ])
            ->assertOk();

        $this->actingAs($this->admin)
            ->post(route('admin.clinics.toggle-feature', ['clinic' => $this->clinic, 'feature' => $this->oneTimeFeature]), [
                'is_enabled' => 1,
            ])
            ->assertOk();

        app(FeatureService::class)->activateFeatureForClinic($this->clinic, $this->oneTimeFeature);

        $this->assertSame(1, ClinicBilling::addons()->where('clinic_id', $this->clinic->id)->count());

        // 5. If previous invoice was refunded, re-enabling issues a fresh pending invoice.
        $pendingInvoice->update(['payment_status' => 'refunded']);
        $this->actingAs($this->admin)
            ->post(route('admin.clinic-features.toggle'), [
                'clinic_id' => $this->clinic->id,
                'feature_id' => $this->oneTimeFeature->id,
                'is_enabled' => 0,
                'notes' => 'استرداد وإيقاف',
            ])
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->post(route('admin.clinic-features.toggle'), [
                'clinic_id' => $this->clinic->id,
                'feature_id' => $this->oneTimeFeature->id,
                'is_enabled' => 1,
                'price' => 750.00,
            ])
            ->assertRedirect();

        $this->assertSame(2, ClinicBilling::addons()->where('clinic_id', $this->clinic->id)->count());
        $this->assertSame(1, ClinicBilling::addons()->where('clinic_id', $this->clinic->id)->where('payment_status', 'pending')->count());
    }

    public function test_one_time_feature_included_in_package_does_not_generate_addon_invoice(): void
    {
        $this->package->features()->attach($this->oneTimeFeature->id);

        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
            'amount' => 500.00,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'months_count' => 1,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'payment_status' => 'paid',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.clinic-features.toggle'), [
                'clinic_id' => $this->clinic->id,
                'feature_id' => $this->oneTimeFeature->id,
                'is_enabled' => 1,
            ])
            ->assertRedirect();

        $this->assertSame(0, ClinicBilling::addons()->where('clinic_id', $this->clinic->id)->count());
    }

    public function test_dashboard_includes_addon_revenues_and_unpaid_amounts_alongside_subscriptions(): void
    {
        // Paid subscription: 500
        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
            'amount' => 500.00,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'months_count' => 1,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'payment_status' => 'paid',
        ]);

        // 100% discounted paid subscription: must remain 0, not fallback to amount
        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
            'amount' => 400.00,
            'gross_amount' => 400.00,
            'discount_percent' => 100.00,
            'discount_amount' => 400.00,
            'net_amount' => 0.00,
            'months_count' => 1,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->addMonth()->toDateString(),
            'ends_at' => now()->addMonths(2)->toDateString(),
            'payment_status' => 'paid',
        ]);

        // Paid new add-on: 900
        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => null,
            'feature_id' => $this->oneTimeFeature->id,
            'invoice_type' => ClinicBilling::TYPE_ADDON,
            'amount' => 900.00,
            'gross_amount' => 900.00,
            'net_amount' => 900.00,
            'months_count' => 0,
            'billing_cycle' => ClinicBilling::CYCLE_ONE_TIME,
            'starts_at' => now()->toDateString(),
            'ends_at' => null,
            'payment_status' => 'paid',
        ]);

        // Legacy unpaid-net_amount paid add-on row: amount 300, gross/net 0 -> must count 300
        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => null,
            'feature_id' => $this->oneTimeFeature->id,
            'invoice_type' => ClinicBilling::TYPE_ADDON,
            'amount' => 300.00,
            'gross_amount' => 0.00,
            'net_amount' => 0.00,
            'months_count' => 0,
            'billing_cycle' => ClinicBilling::CYCLE_ONE_TIME,
            'starts_at' => now()->toDateString(),
            'ends_at' => null,
            'payment_status' => 'paid',
        ]);

        // Unpaid pending add-on (750) + legacy unpaid failed row (250) -> 1000
        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => null,
            'feature_id' => $this->oneTimeFeature->id,
            'invoice_type' => ClinicBilling::TYPE_ADDON,
            'amount' => 750.00,
            'gross_amount' => 750.00,
            'net_amount' => 750.00,
            'months_count' => 0,
            'billing_cycle' => ClinicBilling::CYCLE_ONE_TIME,
            'starts_at' => now()->toDateString(),
            'ends_at' => null,
            'payment_status' => 'pending',
        ]);

        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => null,
            'feature_id' => $this->oneTimeFeature->id,
            'invoice_type' => ClinicBilling::TYPE_ADDON,
            'amount' => 250.00,
            'gross_amount' => 0.00,
            'net_amount' => 0.00,
            'months_count' => 0,
            'billing_cycle' => ClinicBilling::CYCLE_ONE_TIME,
            'starts_at' => now()->toDateString(),
            'ends_at' => null,
            'payment_status' => 'failed',
        ]);

        $stats = app(DashboardService::class)->getStats(true);

        $this->assertEquals(1700.00, $stats['revenues']['total']);
        $this->assertEquals(1700.00, $stats['revenues']['monthly']);
        $this->assertEquals(1700.00, $stats['revenues']['annual']);
        $this->assertSame(2, $stats['revenues']['unpaid_count']);
        $this->assertEquals(1000.00, $stats['revenues']['unpaid_amount']);
        $this->assertEquals(1700.00, $stats['charts']['revenue_monthly'][now()->month - 1]);
    }

    public function test_addon_invoice_does_not_block_subscriptions_or_charge_monthly_and_renders_cleanly(): void
    {
        $subscription = ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
            'amount' => 500.00,
            'gross_amount' => 500.00,
            'net_amount' => 500.00,
            'months_count' => 1,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'payment_status' => 'paid',
        ]);

        // Enable both a one_time feature (750) and a monthly feature (150).
        $this->actingAs($this->admin)->post(route('admin.clinic-features.toggle'), [
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->oneTimeFeature->id,
            'is_enabled' => 1,
        ])->assertRedirect();

        $this->actingAs($this->admin)->post(route('admin.clinic-features.toggle'), [
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->monthlyFeature->id,
            'is_enabled' => 1,
        ])->assertRedirect();

        $addonInvoice = ClinicBilling::addons()->where('clinic_id', $this->clinic->id)->firstOrFail();

        // Monthly price breakdown must include package (500) + monthly add-on (150) = 650, NOT one_time (750).
        $details = app(BillingService::class)->getClinicPackageDetails($this->clinic);
        $this->assertEquals(150.00, $details['active_features_sum']);
        $this->assertEquals(650.00, $details['monthly_price']);

        // Creating a subsequent monthly subscription invoice must NOT fail with date overlap error.
        $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.store'), [
                'clinic_id' => $this->clinic->id,
                'package_id' => $this->package->id,
                'starts_at' => now()->addMonth()->toDateString(),
                'months_count' => 1,
                'payment_status' => 'pending',
            ])
            ->assertRedirect(route('admin.subscriptions.index'));

        $this->assertSame(2, ClinicBilling::subscriptions()->where('clinic_id', $this->clinic->id)->count());

        // Renewing an add-on invoice must be blocked cleanly.
        $this->actingAs($this->admin)
            ->post(route('admin.subscriptions.renew', $addonInvoice))
            ->assertSessionHasErrors('renew');

        // Subscriptions views, invoice, edit, update, and clinic show page must render cleanly.
        $this->actingAs($this->admin)->get(route('admin.subscriptions.index'))->assertOk()->assertSee($this->oneTimeFeature->name);
        $this->actingAs($this->admin)->get(route('admin.subscriptions.invoice', $addonInvoice))->assertOk()->assertSee($this->oneTimeFeature->name);
        $this->actingAs($this->admin)->get(route('admin.subscriptions.edit', $addonInvoice))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.clinics.show', $this->clinic))->assertOk();

        $this->actingAs($this->admin)
            ->put(route('admin.subscriptions.update', $addonInvoice), [
                'clinic_id' => $this->clinic->id,
                'package_id' => null,
                'amount' => 999.00, // The submitted value must not replace the stored invoice price.
                'starts_at' => now()->toDateString(),
                'months_count' => 0,
                'discount_amount' => 50.00,
                'payment_status' => 'paid',
            ])
            ->assertRedirect(route('admin.subscriptions.index'));

        $addonInvoice->refresh();
        $this->assertSame('750.00', (string) $addonInvoice->amount);
        $this->assertSame('700.00', (string) $addonInvoice->net_amount);
        $this->assertSame('paid', $addonInvoice->payment_status);
        $this->assertNull($addonInvoice->ends_at);
    }

    public function test_paymob_webhook_settling_addon_invoice_does_not_change_clinic_contract_end_date(): void
    {
        $hmacSecret = 'platform-addon-hmac-secret';
        $integrationId = '731009';

        PlatformPaymentGateway::create([
            'gateway_name' => 'paymob',
            'is_active' => true,
            'mode' => 'sandbox_test',
            'api_key' => 'platform-key',
            'integration_id_card' => $integrationId,
            'iframe_id' => '813009',
            'hmac_secret' => 'generic-hmac',
            'currency' => 'EGP',
            'extra_settings' => [
                'sandbox_api_key' => 'sandbox-key',
                'sandbox_integration_id_card' => $integrationId,
                'sandbox_iframe_id' => '813009',
                'sandbox_hmac_secret' => $hmacSecret,
            ],
        ]);

        $originalEndsAt = $this->clinic->ends_at->toDateString();

        $addonInvoice = ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => null,
            'feature_id' => $this->oneTimeFeature->id,
            'invoice_type' => ClinicBilling::TYPE_ADDON,
            'amount' => 750.00,
            'gross_amount' => 750.00,
            'net_amount' => 750.00,
            'months_count' => 0,
            'billing_cycle' => ClinicBilling::CYCLE_ONE_TIME,
            'starts_at' => now()->toDateString(),
            'ends_at' => null,
            'payment_status' => 'pending',
        ]);

        $object = [
            'amount_cents' => 75000,
            'created_at' => now()->toIso8601String(),
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 'ADDON-TXN-'.$addonInvoice->id,
            'integration_id' => $integrationId,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => '900000789', 'merchant_order_id' => "billing:{$addonInvoice->clinic_id}:{$addonInvoice->id}"],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '1111',
            'source_data_sub_type' => 'Visa',
            'source_data_type' => 'card',
            'success' => 'true',
        ];

        $fields = [
            'amount_cents', 'created_at', 'currency', 'error_occured', 'has_parent_transaction',
            'id', 'integration_id', 'is_3d_secure', 'is_auth', 'is_capture', 'is_refunded',
            'is_standalone_payment', 'is_voided',
        ];
        $canonical = '';
        foreach ($fields as $field) {
            $canonical .= (string) $object[$field];
        }
        $canonical .= (string) $object['order']['id'];
        foreach (['owner', 'pending', 'source_data_pan', 'source_data_sub_type', 'source_data_type', 'success'] as $field) {
            $canonical .= (string) $object[$field];
        }
        $hmac = hash_hmac('sha512', $canonical, $hmacSecret);

        \Illuminate\Support\Facades\Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => \Illuminate\Support\Facades\Http::response(['token' => 'addon-inquiry-auth']),
            'https://accept.paymob.com/api/acceptance/transactions/*' => \Illuminate\Support\Facades\Http::response($object),
        ]);

        $this->postJson('/api/v1/billing/paymob/webhook', ['obj' => $object, 'hmac' => $hmac])
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertSame('paid', $addonInvoice->fresh()->payment_status);
        $this->assertSame($originalEndsAt, $this->clinic->fresh()->ends_at->toDateString());
        $this->assertDatabaseHas('payment_webhook_logs', [
            'transaction_id' => $object['id'],
            'status' => 'processed',
        ]);
    }
}
