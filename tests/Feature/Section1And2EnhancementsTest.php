<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Appointment\Models\Appointment;
use Tests\TestCase;

class Section1And2EnhancementsTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected \App\Models\Branch $branch;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الأمل للأطفال',
            'doctor_name' => 'د. سارة أحمد حسن',
            'doctor_phone' => '01011223344',
            'primary_color' => '#10b981',
            'slug' => 'alamal-pediatrics',
            'status' => 'active',
        ]);

        $this->branch = \App\Models\Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01011223344',
            'address' => 'القاهرة - المعادي',
            'status' => 'active',
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'محمد صابر',
            'phone' => '01012345678',
            'password' => bcrypt('password123'),
            'gender' => 'male',
            'birth_date' => '1995-05-10',
            'is_active' => true,
        ]);
    }

    /**
     * Test 1: Verify return_to query parameter is preserved and forwarded in Login view to Register link.
     */
    public function test_login_screen_preserves_and_passes_return_to_to_register_link(): void
    {
        $returnUrl = '/mobile/booking?clinic_id=' . $this->clinic->id;
        $response = $this->get('/mobile/login?clinic_id=' . $this->clinic->id . '&return_to=' . urlencode($returnUrl));

        $response->assertOk();
        $response->assertSee('/mobile/register?clinic_id=' . $this->clinic->id . '&amp;return_to=' . urlencode($returnUrl), false);
    }

    /**
     * Test 2: Verify return_to query parameter is preserved and forwarded in Register view to Login link.
     */
    public function test_register_screen_preserves_and_passes_return_to_to_login_link(): void
    {
        $returnUrl = '/mobile/telehealth/video-call';
        $response = $this->get('/mobile/register?clinic_id=' . $this->clinic->id . '&return_to=' . urlencode($returnUrl));

        $response->assertOk();
        $response->assertSee('/mobile/login?clinic_id=' . $this->clinic->id . '&amp;return_to=' . urlencode($returnUrl), false);
    }

    /**
     * Test 3: Verify POST /mobile/booking/payment/confirm sets payment_method in database.
     */
    public function test_confirm_payment_method_endpoint_persists_cash_to_appointments_table(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'booking_code' => 'APT-2026-TEST1',
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method' => 'paymob_card',
            'amount' => 350.00,
        ]);

        $this->actingAs($this->patient, 'patient');

        $response = $this->postJson('/mobile/booking/payment/confirm', [
            'booking_code' => $appointment->booking_code,
            'appointment_id' => $appointment->id,
            'payment_method' => 'cash',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'status' => 'success',
            'payment_method' => 'cash',
        ]);

        $this->assertSame('cash', $appointment->fresh()->payment_method);
    }

    /**
     * Test 4: Verify booking success screen updates payment_method from query param if not set.
     */
    public function test_booking_success_screen_persists_payment_method_and_renders_cash_label(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'booking_code' => 'APT-2026-TEST2',
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method' => 'paymob_wallet',
            'amount' => 350.00,
        ]);

        $this->actingAs($this->patient, 'patient');

        $response = $this->get('/mobile/booking/success?booking_code=' . $appointment->booking_code . '&appointment_id=' . $appointment->id . '&payment_method=cash');

        $response->assertOk();
        $response->assertSee('الدفع عند الوصول (كاش)');
        $this->assertSame('cash', $appointment->fresh()->payment_method);
    }
}
