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

        $bookingFeature = \App\Models\Feature::firstOrCreate(['key' => 'online-booking'], [
            'name' => 'Online Booking',
            'price' => 0,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        \App\Models\ClinicFeature::firstOrCreate([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $bookingFeature->id,
        ], [
            'price' => 0,
            'is_enabled' => true,
            'is_active' => true,
        ]);
    }

    /**
     * Test 1: Verify return_to query parameter is preserved and forwarded in Login view to Register link.
     */
    public function test_login_screen_preserves_and_passes_return_to_to_register_link(): void
    {
        $returnUrl = '/mobile/booking?clinic_id='.$this->clinic->id;
        $response = $this->get('/mobile/login?clinic_id='.$this->clinic->id.'&return_to='.urlencode($returnUrl));

        $response->assertOk();
        $response->assertSee('/mobile/register?clinic_id='.$this->clinic->id.'&amp;return_to='.urlencode($returnUrl), false);
    }

    /**
     * Test 2: Verify return_to query parameter is preserved and forwarded in Register view to Login link.
     */
    public function test_register_screen_preserves_and_passes_return_to_to_login_link(): void
    {
        $returnUrl = '/mobile/telehealth/video-call';
        $response = $this->get('/mobile/register?clinic_id='.$this->clinic->id.'&return_to='.urlencode($returnUrl));

        $response->assertOk();
        $response->assertSee('/mobile/login?clinic_id='.$this->clinic->id.'&amp;return_to='.urlencode($returnUrl), false);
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
     * Test 4: A success-page GET must not mutate the stored payment method from a query parameter.
     */
    public function test_booking_success_screen_does_not_change_payment_method_from_query_parameter(): void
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

        $response = $this->get('/mobile/booking/success?booking_code='.$appointment->booking_code.'&appointment_id='.$appointment->id.'&payment_method=cash');

        $response->assertOk();
        $response->assertDontSee('الدفع عند الوصول (كاش)');
        $this->assertSame('paymob_wallet', $appointment->fresh()->payment_method);
    }

    /**
     * Test 5: Verify diet instructions screen does not crash when instructions are missing icon/category.
     */
    public function test_diet_instructions_screen_renders_safely_without_crashing(): void
    {
        $this->actingAs($this->patient, 'patient');

        $response = $this->get('/mobile/profile/diet-instructions');

        $response->assertOk();
        $response->assertSee('التعليمات والإرشادات الطبية');
    }

    /**
     * Test 6: Verify insurance screen does not crash when insurance details are missing coverage_rate.
     */
    public function test_insurance_screen_renders_safely_without_crashing(): void
    {
        if (! \Illuminate\Support\Facades\Route::has('mobile.profile.insurance')) {
            $this->markTestSkipped('Route mobile.profile.insurance is consolidated or disabled.');
        }

        $this->actingAs($this->patient, 'patient');

        $response = $this->get('/mobile/profile/insurance');

        $response->assertOk();
        $response->assertSee('بطاقة التأمين الطبي');
    }

    /**
     * Test 7: Verify home screen renders interactive empty state when no upcoming appointment exists.
     */
    public function test_home_screen_renders_interactive_empty_state_when_no_upcoming_appointment(): void
    {
        $this->actingAs($this->patient, 'patient');

        $response = $this->get('/mobile/home?clinic_id='.$this->clinic->id);

        $response->assertOk();
        $response->assertSee('الموعد القادم');
        $response->assertSee(__('mobile.home.book_now'));
        $response->assertSee(route('mobile.booking', ['clinic_id' => $this->clinic->id]), false);
    }

    /**
     * Test 8: Verify prescriptions screen renders booking CTA in empty state.
     */
    public function test_prescriptions_screen_renders_booking_cta_in_empty_state(): void
    {
        $this->actingAs($this->patient, 'patient');

        $response = $this->get('/mobile/profile/prescriptions');

        $response->assertOk();
        $response->assertSee('لا توجد روشتات مسجلة في ملفك حالياً');
        $response->assertSee('احجز موعد كشفك الأول');
        $response->assertSee(route('mobile.booking'));
    }

    /**
     * Test 9: Doctor session in WelcomeController@index redirects immediately to doctor-admin dashboard.
     */
    public function test_welcome_controller_redirects_doctor_staff_to_doctor_admin_dashboard(): void
    {
        $role = \Modules\Clinic\Models\Role::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'name' => 'طبيب'],
            ['slug' => 'doctor', 'is_default' => true]
        );

        $doctor = \Modules\Clinic\Models\ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'د. حسام الشريف',
            'phone' => '01099881122',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->actingAs($doctor, 'staff');

        $response = $this->get('/mobile');
        $response->assertRedirect(route('mobile.doctor-admin.dashboard'));
    }

    /**
     * Test 10: Staff can log in without specifying clinic_id and backend resolves clinic automatically.
     */
    public function test_doctor_staff_can_login_without_specifying_clinic_id_and_resolves_clinic(): void
    {
        $role = \Modules\Clinic\Models\Role::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'name' => 'طبيب معالج'],
            ['slug' => 'doctor', 'is_default' => true]
        );

        $doctor = \Modules\Clinic\Models\ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'د. كمال صادق',
            'phone' => '01233445566',
            'password' => bcrypt('SecretPass123!'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01233445566',
            'password' => 'SecretPass123!',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('clinic_id', $this->clinic->id)
            ->assertJsonPath('role', 'doctor');
    }

    /**
     * Test 11: /api/v1/workspace/my-clinics allows ClinicStaff and returns their clinics with 200.
     */
    public function test_workspace_my_clinics_allows_doctor_staff_and_returns_200(): void
    {
        $role = \Modules\Clinic\Models\Role::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'name' => 'طبيب'],
            ['slug' => 'doctor', 'is_default' => true]
        );

        $doctor = \Modules\Clinic\Models\ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'د. سمير عثمان',
            'phone' => '01055667788',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $token = $doctor->createToken('staff-token', ['clinic:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/workspace/my-clinics');

        $response->assertOk()
            ->assertJsonPath('success', true);
    }

    /**
     * Test 12: /api/v1/workspace/my-clinics allows local Patient without global profile and returns their clinic.
     */
    public function test_workspace_my_clinics_allows_local_patient_without_global_profile_and_returns_200(): void
    {
        $localPatient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض محلي',
            'phone' => '01511223344',
            'global_profile_id' => null,
            'is_active' => true,
        ]);

        $token = $localPatient->createToken('patient-token', ['clinic:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/workspace/my-clinics');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.clinic_id', $this->clinic->id);
    }

    /**
     * Test 13: Patient can join and cancel appointment waitlist with database persistence.
     */
    public function test_patient_can_join_and_cancel_smart_waitlist(): void
    {
        $this->actingAs($this->patient, 'patient');

        // Join waitlist
        $joinResponse = $this->post('/mobile/booking/waitlist', [
            'preferred_date' => Carbon::tomorrow()->format('Y-m-d'),
            'notes' => 'يرجى إبلاغي عند توفر موعد مسائي',
        ]);

        $joinResponse->assertRedirect(route('mobile.booking.waitlist'));

        $this->assertDatabaseHas('appointment_waitlists', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'status' => 'pending',
            'notes' => 'يرجى إبلاغي عند توفر موعد مسائي',
        ]);

        // Cancel waitlist
        $cancelResponse = $this->post('/mobile/booking/waitlist/cancel');
        $cancelResponse->assertRedirect(route('mobile.booking.waitlist'));

        $this->assertDatabaseHas('appointment_waitlists', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'status' => 'cancelled',
        ]);
    }

    /**
     * Test 14: Accessing /mobile/booking/payment without appointment redirects to appointments.
     */
    public function test_payment_screen_redirects_to_appointments_when_no_appointment_specified(): void
    {
        $this->actingAs($this->patient, 'patient');

        $response = $this->get('/mobile/booking/payment?clinic_id='.$this->clinic->id);

        $response->assertRedirect(route('mobile.appointments'));
    }

    /**
     * Test 15: Complete profile view preserves return_to in skip link and form.
     */
    public function test_complete_profile_screen_preserves_return_to_url_in_skip_action(): void
    {
        $this->actingAs($this->patient, 'patient');

        $returnUrl = '/mobile/booking?clinic_id='.$this->clinic->id;
        $response = $this->get('/mobile/complete-profile?clinic_id='.$this->clinic->id.'&return_to='.urlencode($returnUrl));

        $response->assertOk();
        $response->assertSee(e($returnUrl));
    }
}
