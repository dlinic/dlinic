<?php

namespace Tests\Unit\Mobile;

use Tests\TestCase;

/**
 * Booking step 1: the "in clinic" card shows the chosen service's price, and an
 * online consultation keeps the online fee whatever service is tapped.
 */
class BookingTypeCardPriceTest extends TestCase
{
    private function serviceSelectBody(): string
    {
        $js = file_get_contents(base_path('resources/js/mobile/services/bookingManager.js'));
        $start = strpos($js, 'function handleServiceSelect(card)');
        $end = strpos($js, 'function handleConsultationTypeSelect(card)');
        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        return substr($js, $start, $end - $start);
    }

    public function test_in_clinic_card_price_follows_the_chosen_service(): void
    {
        $body = $this->serviceSelectBody();

        $this->assertStringContainsString('.booking-type-card[data-type-id="in_clinic"]', $body);
        $this->assertMatchesRegularExpression('/inClinicPrice\) inClinicPrice\.textContent = .*state\.servicePrice/', $body);
    }

    public function test_online_keeps_the_online_fee_when_a_service_is_tapped(): void
    {
        $body = $this->serviceSelectBody();

        $this->assertMatchesRegularExpression(
            '/if \(state\.consultationType === \'video_call\'\) \{.*?data-type-id="video_call".*?state\.servicePrice = onlinePrice;/s',
            $body
        );
        // The total is written only after the online fee is applied.
        $this->assertGreaterThan(
            strpos($body, 'state.servicePrice = onlinePrice;'),
            strpos($body, 'summaryPriceEl.textContent')
        );
    }
}
