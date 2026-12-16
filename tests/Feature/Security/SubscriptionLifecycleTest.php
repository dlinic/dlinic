<?php

namespace Tests\Feature\Security;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;
use Modules\Clinic\Models\Package;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Services\PlatformBillingActivationService;
use Modules\Payment\Services\SubscriptionLifecycleService;
use Tests\TestCase;

/**
 * A clinic stops on the day its paid subscription ends and comes back when it pays again;
 * a clinic stopped by hand, or with no subscription at all, is left alone; a package
 * switch paid to start later takes effect on its start date and stops features the new
 * package does not include.
 */
class SubscriptionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private Package $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->package = Package::create([
            'name' => 'باقة أساسية', 'slug' => 'basic-test', 'price' => 500, 'billing_cycle' => 'monthly', 'is_active' => true,
        ]);
    }

    private function clinic(): Clinic
    {
        return Clinic::factory()->create(['status' => 'active']);
    }

    private function bill(Clinic $clinic, string $startsAt, string $endsAt, string $status = 'paid', array $extra = []): ClinicBilling
    {
        return app(TenantManager::class)->runForRequiredClinic((int) $clinic->id, fn () => ClinicBilling::create(array_merge([
            'clinic_id' => $clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500,
            'net_amount' => 500,
            'billing_cycle' => 'monthly',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'payment_status' => $status,
        ], $extra)));
    }

    public function test_a_clinic_stops_on_its_end_date_and_comes_back_when_it_pays(): void
    {
        $clinic = $this->clinic();
        $this->bill($clinic, now()->subMonth()->toDateString(), now()->toDateString());

        $this->assertSame(1, app(SubscriptionLifecycleService::class)->suspendExpired());
        $clinic->refresh();
        $this->assertSame('suspended', $clinic->status);
        $this->assertNotNull($clinic->subscription_suspended_at);

        // A pending renewal invoice does not bring it back; once paid, it does.
        $renewal = $this->bill($clinic, now()->toDateString(), now()->addMonth()->toDateString(), 'pending');
        $this->assertSame('suspended', $clinic->fresh()->status);

        app(TenantManager::class)->runForRequiredClinic((int) $clinic->id, fn () => $renewal->update(['payment_status' => 'paid']));
        $clinic->refresh();
        $this->assertSame('active', $clinic->status);
        $this->assertNull($clinic->subscription_suspended_at);
    }

    public function test_a_full_refund_stops_the_clinic_and_paying_again_brings_it_back(): void
    {
        $clinic = $this->clinic();
        $bill = $this->bill($clinic, now()->toDateString(), now()->addMonth()->toDateString());

        // A partial refund leaves it running.
        app(TenantManager::class)->runForRequiredClinic((int) $clinic->id, fn () => $bill->update(['payment_status' => 'partially_refunded', 'refunded_amount' => 100]));
        $this->assertSame('active', $clinic->fresh()->status);

        // The whole amount back: it stops, as "subscription ended", so a new payment restarts it.
        app(TenantManager::class)->runForRequiredClinic((int) $clinic->id, fn () => $bill->update(['payment_status' => 'refunded', 'refunded_amount' => 500]));
        $clinic->refresh();
        $this->assertSame('suspended', $clinic->status);
        $this->assertNotNull($clinic->subscription_suspended_at);

        $this->bill($clinic, now()->toDateString(), now()->addMonth()->toDateString());
        $this->assertSame('active', $clinic->fresh()->status);
    }

    public function test_a_full_refund_leaves_a_clinic_running_when_another_paid_subscription_covers_it(): void
    {
        $clinic = $this->clinic();
        $this->bill($clinic, now()->subMonth()->toDateString(), now()->addMonths(2)->toDateString());
        $extra = $this->bill($clinic, now()->toDateString(), now()->addMonth()->toDateString());

        app(TenantManager::class)->runForRequiredClinic((int) $clinic->id, fn () => $extra->update(['payment_status' => 'refunded']));
        $this->assertSame('active', $clinic->fresh()->status);
    }

    public function test_a_full_refund_does_not_touch_a_clinic_the_admin_stopped(): void
    {
        $clinic = $this->clinic();
        $bill = $this->bill($clinic, now()->toDateString(), now()->addMonth()->toDateString());
        $clinic->update(['status' => 'suspended', 'subscription_suspended_at' => null]);

        app(TenantManager::class)->runForRequiredClinic((int) $clinic->id, fn () => $bill->update(['payment_status' => 'refunded']));
        $clinic->refresh();
        $this->assertSame('suspended', $clinic->status);
        $this->assertNull($clinic->subscription_suspended_at, 'stays stopped by the admin, so paying does not restart it');
    }

    public function test_a_clinic_with_time_left_or_no_subscription_is_left_running(): void
    {
        $running = $this->clinic();
        $this->bill($running, now()->subMonth()->toDateString(), now()->addDay()->toDateString());
        $unpaidOnly = $this->clinic();
        $this->bill($unpaidOnly, now()->subMonths(2)->toDateString(), now()->subMonth()->toDateString(), 'pending');
        $noBilling = $this->clinic();

        app(SubscriptionLifecycleService::class)->suspendExpired();

        $this->assertSame('active', $running->fresh()->status);
        $this->assertSame('active', $unpaidOnly->fresh()->status);
        $this->assertSame('active', $noBilling->fresh()->status);
    }

    public function test_a_clinic_stopped_by_hand_is_not_brought_back_by_a_payment(): void
    {
        $clinic = $this->clinic();
        $clinic->update(['status' => 'suspended']);

        $this->bill($clinic, now()->toDateString(), now()->addMonth()->toDateString());

        $this->assertSame('suspended', $clinic->fresh()->status);
    }

    public function test_a_downgrade_paid_to_start_later_switches_features_on_its_start_date(): void
    {
        $clinic = $this->clinic();
        $kept = Feature::create(['name' => 'Kept', 'key' => 'kept-test', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]);
        $dropped = Feature::create(['name' => 'Dropped', 'key' => 'dropped-test', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]);
        $addon = Feature::create(['name' => 'Addon', 'key' => 'addon-test', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]);
        $this->package->features()->attach([$kept->id]);

        app(TenantManager::class)->runForRequiredClinic((int) $clinic->id, function () use ($clinic, $kept, $dropped, $addon): void {
            foreach ([$kept, $dropped, $addon] as $feature) {
                ClinicFeature::create(['clinic_id' => $clinic->id, 'feature_id' => $feature->id, 'price' => 0, 'is_enabled' => true]);
            }
            // The add-on is still paid for separately: it stays on.
            ClinicBilling::create([
                'clinic_id' => $clinic->id, 'feature_id' => $addon->id, 'invoice_type' => ClinicBilling::TYPE_ADDON,
                'amount' => 100, 'net_amount' => 100, 'billing_cycle' => 'monthly',
                'starts_at' => now()->subDay()->toDateString(), 'ends_at' => now()->addMonth()->toDateString(), 'payment_status' => 'paid',
            ]);
        });

        // Paid now, starting next week: nothing changes yet.
        $switch = $this->bill($clinic, now()->addWeek()->toDateString(), now()->addWeek()->addMonth()->toDateString(), 'paid', [
            'activation_mode' => 'after_current',
            'activation_metadata' => ['package_switch_pending' => true],
        ]);
        $this->assertSame(0, app(PlatformBillingActivationService::class)->applyDueScheduledSwitches());

        $enabled = fn () => app(TenantManager::class)->runForRequiredClinic((int) $clinic->id, fn () => ClinicFeature::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)->where('is_enabled', true)->pluck('feature_id')->map(fn ($id) => (int) $id)->sort()->values()->all());
        $this->assertSame([$kept->id, $dropped->id, $addon->id], $enabled());

        // The start date comes.
        $this->travel(8)->days();
        $this->assertSame(1, app(PlatformBillingActivationService::class)->applyDueScheduledSwitches());
        $this->assertSame([$kept->id, $addon->id], $enabled());
        $this->assertArrayNotHasKey('package_switch_pending',
            app(TenantManager::class)->runForRequiredClinic((int) $clinic->id, fn () => $switch->fresh()->activation_metadata));
    }
}
