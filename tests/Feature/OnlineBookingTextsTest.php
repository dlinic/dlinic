<?php

namespace Tests\Feature;

use App\Http\Controllers\Mobile\BookingController;
use Illuminate\Support\Facades\Blade;
use Modules\Appointment\Services\AppointmentService;
use Tests\TestCase;

/**
 * An online consultation has no clinic visit: the booking and payment pages must not
 * speak of paying or arriving at the clinic, and must state the online change window.
 */
class OnlineBookingTextsTest extends TestCase
{
    public function test_guidelines_card_holds_a_separate_online_block_shown_only_for_online(): void
    {
        $html = Blade::render('<x-mobile.booking.guidelines-card :guidelines="$g" />', ['g' => [
            'instructions' => ['CLINIC-ARRIVE-EARLY'],
            'refund_policy' => 'CLINIC-REFUND',
            'online' => ['instructions' => ['ONLINE-ROOM'], 'refund_policy' => 'ONLINE-WINDOW'],
        ]]);

        $this->assertMatchesRegularExpression('/data-guidelines-for="in_clinic" class="bg-/', $html);
        $this->assertMatchesRegularExpression('/data-guidelines-for="video_call" class="hidden /', $html);
        $online = substr($html, strpos($html, 'data-guidelines-for="video_call"'));
        $this->assertStringContainsString('ONLINE-ROOM', $online);
        $this->assertStringContainsString('ONLINE-WINDOW', $online);
        $this->assertStringNotContainsString('CLINIC-ARRIVE-EARLY', $online);
        $this->assertStringNotContainsString('CLINIC-REFUND', $online);
    }

    public function test_online_change_window_follows_the_online_settings(): void
    {
        $this->app->setLocale('ar');
        $controller = $this->app->make(BookingController::class);
        $text = new \ReflectionMethod($controller, 'onlineChangePolicyText');

        $this->mock(AppointmentService::class)->shouldReceive('onlineChangeWindowDays')->andReturn(2);
        $this->assertStringContainsString('يومين', $text->invoke($controller, 4));

        $this->mock(AppointmentService::class)->shouldReceive('onlineChangeWindowDays')->andReturn(0);
        $this->assertSame(__('mobile.booking.guidelines_card.online_change_any_time'), $text->invoke($controller, 4));
    }

    public function test_payment_button_says_transfer_not_pay_at_clinic_for_online(): void
    {
        $render = fn (bool $online) => Blade::render(
            '<x-mobile.booking.payment.action-button :total="300" selectedMethod="cash" :onlineConsultation="$online" />',
            ['online' => $online]
        );

        $this->assertStringContainsString('true ? paymentLabels.btn_confirm_transfer : paymentLabels.btn_confirm_cash', $render(true));
        $this->assertStringContainsString('false ? paymentLabels.btn_confirm_transfer : paymentLabels.btn_confirm_cash', $render(false));
        $this->assertNotSame('', __('mobile.booking.payment_components.btn_confirm_transfer'));
        $this->assertStringNotContainsString('العيادة (', __('mobile.booking.payment_components.btn_confirm_transfer', [], 'ar'));
    }
}
