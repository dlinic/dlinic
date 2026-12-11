<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppointmentWaitlist;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaitlistScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_waitlist_screen_shows_real_patient_state_and_no_sample_position(): void
    {
        [$clinic, $patient, $doctor, $service] = $this->patientAndBookingOptions();

        $empty = $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $clinic->id])
            ->get('/mobile/booking/waitlist');

        $empty->assertOk()
            ->assertSee('قائمة الانتظار الذكية')
            ->assertSee('احجز دورك في حال إلغاء أي موعد شاغر')
            ->assertSee('انضم لقائمة الانتظار الآن')
            ->assertSee($doctor->name)
            ->assertDontSee('أنت مسجل في قائمة الانتظار الذكية')
            // The old fake position (#2) must not be shown; look at the badge and the cancel text only,
            // since random test data (colour codes, ids) can contain "#2" elsewhere on the page.
            ->assertDontSee('waitlist-position-badge">#2<', false)
            ->assertDontSee('(#2)', false);

        $this->actingAs($patient, 'patient')
            ->post('/mobile/booking/waitlist', [
                'preferred_date' => now()->addDay()->toDateString(),
                'doctor_id' => $doctor->id,
                'service_id' => $service->id,
                'clinic_id' => $clinic->id,
                'notes' => 'الفترة الصباحية إذا أمكن',
            ])
            ->assertRedirect(route('mobile.booking.waitlist'));

        $entry = AppointmentWaitlist::query()->sole();
        $this->assertSame($clinic->id, (int) $entry->clinic_id);
        $this->assertSame($patient->id, (int) $entry->patient_id);
        $this->assertSame('الفترة الصباحية إذا أمكن', $entry->notes);

        $this->actingAs($patient, 'patient')
            ->post('/mobile/booking/waitlist', [
                'preferred_date' => now()->addDay()->toDateString(),
                'clinic_id' => $clinic->id + 100,
                'doctor_id' => $doctor->id,
                'service_id' => $service->id,
            ])
            ->assertForbidden();

        $this->assertSame(1, AppointmentWaitlist::query()->count());

        $registered = $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $clinic->id])
            ->get('/mobile/booking/waitlist');

        $registered->assertOk()
            ->assertSee('أنت مسجل في قائمة الانتظار الذكية')
            ->assertSee('ترتيبك في قائمة الانتظار')
            ->assertSee('waitlist-position-badge">#1<', false)
            // The old fake position (#2) must not be shown; look at the badge and the cancel text only,
            // since random test data (colour codes, ids) can contain "#2" elsewhere on the page.
            ->assertDontSee('waitlist-position-badge">#2<', false)
            ->assertDontSee('(#2)', false);

        $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $clinic->id + 100])
            ->get('/mobile/booking/waitlist')
            ->assertForbidden();
    }

    public function test_patient_cannot_join_another_clinics_waitlist_with_foreign_doctor_or_service_ids(): void
    {
        [, $patient] = $this->patientAndBookingOptions();
        [$otherClinic, , $otherDoctor, $otherService] = $this->patientAndBookingOptions();

        $response = $this->actingAs($patient, 'patient')
            ->from('/mobile/booking/waitlist')
            ->post('/mobile/booking/waitlist', [
                'preferred_date' => now()->addDay()->toDateString(),
                'doctor_id' => $otherDoctor->id,
                'service_id' => $otherService->id,
            ]);

        $response->assertSessionHasErrors(['doctor_id', 'service_id']);
        $this->assertDatabaseMissing('appointment_waitlists', [
            'clinic_id' => $otherClinic->id,
            'patient_id' => $patient->id,
        ]);
    }

    /** @return array{0: Clinic, 1: Patient, 2: ClinicStaff, 3: Service} */
    private function patientAndBookingOptions(): array
    {
        $clinic = Clinic::factory()->create(['status' => 'active']);
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $role = Role::create(['clinic_id' => $clinic->id, 'name' => 'Waitlist Doctor']);
        $doctor = ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'doctor',
            'name' => 'د. طبيب الانتظار '.$clinic->id,
            'phone' => '010'.str_pad((string) $clinic->id, 8, '0', STR_PAD_LEFT),
            'password' => bcrypt('Password123'),
            'is_active' => true,
        ]);
        $service = Service::create([
            'clinic_id' => $clinic->id,
            'title' => 'كشف الانتظار '.$clinic->id,
            'price' => 100,
            'is_active' => true,
        ]);

        return [$clinic, $patient, $doctor, $service];
    }
}
