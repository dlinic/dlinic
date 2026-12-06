<?php

declare(strict_types=1);

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\AssertsRtlAndEmptyStates;
use Tests\Browser\Concerns\SeedsDemoClinics;
use Tests\Browser\Concerns\SimulatesPaymobWebhook;
use Tests\DuskTestCase;

class PaymentLifecycleTest extends DuskTestCase
{
    use AssertsRtlAndEmptyStates;
    use SeedsDemoClinics;
    use SimulatesPaymobWebhook;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureDuskFixtures();
    }

    public function test_pending_invoice_renders_the_payment_screen_and_rejects_unsigned_webhooks(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->loginAsPatient($browser, 1, '01555667788');

            $browser->visit('/mobile/booking/payment?appointment_id=10')
                ->waitFor('#payment-methods-group', 20)
                ->assertPresent('#submit-payment-btn')
                ->assertPathBeginsWith('/mobile/booking/payment');

            $this->assertArabicRtl($browser);

            $unsigned = $this->postClinicWebhook($browser, 1, ['obj' => ['id' => 1]]);
            $this->assertContains(
                (int) $unsigned['status'],
                [403, 404, 422],
                'An unsigned Paymob webhook must be rejected by the running endpoint.'
            );
        });
    }
}
