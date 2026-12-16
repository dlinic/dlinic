<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\PlatformBillingActivationReceipt;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Modules\Payment\DTO\WebhookResult;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\PlatformBillingActivationOutbox;
use Modules\Payment\Services\PlatformBillingActivationService;
use Modules\Payment\Services\PlatformBillingSettlementService;
use Tests\TestCase;

class PlatformBillingActivationOutboxTest extends TestCase
{
    use RefreshDatabase;

    private string $tenantPath;

    private Clinic $clinic;

    private int $billingId;

    private string $mainConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mainConnection = (string) config('database.default');
        $this->clinic = Clinic::factory()->create(['database_name' => 'activation_test', 'status' => 'suspended', 'ends_at' => now()->subDay(),
            // Stopped because the subscription ended (not by the admin), so a paid renewal brings it back.
            'subscription_suspended_at' => now()->subDay()]);
        $this->tenantPath = tempnam(sys_get_temp_dir(), 'billing_activation_');
        config([
            'tenancy.central_connection' => $this->mainConnection, 'tenancy.tenant_connection' => 'tenant',
            'tenancy.multi_database' => true, 'tenancy.simulate_multi_database_in_tests' => true,
            'tenancy.test_database_paths.activation_test' => $this->tenantPath,
            'database.connections.tenant' => [
                'driver' => 'sqlite', 'database' => $this->tenantPath, 'prefix' => '', 'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('tenant');
        $manager = app(TenantManager::class);
        $manager->runForRequiredClinic($this->clinic->id, function () use ($manager): void {
            $this->assertSame(0, Artisan::call('migrate', ['--database' => 'tenant', '--path' => $manager->getTenantMigrationPaths(), '--force' => true]));
            $this->billingId = ClinicBilling::create([
                'clinic_id' => $this->clinic->id, 'amount' => 100, 'net_amount' => 100, 'gross_amount' => 100,
                'billing_cycle' => 'monthly', 'starts_at' => now()->toDateString(),
                'ends_at' => now()->addMonth()->toDateString(), 'payment_status' => 'pending',
            ])->id;
        });
    }

    protected function tearDown(): void
    {
        config(['tenancy.simulate_multi_database_in_tests' => false, 'tenancy.central_connection' => $this->mainConnection, 'tenancy.tenant_connection' => $this->mainConnection]);
        DB::setDefaultConnection($this->mainConnection);
        DB::purge('tenant');
        parent::tearDown();
        if (isset($this->tenantPath) && is_file($this->tenantPath)) {
            unlink($this->tenantPath);
        }
    }

    private function capture(): string
    {
        return app(PlatformBillingSettlementService::class)->settle($this->clinic->id, $this->billingId, new WebhookResult(
            isSuccess: true, transactionId: 'CAPTURE-TRANSACTION', gatewayOrderId: '900001', currency: 'EGP',
            integrationId: '731009', amountCents: 10000, hasExplicitSuccess: true, isPending: false,
            isAuth: false, isCapture: false, isStandalonePayment: true, isVoided: false, isRefunded: false, errorOccurred: false,
        ), 'EGP');
    }

    public function test_central_failure_rolls_back_activation_but_keeps_capture_and_durable_retry(): void
    {
        $fail = true;
        PlatformBillingActivationReceipt::creating(function () use (&$fail): void {
            if ($fail) {
                throw new \RuntimeException('Central receipt write failed');
            }
        });
        $this->assertSame('activation_pending', $this->capture());
        // The paid renewal itself brings back a clinic stopped for an ended subscription
        // (ClinicBilling's saved hook); only the central receipt waits for the retry.
        $this->assertSame('active', $this->clinic->fresh()->status);
        $this->assertSame(0, PlatformBillingActivationReceipt::count());
        app(TenantManager::class)->runForRequiredClinicReadOnly($this->clinic->id, function (): void {
            $this->assertSame('paid', ClinicBilling::findOrFail($this->billingId)->payment_status);
            $this->assertSame(1, PlatformBillingActivationOutbox::whereNull('completed_at')->count());
        });
        $fail = false;
        $this->assertSame(0, app(PlatformBillingActivationService::class)->reconcileClinic($this->clinic->id));
        $this->assertSame('active', $this->clinic->fresh()->status);
        $this->assertSame(1, PlatformBillingActivationReceipt::count());
    }

    public function test_acknowledgment_failure_never_reactivates_a_subsequently_paused_clinic(): void
    {
        $fail = true;
        PlatformBillingActivationOutbox::updating(function ($event) use (&$fail): void {
            if ($fail && $event->isDirty('completed_at')) {
                throw new \RuntimeException('Tenant acknowledgment failed');
            }
        });
        $this->assertSame('activation_pending', $this->capture());
        $this->assertSame('active', $this->clinic->fresh()->status);
        $this->assertSame(1, PlatformBillingActivationReceipt::count());
        $laterEnd = now()->addYear()->toDateString();
        $this->clinic->refresh()->update(['status' => 'suspended', 'ends_at' => $laterEnd]);
        $fail = false;
        $this->assertSame('processed', $this->capture());
        $this->assertSame('suspended', $this->clinic->fresh()->status);
        $this->assertSame($laterEnd, $this->clinic->fresh()->ends_at->toDateString());
        $this->assertSame(1, PlatformBillingActivationReceipt::count());
        app(TenantManager::class)->runForRequiredClinicReadOnly($this->clinic->id,
            fn () => $this->assertSame(0, PlatformBillingActivationOutbox::whereNull('completed_at')->count()));
    }

    public function test_a_failed_outbox_insert_cannot_leave_a_paid_invoice_without_a_retry_event(): void
    {
        PlatformBillingActivationOutbox::creating(fn () => throw new \RuntimeException('Outbox write failed'));
        try {
            $this->capture();
            $this->fail('Expected the tenant transaction to fail.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Outbox write failed', $exception->getMessage());
        }
        app(TenantManager::class)->runForRequiredClinicReadOnly($this->clinic->id, function (): void {
            $this->assertSame('pending', ClinicBilling::findOrFail($this->billingId)->payment_status);
            $this->assertSame(0, PlatformBillingActivationOutbox::count());
        });
        $this->assertSame('suspended', $this->clinic->fresh()->status);
    }

    public function test_a_full_refund_before_activation_is_recorded_without_reactivating_the_clinic(): void
    {
        $fail = true;
        PlatformBillingActivationReceipt::creating(function () use (&$fail): void {
            if ($fail) {
                throw new \RuntimeException('Central receipt write failed');
            }
        });
        $this->assertSame('activation_pending', $this->capture());
        app(TenantManager::class)->runForRequiredClinic($this->clinic->id, function (): void {
            ClinicBilling::findOrFail($this->billingId)->update(['payment_status' => 'refunded']);
        });
        $fail = false;
        // A refund never changes the clinic's status by itself (the admin decides); the
        // reconciliation records it as refunded and does not activate anything.
        $statusBefore = $this->clinic->fresh()->status;
        $endsBefore = (string) $this->clinic->fresh()->ends_at;
        $this->assertSame(0, app(PlatformBillingActivationService::class)->reconcileClinic($this->clinic->id));
        $this->assertSame($statusBefore, $this->clinic->fresh()->status);
        $this->assertSame($endsBefore, (string) $this->clinic->fresh()->ends_at);
        $this->assertSame('refunded', PlatformBillingActivationReceipt::sole()->outcome);
        app(TenantManager::class)->runForRequiredClinicReadOnly($this->clinic->id,
            fn () => $this->assertSame(0, PlatformBillingActivationOutbox::whereNull('completed_at')->count()));
    }
}
