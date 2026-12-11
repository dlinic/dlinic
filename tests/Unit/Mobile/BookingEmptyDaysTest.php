<?php

namespace Tests\Unit\Mobile;

use Tests\TestCase;

/**
 * Switching the booking to a type with no bookable days (e.g. online with no
 * online hours) must clear the previous type's days and times, or the patient
 * can pick a time that does not exist.
 */
class BookingEmptyDaysTest extends TestCase
{
    public function test_no_days_for_the_chosen_type_clears_old_days_and_times(): void
    {
        $js = file_get_contents(base_path('resources/js/mobile/services/bookingManager.js'));

        $start = strpos($js, 'function renderCalendarDays(days)');
        $this->assertNotFalse($start);
        $body = substr($js, $start, 1500);

        $this->assertStringNotContainsString('days.length === 0) return;', $body);
        $this->assertMatchesRegularExpression(
            '/if \(days\.length === 0\) \{.*?container\.innerHTML = .*?no_days_title.*?state\.date = \'\';.*?state\.time = \'\';.*?renderTimeSlots\(\{ morning: \[\], evening: \[\]/s',
            $body
        );
    }

    public function test_no_days_message_is_translated(): void
    {
        $this->assertSame('لا توجد مواعيد متاحة لهذا النوع من الكشف حالياً', trans('mobile.js.booking.no_days_title', [], 'ar'));
        $this->assertSame('No appointments are available for this consultation type right now', trans('mobile.js.booking.no_days_title', [], 'en'));
    }
}
