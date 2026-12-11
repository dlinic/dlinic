<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppointmentWaitlist;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Service;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentWaitlistTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Patient $patient;

    protected ClinicStaff $doctor;

    protected Service $service;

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
            'name' => 'عيادة الأمل التخصصية',
            'doctor_name' => 'د. سارة أحمد',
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
            'clinic_id' => $this->clinic->id,
            'feature_id' => $bookingFeature->id,
        ], [
            'price' => 0,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        $role = \App\Models\Role::create(['clinic_id' => $this->clinic->id, 'name' => 'طبيب', 'is_default' => true]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'د. سارة أحمد',
            'staff_type' => 'doctor',
            'phone' => '01011223344',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'كشف استشاري أطفال',
            'name' => 'كشف استشاري أطفال',
            'price' => 400.00,
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد حسن',
            'phone' => '01099887766',
            'password' => bcrypt('password123'),
            'gender' => 'male',
            'birth_date' => '1992-04-01',
            'is_active' => true,
        ]);
    }

    public function test_waitlist_screen_renders_real_join_form(): void
    {
        $this->actingAs($this->patient, 'patient');

        $response = $this->get('/mobile/booking/waitlist?clinic_id='.$this->clinic->id);

        $response->assertOk()
            ->assertSee('قائمة الانتظار الذكية')
            ->assertSee('انضم لقائمة الانتظار الآن')
            ->assertDontSee('ترتيبك في قائمة الانتظار');
    }

    public function test_patient_can_join_waitlist(): void
    {
        $this->actingAs($this->patient, 'patient');

        $preferredDate = Carbon::tomorrow()->toDateString();

        $response = $this->post('/mobile/booking/waitlist', [
            'preferred_date' => $preferredDate,
            'doctor_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'notes' => 'يفضل الفترة المسائية',
        ]);

        $response->assertRedirect(route('mobile.booking.waitlist'));

        $this->assertDatabaseHas('appointment_waitlists', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'status' => 'pending',
            'notes' => 'يفضل الفترة المسائية',
        ]);
    }

    public function test_waitlist_screen_renders_registered_state_with_queue_position(): void
    {
        $preferredDate = Carbon::tomorrow()->toDateString();

        AppointmentWaitlist::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'preferred_date' => $preferredDate,
            'status' => 'pending',
            'notes' => 'أولوية مسائية',
        ]);

        $this->actingAs($this->patient, 'patient');

        $response = $this->get('/mobile/booking/waitlist?clinic_id='.$this->clinic->id);

        $response->assertOk()
            ->assertSee('أنت مسجل في قائمة الانتظار الذكية')
            // Read the position badge, not any "#1"/"#2" in random test data (colour codes, ids).
            ->assertSee('waitlist-position-badge">#1<', false)
            ->assertDontSee('waitlist-position-badge">#2<', false);
    }

    public function test_patient_can_cancel_waitlist_registration(): void
    {
        $preferredDate = Carbon::tomorrow()->toDateString();

        $waitlist = AppointmentWaitlist::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'preferred_date' => $preferredDate,
            'status' => 'pending',
        ]);

        $this->actingAs($this->patient, 'patient');

        $response = $this->post('/mobile/booking/waitlist/cancel');

        $response->assertRedirect(route('mobile.booking.waitlist'));

        $this->assertSame('cancelled', $waitlist->fresh()->status);
    }
}
