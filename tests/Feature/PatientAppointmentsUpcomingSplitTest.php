<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Appointment\Services\AppointmentService;
use Tests\TestCase;

/**
 * A booking earlier today whose time is over must not stay under "upcoming".
 */
class PatientAppointmentsUpcomingSplitTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_today_booking_moves_to_past_after_its_end_time(): void
    {
        $this->artisan('migrate', ['--path' => 'database/migrations/tenant', '--force' => true]);
        Carbon::setTestNow(Carbon::parse('2026-12-07 21:30:00'));
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(false);

        $clinic = Clinic::create([
            'name' => 'عيادة الاختبار',
            'doctor_name' => 'د. اختبار',
            'doctor_phone' => '01019990011',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);
        $patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'مريض الاختبار',
            'phone' => '01019990012',
        ]);

        $earlierToday = Appointment::factory()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'appointment_date' => '2026-12-07',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
        ]);
        $laterToday = Appointment::factory()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'appointment_date' => '2026-12-07',
            'start_time' => '22:00:00',
            'end_time' => '22:30:00',
            'status' => 'confirmed',
        ]);

        $data = app(AppointmentService::class)->getPatientAppointments($patient, $clinic->id);

        $upcomingIds = collect($data['upcoming'])->pluck('id')->all();
        $pastIds = collect($data['past'])->pluck('id')->all();

        $this->assertContains($laterToday->id, $upcomingIds);
        $this->assertNotContains($earlierToday->id, $upcomingIds);
        $this->assertContains($earlierToday->id, $pastIds);
    }

    public function test_history_groups_and_pages_match_the_screen_rules(): void
    {
        $this->artisan('migrate', ['--path' => 'database/migrations/tenant', '--force' => true]);
        Carbon::setTestNow(Carbon::parse('2026-12-07 21:30:00'));
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(false);

        $clinic = Clinic::create(['name' => 'عيادة الصفحات', 'doctor_name' => 'د. صفحات', 'doctor_phone' => '01019990021', 'primary_color' => '#0284c7', 'status' => 'active']);
        $patient = Patient::create(['clinic_id' => $clinic->id, 'name' => 'مريض الصفحات', 'phone' => '01019990022']);
        $make = fn (string $date, string $status, string $start = '10:00:00', ?string $end = '10:30:00') => Appointment::factory()->create([
            'clinic_id' => $clinic->id, 'patient_id' => $patient->id, 'appointment_date' => $date,
            'start_time' => $start, 'end_time' => $end, 'status' => $status,
        ]);

        // 20 past visits, one per day back from yesterday.
        $pastIds = [];
        for ($i = 1; $i <= 20; $i++) {
            $pastIds[] = $make(Carbon::parse('2026-12-07')->subDays($i)->format('Y-m-d'), 'completed')->id;
        }
        $upcoming = $make('2026-12-09', 'pending');
        $todayEarly = $make('2026-12-07', 'confirmed', '00:00:00', '00:30:00');
        $completedAhead = $make('2026-12-10', 'completed');
        $cancelled = $make('2026-12-12', 'cancelled');
        $rejectedPast = $make('2026-11-01', 'rejected');

        $service = app(AppointmentService::class);
        $data = $service->getPatientAppointments($patient, $clinic->id, 15);

        $this->assertSame([$upcoming->id], collect($data['upcoming'])->pluck('id')->all());
        $this->assertSame(22, $data['counts']['past']); // 20 visits, completed-ahead, and today's 00:00 booking that ended long ago
        $this->assertCount(15, $data['past']);
        $this->assertTrue($data['has_more']['past']);
        $this->assertSame(2, $data['counts']['cancelled']);
        $this->assertFalse($data['has_more']['cancelled']);

        // Past runs newest day first; the second page continues without repeats.
        $page2 = $service->getPatientAppointmentHistoryPage($patient, $clinic->id, 'past', 2);
        $this->assertCount(7, $page2['items']);
        $this->assertFalse($page2['has_more']);
        $all = array_merge(collect($data['past'])->pluck('id')->all(), collect($page2['items'])->pluck('id')->all());
        $this->assertSame(22, count(array_unique($all)));
        $this->assertSame($completedAhead->id, $all[0]);
        $this->assertSame(end($pastIds), end($all));

        // Without a limit (the API), everything comes as before.
        $full = $service->getPatientAppointments($patient, $clinic->id);
        $this->assertCount(22, $full['past']);
        $this->assertFalse($full['has_more']['past']);
    }

    public function test_appointments_screen_shows_more_button_and_more_brings_the_next_cards(): void
    {
        $this->artisan('migrate', ['--path' => 'database/migrations/tenant', '--force' => true]);
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(false);

        $clinic = Clinic::create(['name' => 'عيادة المزيد', 'doctor_name' => 'د. المزيد', 'doctor_phone' => '01019990031', 'primary_color' => '#0284c7', 'status' => 'active']);
        $patient = \Modules\Patient\Models\Patient::create(['clinic_id' => $clinic->id, 'name' => 'مريض المزيد', 'phone' => '01019990032']);
        for ($i = 1; $i <= 17; $i++) {
            Appointment::factory()->create([
                'clinic_id' => $clinic->id, 'patient_id' => $patient->id,
                'appointment_date' => Carbon::today()->subDays($i)->format('Y-m-d'),
                'start_time' => '10:00:00', 'end_time' => '10:30:00', 'status' => 'completed',
            ]);
        }

        $html = $this->actingAs($patient, 'patient')
            ->get(route('mobile.appointments', ['clinic_id' => $clinic->id]))
            ->assertOk()->getContent();
        $this->assertStringContainsString('data-history-more="past"', $html);
        $this->assertStringNotContainsString('data-history-more="cancelled"', $html);

        $more = $this->actingAs($patient, 'patient')
            ->getJson(route('mobile.appointments.more', ['clinic_id' => $clinic->id, 'group' => 'past', 'page' => 2]))
            ->assertOk();
        $this->assertFalse($more->json('has_more'));
        $this->assertNotSame('', trim((string) $more->json('html')));
    }
}
