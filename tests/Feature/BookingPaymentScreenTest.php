<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Service;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Appointment\Models\Appointment;
use Tests\TestCase;

class BookingPaymentScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
    }

    /**
     * Verify that accessing payment screen without an appointment redirects safely with a warning.
     */
    public function test_booking_payment_screen_redirects_when_no_appointment_specified(): void
    {
        $response = $this->get('/mobile/booking/payment');

        $response->assertRedirect(route('mobile.appointments'));
    }

    /**
     * Verify that accessing payment screen with a valid appointment renders 200 OK with dynamic details.
     */
    public function test_booking_payment_screen_renders_successfully_with_valid_appointment(): void
    {
        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        $clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الأمل التخصصية',
            'doctor_name' => 'د. محمد علي',
            'doctor_phone' => '01011223344',
            'primary_color' => '#10b981',
            'slug' => 'alamal-clinic',
            'status' => 'active',
        ]);

        $bookingFeature = Feature::firstOrCreate(['key' => 'online-booking'], [
            'name' => 'Online Booking',
            'price' => 0,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        \App\Models\ClinicFeature::firstOrCreate([
            'clinic_id' => $clinic->id,
            'feature_id' => $bookingFeature->id,
        ], [
            'price' => 0,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        $branch = Branch::create([
            'clinic_id' => $clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01011223344',
            'address' => 'القاهرة - المعادي',
            'status' => 'active',
        ]);

        $patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'أحمد محمود',
            'phone' => '01099887766',
            'password' => bcrypt('secret123'),
            'gender' => 'male',
            'birth_date' => '1990-01-01',
            'is_active' => true,
        ]);

        $service = Service::create([
            'clinic_id' => $clinic->id,
            'title' => 'كشف استشاري أطفال',
            'name' => 'كشف استشاري أطفال',
            'price' => 350.00,
            'is_active' => true,
        ]);

        $appointment = Appointment::create([
            'clinic_id' => $clinic->id,
            'branch_id' => $branch->id,
            'patient_id' => $patient->id,
            'service_id' => $service->id,
            'booking_code' => 'APT-PAY-TEST-99',
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'amount' => 350.00,
        ]);

        $this->actingAs($patient, 'patient');

        $response = $this->get('/mobile/booking/payment?appointment_id=' . $appointment->id);

        $response->assertOk();
        $response->assertSee('سداد وحجز الموعد');
        $response->assertSee('اختر طريقة الدفع المناسبة');
        $response->assertSee('ملخص الموعد والخدمة');
        $response->assertSee('كشف استشاري أطفال');
        $response->assertSee('د. محمد علي');
        $response->assertSee('الدفع عند الوصول في مقر العيادة (كاش)');
        $response->assertSee('submit-payment-btn');
    }
}
