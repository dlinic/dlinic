<?php

declare(strict_types=1);

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsDemoClinics;
use Tests\DuskTestCase;

class BookingJourneyTest extends DuskTestCase
{
    use SeedsDemoClinics;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureDuskFixtures();
    }

    public function test_booking_wizard_selects_a_slot_and_reaches_review(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->loginAsPatient($browser, 1);

            $browser->visit('/mobile/booking?clinic_id=1')
                ->waitFor('#booking-wizard-wrapper', 20)
                ->assertPresent('#confirm-booking-btn');
            $this->dismissAppUpdateModal($browser);

            $hasStep1 = $browser->script(
                "return document.getElementById('booking-wizard-wrapper')?.dataset.hasStep1 === 'true';"
            )[0] ?? false;

            if ($hasStep1) {
                $browser->script("document.querySelector('.booking-branch-card')?.click();");
                $browser->script("document.querySelector('.booking-service-card')?.click();");
                $browser->script("document.getElementById('confirm-booking-btn')?.click();");
                $browser->pause(500);
            }

            $browser->assertVisible('#step-view-2');

            $browser->script("const chips = [...document.querySelectorAll('.booking-date-chip:not([disabled])')]; (chips[1] || chips[0])?.click();");
            $browser->pause(1500);
            $browser->waitFor('.booking-slot-btn:not([disabled])', 20);
            $browser->script("document.querySelector('.booking-slot-btn:not([disabled])')?.click();");
            $browser->pause(300);

            $browser->type('#booking-patient-name', 'مريض اختبار القبول')
                ->type('#booking-patient-phone', '01011223344');
            $this->dismissAppUpdateModal($browser);
            $browser->script("document.getElementById('confirm-booking-btn')?.click();");
            $browser->waitFor('#step-view-3', 15)
                ->assertVisible('#step-view-3');

            $this->assertNotEmpty(
                $browser->text('#review-service-title'),
                'The review step must show the selected service.'
            );
        });
    }
}
