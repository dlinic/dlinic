<?php

namespace Tests\Unit\Mobile;

use Tests\TestCase;

/**
 * Booking step 1: the "in clinic" card shows the chosen service's price, and an
 * online consultation has no services list (it is one consultation at the online fee).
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

    public function test_online_hides_the_services_and_sends_no_service(): void
    {
        $js = file_get_contents(base_path('resources/js/mobile/services/bookingManager.js'));

        $this->assertMatchesRegularExpression("/function toggleServicesForType\(typeId\) \{.*?isOnline = typeId === 'video_call'.*?'step-service-container', 'step-branch-container', 'review-branch-row'.*?toggle\('hidden', isOnline\)/s", $js);
        $this->assertStringContainsString('id="review-branch-row"', file_get_contents(base_path('resources/views/components/mobile/booking/review-card.blade.php')));
        $this->assertStringContainsString('toggleServicesForType(typeId);', $js);
        $this->assertStringContainsString("if (!state.serviceId && state.consultationType !== 'video_call') {", $js);
        $this->assertStringContainsString("serviceIdToSend <= 0 || state.consultationType === 'video_call'", $js);
    }
}
