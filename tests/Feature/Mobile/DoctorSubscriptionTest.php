<?php

declare(strict_types=1);

namespace Tests\Feature\Mobile;

use App\Mail\SubscriptionPaymentConfirmationMail;
use App\Models\Clinic;
use App\Models\Permission;
use App\Models\Specialty;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Feature;
use Modules\Clinic\Models\Package;
use Modules\Clinic\Models\Role;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\PlatformPaymentGateway;
use Tests\TestCase;

class DoctorSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;
    private ClinicStaff $doctor;
    private Package $basicPackage;
    private Package $proPackage;
    private Feature $includedFeature;
    private Feature $proFeature;
    private Feature $oneTimeFeature;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        $specialty = Specialty::create([
            'name' => 'طب الأسنان',
            'slug' => 'dentistry',
            'is_active' => true,
        ]);

        $this->includedFeature = Feature::updateOrCreate(
            ['key' => 'online-booking'],
            [
                'name' => 'الحجز الإلكتروني',
                'description' => 'حجز المواعيد أونلاين',
                'price' => 100,
                'price_type' => 'monthly',
                'is_active' => true,
            ]
        );

        $this->proFeature = Feature::updateOrCreate(
            ['key' => 'video-consultations'],
            [
                'name' => 'استشارات الفيديو',
                'description' => 'مكالمات الفيديو الطبية',
                'price' => 300,
                'price_type' => 'monthly',
                'is_active' => true,
            ]
        );

        $this->oneTimeFeature = Feature::updateOrCreate(
            ['key' => 'custom-branding'],
            [
                'name' => 'تخصيص الهوية البصرية',
                'description' => 'هوية خاصة وتفعيل دائم',
                'price' => 1500,
                'price_type' => 'one_time',
                'is_active' => true,
            ]
        );

        $this->basicPackage = Package::create([
            'name' => 'الباقة الأساسية',
            'slug' => 'basic-pkg',
            'description' => 'لبدء تشغيل العيادة',
            'price' => 500,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
        $this->basicPackage->features()->sync([$this->includedFeature->id]);

        $this->proPackage = Package::create([
            'name' => 'الباقة الاحترافية',
            'slug' => 'pro-pkg',
            'description' => 'للمراكز المتقدمة',
            'price' => 1200,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
        $this->proPackage->features()->sync([$this->includedFeature->id, $this->proFeature->id]);

        $this->clinic = Clinic::create([
            'name' => 'عيادة النور الطبية',
            'slug' => 'alnoor-clinic',
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. أحمد محمد',
            'doctor_phone' => '01012345678',
            'doctor_email' => 'doctor@alnoor.test',
            'primary_color' => '#0284c7',
            'app_type' => 'workspace',
            'status' => 'active',
            'starts_at' => now()->subMonths(2)->toDateString(),
            'ends_at' => now()->addDays(15)->toDateString(),
        ]);

        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->includedFeature->id,
            'is_enabled' => true,
            'price' => $this->includedFeature->price,
            'enabled_at' => now(),
        ]);

        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->basicPackage->id,
            'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
            'amount' => 500,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->subDays(15)->toDateString(),
            'ends_at' => now()->addDays(15)->toDateString(),
            'months_count' => 1,
            'gross_amount' => 500,
            'net_amount' => 500,
            'payment_status' => 'paid',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);
        $doctorRole->permissions()->sync(Permission::pluck('id')->all());

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'أحمد محمد',
            'phone' => '01012345678',
            'email' => 'doctor@alnoor.test',
            'password' => bcrypt('Secret123!'),
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);

        PlatformPaymentGateway::create([
            'gateway_name' => 'paymob',
            'is_active' => true,
            'mode' => 'test',
            'api_key' => 'test_platform_api_key',
            'integration_id_card' => '111222',
            'integration_id_wallet' => '333444',
            'iframe_id' => '555666',
            'hmac_secret' => 'super_secret_hmac_key_12345',
            'currency' => 'EGP',
        ]);
    }

    public function test_permission_seeder_registers_manage_subscriptions(): void
    {
        $perm = Permission::where('key', 'manage_subscriptions')->first();
        $this->assertNotNull($perm);
        $this->assertTrue($perm->is_active);
        $this->assertNull($perm->feature_id);
    }

    public function test_invoice_downloads_as_pdf_for_its_own_clinic_only(): void
    {
        $invoice = ClinicBilling::where('clinic_id', $this->clinic->id)->firstOrFail();

        $this->actingAs($this->doctor, 'staff')
            ->get("/mobile/doctor-admin/subscription/invoices/{$invoice->id}")
            ->assertOk()
            ->assertSee(route('mobile.doctor-admin.subscription.invoice.pdf', $invoice->id), false);

        $response = $this->actingAs($this->doctor, 'staff')
            ->get("/mobile/doctor-admin/subscription/invoices/{$invoice->id}/pdf");
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->streamedContent());

        $this->actingAs($this->doctor, 'staff')
            ->get('/mobile/doctor-admin/subscription/invoices/999999/pdf')
            ->assertNotFound();
    }

    public function test_doctor_and_authorized_staff_can_access_subscription_screens_while_unauthorized_staff_gets_403(): void
    {
        // 1. Doctor Owner
        $this->actingAs($this->doctor, 'staff')
            ->get('/mobile/doctor-admin/subscription')
            ->assertOk()
            ->assertSee('الباقة الأساسية')
            ->assertSee('تجديد الباقة الحالية')
            ->assertSee('عرض الباقات والمميزات الأخرى');

        // 2. Staff WITHOUT manage_subscriptions (even if they have manage_billing)
        $billingOnlyRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'استقبال وكاشير',
            'is_default' => false,
        ]);
        $manageBillingPerm = Permission::where('key', 'manage_billing')->first();
        $billingOnlyRole->permissions()->sync([$manageBillingPerm->id]);

        $receptionist = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $billingOnlyRole->id,
            'staff_type' => 'secretary',
            'name' => 'سارة علي',
            'phone' => '01099988877',
            'password' => bcrypt('Secret123!'),
            'is_active' => true,
        ]);

        $this->actingAs($receptionist, 'staff')
            ->get('/mobile/doctor-admin/subscription')
            ->assertForbidden();

        // 3. Staff WITH manage_subscriptions
        $subPerm = Permission::where('key', 'manage_subscriptions')->firstOrFail();
        $billingOnlyRole->permissions()->sync([$subPerm->id]);

        $this->actingAs($receptionist->fresh(), 'staff')
            ->get('/mobile/doctor-admin/subscription')
            ->assertOk();
    }

    public function test_captured_payment_on_auto_cancelled_self_service_invoice_still_settles(): void
    {
        Mail::fake();

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'paymob_auth_tok'], 200),
            'https://accept.paymob.com/api/ecommerce/orders' => Http::response(['id' => 987654], 200),
            'https://accept.paymob.com/api/acceptance/payment_keys' => Http::response(['token' => 'paymob_pay_key'], 200),
        ]);

        $expectedStart = now()->addDays(15)->toDateString();

        // First renewal checkout: creates pending invoice #1 with a live Paymob link.
        $this->actingAs($this->doctor, 'staff')
            ->post('/mobile/doctor-admin/subscription/renew/pay', [
                'months_count' => 1,
                'starts_at' => $expectedStart,
                'payment_method' => 'card',
            ])
            ->assertRedirect('https://accept.paymob.com/api/acceptance/iframes/555666?payment_token=paymob_pay_key');

        $firstBilling = ClinicBilling::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic->id)
            ->where('payment_status', 'pending')
            ->latest('id')
            ->firstOrFail();
        $firstBillingId = (int) $firstBilling->id;

        // Second renewal checkout: the service auto-cancels pending invoice #1.
        $this->actingAs($this->doctor, 'staff')
            ->post('/mobile/doctor-admin/subscription/renew/pay', [
                'months_count' => 1,
                'starts_at' => $expectedStart,
                'payment_method' => 'card',
            ])
            ->assertRedirect('https://accept.paymob.com/api/acceptance/iframes/555666?payment_token=paymob_pay_key');

        $firstBilling->refresh();
        $this->assertSame('failed', $firstBilling->payment_status, 'Invoice #1 should have been auto-cancelled.');

        // The doctor completes the older checkout link: a valid signed capture.
        $this->sendSignedPaymobPlatformWebhook(
            billingId: $firstBillingId,
            transactionId: '777000111',
            orderId: '987654',
            amountCents: 50000,
            integrationId: '111222'
        )->assertOk();

        // The captured money must settle instead of vanishing in a 409.
        $firstBilling->refresh();
        $this->assertSame('paid', $firstBilling->payment_status);
        $this->assertSame('777000111', $firstBilling->paymob_transaction_id);

        $this->assertDatabaseHas('platform_billing_activation_outbox', [
            'clinic_id' => $this->clinic->id,
            'clinic_billing_id' => $firstBillingId,
        ]);
    }

    public function test_immediate_package_switch_requires_refund_acknowledgement(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->post('/mobile/doctor-admin/subscription/plans/checkout', [
                'checkout_type' => 'package',
                'package_id' => $this->proPackage->id,
                'months_count' => 1,
                'activation_mode' => 'immediate',
                'payment_method' => 'card',
            ]);

        $response->assertSessionHasErrors('acknowledge_no_refund');
    }

    public function test_full_platform_refund_revokes_activated_subscription_period(): void
    {
        Mail::fake();

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'paymob_auth_tok'], 200),
            'https://accept.paymob.com/api/ecommerce/orders' => Http::response(['id' => 987654], 200),
            'https://accept.paymob.com/api/acceptance/payment_keys' => Http::response(['token' => 'paymob_pay_key'], 200),
        ]);

        $endsAtBefore = $this->clinic->ends_at->toDateString();

        // Renew for 2 months and settle the invoice via a signed webhook.
        $this->actingAs($this->doctor, 'staff')
            ->post('/mobile/doctor-admin/subscription/renew/pay', [
                'months_count' => 2,
                'starts_at' => now()->addDays(15)->toDateString(),
                'payment_method' => 'card',
            ])
            ->assertRedirect('https://accept.paymob.com/api/acceptance/iframes/555666?payment_token=paymob_pay_key');

        $billing = ClinicBilling::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic->id)
            ->where('payment_status', 'pending')
            ->latest('id')
            ->firstOrFail();

        $this->sendSignedPaymobPlatformWebhook(
            billingId: (int) $billing->id,
            transactionId: '777888999',
            orderId: '987654',
            amountCents: 100000,
            integrationId: '111222'
        )->assertOk();

        $this->clinic->refresh();
        $this->assertNotSame($endsAtBefore, $this->clinic->ends_at->toDateString(), 'Renewal must extend the period first.');

        // Full refund through the platform refund service.
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'paymob_auth_tok'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => Http::response(
                \Tests\Support\PaymobRefundFixture::succeeded([
                    'transaction_id' => '777888999',
                    'amount_cents' => 100000,
                ], 'REFUND-SUB-01'),
                200
            ),
        ]);

        $refund = app(\Modules\Payment\Services\PlatformBillingRefundService::class)->executeRefund(
            billingId: (int) $billing->id,
            clinicId: (int) $this->clinic->id,
            amount: 1000.00,
            reason: 'استرداد كامل لاختبار إلغاء المدة'
        );

        $this->assertTrue((bool) ($refund['success'] ?? false), json_encode($refund));

        $billing->refresh();
        $this->assertSame('refunded', $billing->payment_status);

        // A fully refunded renewal must not leave the clinic with free service time.
        $this->clinic->refresh();
        $this->assertSame($endsAtBefore, $this->clinic->ends_at->toDateString());
    }

    public function test_a_clinic_the_admin_stopped_cannot_start_a_renewal_and_is_told_to_contact_the_admin(): void
    {
        Http::fake();
        // Stopped by hand: suspended without the "subscription ended" mark.
        $this->clinic->update(['status' => 'suspended', 'subscription_suspended_at' => null]);

        $this->actingAs($this->doctor, 'staff')
            ->from('/mobile/doctor-admin/subscription/renew')
            ->post('/mobile/doctor-admin/subscription/renew/pay', ['months_count' => 1, 'payment_method' => 'card'])
            ->assertRedirect('/mobile/doctor-admin/subscription/renew')
            ->assertSessionHasErrors(['clinic' => 'العيادة موقوفة من إدارة المنصة، برجاء التواصل مع الإدارة.']);

        $this->assertFalse(ClinicBilling::withoutGlobalScopes()->where('clinic_id', $this->clinic->id)->where('payment_status', 'pending')->exists());
        Http::assertNothingSent();
    }

    public function test_a_renewal_paid_before_the_admin_stopped_the_clinic_extends_it_but_keeps_it_stopped(): void
    {
        Mail::fake();
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'paymob_auth_tok'], 200),
            'https://accept.paymob.com/api/ecommerce/orders' => Http::response(['id' => 987655], 200),
            'https://accept.paymob.com/api/acceptance/payment_keys' => Http::response(['token' => 'paymob_pay_key'], 200),
        ]);

        $this->actingAs($this->doctor, 'staff')
            ->post('/mobile/doctor-admin/subscription/renew/pay', ['months_count' => 1, 'payment_method' => 'card'])
            ->assertRedirect();
        $pending = ClinicBilling::withoutGlobalScopes()->where('clinic_id', $this->clinic->id)
            ->where('payment_status', 'pending')->latest('id')->firstOrFail();

        // The admin stops the clinic while the doctor is on the payment page.
        $this->clinic->update(['status' => 'suspended', 'subscription_suspended_at' => null]);

        $this->sendSignedPaymobPlatformWebhook(
            billingId: $pending->id, transactionId: '777888990', orderId: '987655',
            amountCents: (int) round((float) $pending->net_amount * 100), integrationId: '111222'
        )->assertOk();

        $this->clinic->refresh();
        $this->assertSame('paid', $pending->fresh()->payment_status);
        $this->assertSame($pending->fresh()->ends_at->toDateString(), $this->clinic->ends_at->toDateString());
        $this->assertSame('suspended', $this->clinic->status);
        $this->assertNull($this->clinic->subscription_suspended_at);
    }

    public function test_renewal_paymob_checkout_and_webhook_settles_extends_clinic_and_dispatches_notifications(): void
    {
        Mail::fake();

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'paymob_auth_tok'], 200),
            'https://accept.paymob.com/api/ecommerce/orders' => Http::response(['id' => 987654], 200),
            'https://accept.paymob.com/api/acceptance/payment_keys' => Http::response(['token' => 'paymob_pay_key'], 200),
        ]);

        $expectedStart = now()->addDays(15)->toDateString();
        $expectedEnd = now()->addDays(15)->addMonths(2)->toDateString();

        $response = $this->actingAs($this->doctor, 'staff')
            ->post('/mobile/doctor-admin/subscription/renew/pay', [
                'months_count' => 2,
                'starts_at' => $expectedStart,
                'payment_method' => 'card',
            ]);

        $response->assertRedirect('https://accept.paymob.com/api/acceptance/iframes/555666?payment_token=paymob_pay_key');

        $pendingBilling = ClinicBilling::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic->id)
            ->where('payment_status', 'pending')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('1000.00', number_format((float) $pendingBilling->net_amount, 2, '.', ''));
        $this->assertSame($expectedEnd, $pendingBilling->ends_at->toDateString());

        // Simulate Paymob Webhook
        $this->sendSignedPaymobPlatformWebhook(
            billingId: $pendingBilling->id,
            transactionId: '777888999',
            orderId: '987654',
            amountCents: 100000,
            integrationId: '111222'
        )->assertOk();

        $pendingBilling->refresh();
        $this->clinic->refresh();

        $this->assertSame('paid', $pendingBilling->payment_status);
        $this->assertSame('777888999', $pendingBilling->paymob_transaction_id);
        $this->assertSame($expectedEnd, $this->clinic->ends_at->toDateString());
        $this->assertSame('active', $this->clinic->status);

        // Staff in-app notification + Email confirmation sent
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->doctor->id,
        ]);

        Mail::assertSent(SubscriptionPaymentConfirmationMail::class, function (SubscriptionPaymentConfirmationMail $mail) {
            return $mail->hasTo('doctor@alnoor.test');
        });
    }

    public function test_immediate_package_switch_and_one_time_feature_addon_activate_on_webhook(): void
    {
        Mail::fake();

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'paymob_auth_tok'], 200),
            'https://accept.paymob.com/api/ecommerce/orders' => Http::response(['id' => 654321], 200),
            'https://accept.paymob.com/api/acceptance/payment_keys' => Http::response(['token' => 'paymob_pay_key'], 200),
        ]);

        // 1. Immediate switch to Pro Package
        $switchResponse = $this->actingAs($this->doctor, 'staff')
            ->post('/mobile/doctor-admin/subscription/plans/checkout', [
                'checkout_type' => 'package',
                'package_id' => $this->proPackage->id,
                'months_count' => 1,
                'activation_mode' => 'immediate',
                'acknowledge_no_refund' => '1',
                'payment_method' => 'wallet',
            ]);

        $switchResponse->assertRedirect('https://accept.paymob.com/api/acceptance/iframes/555666?payment_token=paymob_pay_key');

        $switchBilling = ClinicBilling::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic->id)
            ->where('package_id', $this->proPackage->id)
            ->where('payment_status', 'pending')
            ->firstOrFail();

        // Pro feature is NOT enabled before payment succeeds
        $this->assertFalse(
            ClinicFeature::where('clinic_id', $this->clinic->id)
                ->where('feature_id', $this->proFeature->id)
                ->where('is_enabled', true)
                ->exists()
        );

        $this->sendSignedPaymobPlatformWebhook(
            billingId: $switchBilling->id,
            transactionId: '555444333',
            orderId: '654321',
            amountCents: 120000,
            integrationId: '333444'
        )->assertOk();

        $this->assertTrue(
            ClinicFeature::where('clinic_id', $this->clinic->id)
                ->where('feature_id', $this->proFeature->id)
                ->where('is_enabled', true)
                ->exists()
        );

        // 2. Purchase one-time individual feature add-on
        $addonResponse = $this->actingAs($this->doctor, 'staff')
            ->post('/mobile/doctor-admin/subscription/plans/checkout', [
                'checkout_type' => 'feature',
                'feature_id' => $this->oneTimeFeature->id,
                'payment_method' => 'card',
            ]);

        $addonResponse->assertRedirect('https://accept.paymob.com/api/acceptance/iframes/555666?payment_token=paymob_pay_key');

        $addonBilling = ClinicBilling::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic->id)
            ->where('feature_id', $this->oneTimeFeature->id)
            ->where('payment_status', 'pending')
            ->firstOrFail();

        $this->sendSignedPaymobPlatformWebhook(
            billingId: $addonBilling->id,
            transactionId: '111999888',
            orderId: '654321',
            amountCents: 150000,
            integrationId: '111222'
        )->assertOk();

        $this->assertTrue(
            ClinicFeature::where('clinic_id', $this->clinic->id)
                ->where('feature_id', $this->oneTimeFeature->id)
                ->where('is_enabled', true)
                ->exists()
        );
    }

    private function sendSignedPaymobPlatformWebhook(
        int $billingId,
        string $transactionId,
        string $orderId,
        int $amountCents,
        string $integrationId
    ) {
        $obj = [
            'amount_cents' => $amountCents,
            'created_at' => '2026-12-03T01:00:00.000000',
            'currency' => 'EGP',
            'error_occured' => false,
            'has_parent_transaction' => false,
            'id' => (int) $transactionId,
            'integration_id' => (int) $integrationId,
            'is_3d_secure' => true,
            'is_auth' => false,
            'is_capture' => true,
            'is_refunded' => false,
            'is_standalone_payment' => true,
            'is_voided' => false,
            'order' => [
                'id' => (int) $orderId,
                'merchant_order_id' => "billing:{$this->clinic->id}:{$billingId}",
            ],
            'owner' => 101,
            'pending' => false,
            'source_data' => [
                'pan' => '2346',
                'sub_type' => 'MasterCard',
                'type' => 'card',
            ],
            'success' => true,
        ];

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'paymob_auth_tok'], 200),
            "https://accept.paymob.com/api/acceptance/transactions/{$transactionId}*" => Http::response(['obj' => $obj], 200),
        ]);

        $values = [
            $obj['amount_cents'],
            $obj['created_at'],
            $obj['currency'],
            'false',
            'false',
            $obj['id'],
            $obj['integration_id'],
            'true',
            'false',
            'true',
            'false',
            'true',
            'false',
            $obj['order']['id'],
            $obj['owner'],
            'false',
            $obj['source_data']['pan'],
            $obj['source_data']['sub_type'],
            $obj['source_data']['type'],
            'true',
        ];
        $hmac = hash_hmac('sha512', implode('', array_map('strval', $values)), 'super_secret_hmac_key_12345');

        return $this->postJson('/api/v1/billing/paymob/webhook?hmac='.$hmac, [
            'type' => 'TRANSACTION',
            'obj' => $obj,
            'hmac' => $hmac,
        ]);
    }
}
