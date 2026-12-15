<?php

namespace Tests\Feature\Security;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\Appointment\Models\ClinicCoupon;
use Tests\TestCase;

/**
 * Audit report, booking and payment fixes: a closed booking cannot be paid, a one-use coupon
 * cannot sit on two open bookings, and a phone typed in Arabic digits is accepted.
 */
class BookingPaymentFixesTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private Branch $branch;

    private ClinicStaff $doctor;

    private Patient $patient;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::first() ?? Clinic::factory()->create();
        $bookingFeature = \App\Models\Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'Online booking', 'is_active' => true, 'price' => 0, 'price_type' => 'monthly']
        );
        \App\Models\ClinicFeature::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $bookingFeature->id],
            ['price' => 0, 'is_enabled' => true, 'is_active' => true]
        );
        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id, 'name' => 'Main', 'address' => 'Cairo', 'phone' => '0222748901', 'is_active' => true,
        ]);
        $role = Role::firstOrCreate(['clinic_id' => $this->clinic->id, 'name' => 'Doctor'], ['is_default' => true]);
        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id, 'role_id' => $role->id, 'name' => 'Dr', 'phone' => '01099887760',
            'password' => bcrypt('password123'), 'staff_type' => 'doctor', 'is_active' => true,
        ]);
        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id, 'name' => 'Patient One', 'phone' => '01122334400', 'is_active' => true,
        ]);
        $this->service = Service::create([
            'clinic_id' => $this->clinic->id, 'branch_id' => $this->branch->id, 'title' => 'Visit', 'price' => 300, 'is_active' => true,
        ]);
    }

    private function booking(array $overrides = []): Appointment
    {
        static $hour = 10;
        $hour++;

        return Appointment::create(array_merge([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => sprintf('%02d:00:00', $hour),
            'end_time' => sprintf('%02d:30:00', $hour),
            'status' => 'pending',
            'payment_method' => \Modules\Appointment\Services\AppointmentService::PAYMENT_METHOD_NOT_CHOSEN,
            'payment_status' => 'pending',
            'paid_amount' => 0,
            'payment_deadline_at' => now()->addHour(),
        ], $overrides));
    }

    private function confirmCash(Appointment $appointment)
    {
        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        return $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/mobile/booking/payment/confirm', [
                'appointment_id' => $appointment->id,
                'payment_method' => 'cash',
            ]);
    }

    public function test_a_cancelled_booking_cannot_be_revived_by_choosing_a_payment_method(): void
    {
        $appointment = $this->booking(['status' => 'cancelled']);

        $this->confirmCash($appointment)->assertStatus(422);
        $this->assertSame('cancelled', $appointment->fresh()->status);
    }

    public function test_a_booking_past_its_payment_deadline_cannot_be_paid(): void
    {
        $appointment = $this->booking(['payment_deadline_at' => now()->subMinute()]);

        $this->confirmCash($appointment)->assertStatus(422);
        $this->assertSame('pending', $appointment->fresh()->status);
    }

    public function test_a_one_use_coupon_cannot_be_held_by_two_open_bookings(): void
    {
        ClinicCoupon::create([
            'clinic_id' => $this->clinic->id, 'code' => 'ONCE', 'discount_type' => 'percentage',
            'discount_value' => 100, 'is_active' => true, 'max_uses' => 1, 'used_count' => 0,
        ]);
        $coupons = app(\Modules\Appointment\Services\AppointmentCouponService::class);

        $first = $this->booking();
        $coupons->apply($first, 'ONCE', false);
        $this->assertSame('ONCE', $first->fresh()->coupon_code);

        $second = $this->booking();
        try {
            $coupons->apply($second, 'ONCE', false);
            $this->fail('The coupon was applied to a second booking past its limit.');
        } catch (ValidationException) {
        }
        $this->assertNull($second->fresh()->coupon_id);

        // Once the first booking is cancelled the coupon is free again.
        $first->update(['status' => 'cancelled']);
        $coupons->apply($second, 'ONCE', false);
        $this->assertSame('ONCE', $second->fresh()->coupon_code);
    }

    public function test_a_coupon_on_an_online_consultation_is_worked_out_from_the_consultation_fee(): void
    {
        \Illuminate\Support\Facades\DB::table('clinic_video_settings')->updateOrInsert(
            ['clinic_id' => $this->clinic->id],
            ['consultation_fee' => 500, 'is_enabled' => true, 'created_at' => now(), 'updated_at' => now()]
        );
        ClinicCoupon::create([
            'clinic_id' => $this->clinic->id, 'code' => 'HALF', 'discount_type' => 'percentage',
            'discount_value' => 50, 'is_active' => true, 'max_uses' => null, 'used_count' => 0,
        ]);

        $quote = app(\Modules\Appointment\Services\AppointmentCouponService::class)
            ->quote($this->booking(['consultation_type' => 'video_call']), 'HALF');

        // 50% of the 500 consultation fee, not of the 300 visit price (and never of zero).
        $this->assertEquals(500, $quote['subtotal']);
        $this->assertEquals(250, $quote['discount_amount']);
    }

    public function test_a_phone_in_arabic_digits_is_read_as_english_digits(): void
    {
        $request = \App\Http\Requests\Mobile\StoreBookingRequest::create('/x', 'POST', ['patient_phone' => '٠١٠١٢٣٤٥٦٧٨']);
        $request->setContainer($this->app)->setRedirector($this->app->make(\Illuminate\Routing\Redirector::class));
        try {
            $request->validateResolved();
        } catch (ValidationException $e) {
            // Other fields are missing; the phone itself must pass.
            $this->assertArrayNotHasKey('patient_phone', $e->errors());
        }
        $this->assertSame('01012345678', $request->input('patient_phone'));
    }
}
