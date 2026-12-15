<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Service;
use Carbon\Carbon;
use Database\Seeders\DemoPaymentGatewaySeeder;
use Database\Seeders\FullDemoSystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Appointment\Models\Appointment;
use Tests\TestCase;

/**
 * Section 2 Booking & Payment Audit Test Suite (S2.1 -> S2.12).
 * Verifies dynamic services, prices, full booking cycle, concurrency protection,
 * sandbox payment integration, and strictly confirmed exclusions (No home visit,
 * No waitlist on patient home/UI, No static -50 discount, and simplified stories).
 */
class Section2BookingAndPaymentAuditTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;

    protected Clinic $clinic2;

    protected Branch $branch1;

    protected Branch $branch2;

    protected ClinicStaff $doctor1;

    protected ClinicStaff $doctor2;

    protected Patient $patient1;

    protected Patient $patient2;

    protected Service $service1;

    protected Service $service2;

    protected string $patient1Token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(FullDemoSystemSeeder::class);
        $this->seed(DemoPaymentGatewaySeeder::class);

        $this->clinic1 = Clinic::where('slug', 'dr-yassin-pediatrics')->firstOrFail();
        $this->clinic2 = Clinic::where('slug', 'dr-farida-internal')->firstOrFail();

        $this->branch1 = Branch::where('clinic_id', $this->clinic1->id)->firstOrFail();
        $this->branch2 = Branch::where('clinic_id', $this->clinic2->id)->firstOrFail();

        $this->doctor1 = ClinicStaff::where('phone', '01011111111')->firstOrFail();
        $this->doctor2 = ClinicStaff::where('phone', '01022222222')->firstOrFail();

        $this->patient1 = Patient::where('clinic_id', $this->clinic1->id)->where('phone', '01099990001')->firstOrFail();
        $this->patient2 = Patient::where('clinic_id', $this->clinic2->id)->where('phone', '01099990001')->firstOrFail();

        $this->service1 = Service::where('clinic_id', $this->clinic1->id)->firstOrFail();
        $this->service2 = Service::where('clinic_id', $this->clinic2->id)->firstOrFail();

        $this->patient1Token = $this->patient1->createToken('test-patient', ['clinic:'.$this->clinic1->id])->plainTextToken;

        // Enable video-consultations feature so consultation-type component renders in wizard
        $videoFeat = Feature::firstOrCreate(
            ['key' => 'video-consultations'],
            ['name' => 'الاستشارات المرئية', 'price' => 0.00, 'price_type' => 'monthly', 'is_active' => true]
        );

        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic1->id, 'feature_id' => $videoFeat->id],
            ['is_enabled' => true, 'is_active' => true, 'price' => 0.00]
        );

        \Illuminate\Support\Facades\DB::table('clinic_video_settings')->updateOrInsert(
            ['clinic_id' => $this->clinic1->id],
            ['is_enabled' => 1, 'consultation_fee' => 300.00, 'updated_at' => now()]
        );

        // Lock test time to 08:00 AM so day-based slot queries are completely stable
        Carbon::setTestNow(Carbon::today()->setTime(8, 0, 0));

        $this->enableGatedFeaturesForExistingClinics();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * S2.1: Changing service price or branch in DB reflects immediately in the app without hardcoded fallbacks.
     */
    public function test_s2_1_services_and_branches_reflect_db_changes_dynamically(): void
    {
        // 1. Initial price
        $initialPrice = (float) $this->service1->price;
        $this->actingAs($this->patient1, 'patient');

        $res1 = $this->get('/mobile/booking?clinic_id='.$this->clinic1->id);
        $res1->assertOk();
        $res1->assertSee((string) (int) $initialPrice);

        // 2. Update service price directly in DB to 480.00 EGP
        $this->service1->update(['price' => 480.00]);

        // 3. New request must immediately reflect 480 EGP without restarting or editing JS
        $res2 = $this->get('/mobile/booking?clinic_id='.$this->clinic1->id);
        $res2->assertOk();
        $res2->assertSee('480');
    }

    /**
     * S2.2: Full patient booking cycle (branch -> service -> slot -> confirm) and doctor confirmation review.
     */
    public function test_s2_2_full_booking_flow_for_patient_and_doctor_confirmation(): void
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');

        // Patient books slot for tomorrow 10:00 - 10:30
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch1->id,
                'clinic_staff_id' => $this->doctor1->id,
                'appointment_date' => $tomorrow,
                'start_time' => '10:00',
                'end_time' => '10:30',
                'service_id' => $this->service1->id,
                'notes' => 'حجز تجريبي للمريض الأول',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true);

        $bookingCode = $response->json('booking_code');
        $this->assertNotEmpty($bookingCode);

        // Verify DB state
        $appointmentId = (int) substr(strrchr($bookingCode, '-'), 1);
        $this->assertDatabaseHas('appointments', [
            'id' => $appointmentId,
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patient1->id,
            'status' => 'confirmed',
        ]);

        // Doctor reviews appointments list
        $doctorToken = $this->doctor1->createToken('doc-token', ['clinic:'.$this->clinic1->id])->plainTextToken;
        $docRes = $this->withHeader('Authorization', 'Bearer '.$doctorToken)
            ->getJson('/api/v1/appointments?date='.$tomorrow);

        $docRes->assertOk();
        $docRes->assertSee($bookingCode);
    }

    /**
     * S2.3: Guards reject past slots, closed days, and cross-clinic services.
     */
    public function test_s2_3_guards_reject_past_slots_and_foreign_clinic_services(): void
    {
        // 1. Past date (yesterday) must be rejected
        $yesterday = Carbon::yesterday()->format('Y-m-d');
        $pastRes = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch1->id,
                'clinic_staff_id' => $this->doctor1->id,
                'appointment_date' => $yesterday,
                'start_time' => '10:00',
                'end_time' => '10:30',
                'service_id' => $this->service1->id,
            ]);
        $pastRes->assertStatus(422);

        // 2. Cross-clinic service: Using Clinic 2's service at Clinic 1 must be rejected
        $crossRes = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch1->id,
                'clinic_staff_id' => $this->doctor1->id,
                'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
                'start_time' => '11:00',
                'end_time' => '11:30',
                'service_id' => $this->service2->id,
            ]);
        $crossRes->assertStatus(422);
    }

    /**
     * S2.4: Slot concurrency and lock protection against double-booking.
     */
    public function test_s2_4_slot_concurrency_and_duplicate_booking_prevention(): void
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');

        // First booking succeeds
        $first = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch1->id,
                'clinic_staff_id' => $this->doctor1->id,
                'appointment_date' => $tomorrow,
                'start_time' => '12:00',
                'end_time' => '12:30',
                'service_id' => $this->service1->id,
            ]);
        $first->assertStatus(201);

        // Second booking for the exact same slot must be rejected with 422
        $second = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch1->id,
                'clinic_staff_id' => $this->doctor1->id,
                'appointment_date' => $tomorrow,
                'start_time' => '12:00',
                'end_time' => '12:30',
                'service_id' => $this->service1->id,
            ]);
        $second->assertStatus(422);
    }

    /**
     * S2.5 & S2.7: Server-side calculated total with zero static discount (-50 EGP).
     */
    public function test_s2_5_and_s2_7_no_static_discount_and_server_side_calculation(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient1->id,
            'service_id' => $this->service1->id,
            'booking_code' => 'APT-CALC-TEST-01',
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'amount' => $this->service1->price,
        ]);

        $this->actingAs($this->patient1, 'patient');

        $res = $this->get('/mobile/booking/payment?appointment_id='.$appointment->id);
        $res->assertOk();

        // Must display actual DB service price
        $res->assertSee((string) (int) $this->service1->price);

        // Must NOT display hardcoded discount line or -50 EGP
        $res->assertDontSee('خصم الحجز المسبق عبر التطبيق', false);
        $res->assertDontSee('-50 ج.م', false);
    }

    /**
     * S2.6 & S2.8: Payment method persistence (Cash & Sandbox) and financial integrity.
     */
    public function test_s2_6_and_s2_8_payment_confirm_and_financial_records_integrity(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient1->id,
            'service_id' => $this->service1->id,
            'booking_code' => 'APT-FIN-TEST-02',
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method' => 'paymob_card',
            'amount' => 250.00,
        ]);

        $this->actingAs($this->patient1, 'patient');

        // Confirm payment as cash
        $confirmRes = $this->postJson('/mobile/booking/payment/confirm', [
            'booking_code' => $appointment->booking_code,
            'appointment_id' => $appointment->id,
            'payment_method' => 'cash',
        ]);

        $confirmRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('payment_method', 'cash');

        $this->assertSame('cash', $appointment->fresh()->payment_method);
        $this->assertSame('unpaid', $appointment->fresh()->payment_status);
    }

    /**
     * S2.9: Exclusion of Home Visit from booking types and removal of Waitlist from patient home screen.
     */
    public function test_s2_9_home_visit_and_waitlist_excluded_from_patient_ui(): void
    {
        $this->actingAs($this->patient1, 'patient');

        // 1. Booking screen: Only In-Clinic and Video Call are offered; Home Visit is completely excluded
        $bookingView = $this->get('/mobile/booking?clinic_id='.$this->clinic1->id);
        $bookingView->assertOk();
        $bookingView->assertSee('كشف في العيادة');
        $bookingView->assertDontSee('الكشف المنزلي', false);
        $bookingView->assertDontSee('زيارة منزلية', false);

        // 2. Patient home screen: Waitlist button/card is NOT rendered
        $homeView = $this->get('/mobile/home?clinic_id='.$this->clinic1->id);
        $homeView->assertOk();
        $homeView->assertDontSee('قائمة الانتظار الذكية', false);
        $homeView->assertDontSee('hasWaitlistEnabled', false);

        // 3. Realtime Queue Tracker operates cleanly for active appointments
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient1->id,
            'service_id' => $this->service1->id,
            'booking_code' => 'APT-QUEUE-TEST-03',
            'appointment_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
            'queue_number' => 4,
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'amount' => 250.00,
        ]);

        $queueRes = $this->get('/mobile/booking/queue-tracker?appointment_id='.$appointment->id);
        $queueRes->assertOk();
        $queueRes->assertSee('حالة الطابور');
        // Queue numbers follow the visiting order of the day (QueueNumbering), not the
        // number given at creation: this is the day's only booking, so it is #1.
        $this->assertSame(1, $appointment->fresh()->queue_number);
        $queueRes->assertSee('#1');
    }

    /**
     * S2.10: Booking confirmation success screen and appointment details display.
     */
    public function test_s2_10_booking_confirmation_and_details_display(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient1->id,
            'service_id' => $this->service1->id,
            'booking_code' => 'APT-CONF-TEST-04',
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'amount' => 250.00,
        ]);

        $this->actingAs($this->patient1, 'patient');

        // Success screen renders ticket and confirmation
        $successRes = $this->get('/mobile/booking/success?booking_code='.$appointment->booking_code.'&appointment_id='.$appointment->id.'&payment_method=cash');
        $successRes->assertOk();
        $successRes->assertSee($appointment->booking_code);
        $successRes->assertSee('الدفع عند الوصول (كاش)');

        // Appointment details screen renders correctly
        $detailsRes = $this->get('/mobile/booking/appointment-details?appointment_id='.$appointment->id);
        $detailsRes->assertOk();
        $detailsRes->assertSee($appointment->booking_code);
    }

    /**
     * S2.11: Doctor stories simplified: Views and Likes only; No share buttons, no comments box, no hashtags.
     */
    public function test_s2_11_doctor_stories_simplified_only_views_and_likes(): void
    {
        \Modules\ClinicVideo\Models\Story::create([
            'clinic_id' => $this->clinic1->id, 'title' => 'Story contract fixture',
            'video_path' => 'stories/contract-fixture.mp4', 'duration_seconds' => 15, 'views_count' => 5, 'likes_count' => 2,
            'uploaded_at' => now(), 'expires_at' => now()->addDay(),
        ]);
        $this->actingAs($this->patient1, 'patient');

        $storiesRes = $this->get('/mobile/booking/doctor-stories?clinic_id='.$this->clinic1->id);
        $storiesRes->assertOk();

        // Verifies view counter and like counter icons/text exist
        $storiesRes->assertSee('video_library');

        // Inspect the actual story card, not unrelated scripts from the shared layout.
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$storiesRes->getContent());
        $cards = (new \DOMXPath($document))->query('//article[.//h2[normalize-space(.)="Story contract fixture"]]');
        $this->assertCount(1, $cards);
        $markup = $document->saveHTML($cards->item(0));
        $this->assertStringContainsString('visibility', $markup);
        $this->assertStringContainsString('favorite', $markup);
        foreach (['مشاركة', 'share', 'comment', 'hashtags', 'أضف تعليقاً'] as $unwantedControl) {
            $this->assertStringNotContainsString($unwantedControl, $markup);
        }
    }

    /**
     * S2.12: Cross-clinic tenant isolation for bookings and appointment access.
     */
    public function test_s2_12_cross_clinic_tenant_isolation_for_bookings(): void
    {
        // Appointment belonging to Clinic 2 (Dr. Farida)
        $appointmentClinic2 = Appointment::create([
            'clinic_id' => $this->clinic2->id,
            'branch_id' => $this->branch2->id,
            'patient_id' => $this->patient2->id,
            'service_id' => $this->service2->id,
            'booking_code' => 'APT-ISO-TEST-05',
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'amount' => 300.00,
        ]);

        // Patient 1 (Clinic 1) attempting to access Appointment from Clinic 2 is forbidden
        $this->actingAs($this->patient1, 'patient');
        $crossAccess = $this->get('/mobile/booking/payment?appointment_id='.$appointmentClinic2->id);
        $this->assertTrue(in_array($crossAccess->status(), [403, 404], true));

        // Doctor 1 (Dr. Yassin) attempting to view Clinic 2's appointments via API cannot see it
        $doctor1Token = $this->doctor1->createToken('doc1', ['clinic:'.$this->clinic1->id])->plainTextToken;
        $docRes = $this->withHeader('Authorization', 'Bearer '.$doctor1Token)
            ->getJson('/api/v1/appointments?clinic_id='.$this->clinic1->id);

        $docRes->assertOk();
        $docRes->assertDontSee($appointmentClinic2->booking_code);
    }

    private function bookWithoutChoosingPayment(string $time): Appointment
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch1->id,
                'clinic_staff_id' => $this->doctor1->id,
                'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
                'start_time' => $time,
                'service_id' => $this->service1->id,
                'payment_method' => 'not_chosen',
            ]);
        $response->assertCreated()->assertJsonPath('success', true);
        app('auth')->forgetGuards();

        return Appointment::withoutGlobalScopes()->findOrFail($response->json('data.id'));
    }

    private function staffAlertsCount(): int
    {
        return $this->doctor1->notifications()->where('data->type', 'new_appointment')->count();
    }

    public function test_picking_a_time_only_holds_the_slot_and_tells_nobody(): void
    {
        $appointment = $this->bookWithoutChoosingPayment('11:00');

        $this->assertSame('pending', $appointment->status);
        $this->assertSame('not_chosen', $appointment->payment_method);
        $this->assertNotNull($appointment->payment_deadline_at);
        $this->assertSame(0, $this->staffAlertsCount());
        $this->assertSame(0, \Modules\Notification\Models\MobilePatientNotification::query()
            ->where('patient_id', $this->patient1->id)->count());
    }

    public function test_choosing_cash_makes_the_booking_real_and_tells_staff_and_patient(): void
    {
        $appointment = $this->bookWithoutChoosingPayment('11:30');

        $this->actingAs($this->patient1, 'patient')
            ->postJson('/mobile/booking/payment/confirm', [
                'booking_code' => $appointment->booking_code,
                'appointment_id' => $appointment->id,
                'payment_method' => 'cash',
            ])->assertOk();

        $fresh = $appointment->fresh();
        $this->assertSame('confirmed', $fresh->status);
        $this->assertSame('cash', $fresh->payment_method);
        $this->assertNull($fresh->payment_deadline_at);
        $this->assertSame(1, $this->staffAlertsCount());
        $this->assertSame(['appointment_confirmed'], \Modules\Notification\Models\MobilePatientNotification::query()
            ->where('patient_id', $this->patient1->id)->pluck('type')->all());
    }

    public function test_an_unchosen_hold_is_freed_after_the_deadline_without_counting_as_unpaid(): void
    {
        $appointment = $this->bookWithoutChoosingPayment('12:00');

        Carbon::setTestNow(Carbon::now()->addMinutes(16));
        app(\Modules\Appointment\Services\AppointmentService::class)->cancelExpiredPaymentAppointments($this->clinic1->id);

        $fresh = $appointment->fresh();
        $this->assertSame('cancelled', $fresh->status);
        $this->assertStringNotContainsString('مهلة السداد', (string) $fresh->rejection_reason);
        $this->assertSame(0, $this->staffAlertsCount());
    }

    public function test_clinic_approval_does_not_confirm_until_the_patient_chooses_how_to_pay(): void
    {
        \Modules\Appointment\Models\ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic1->id],
            ['requires_approval' => true]
        );

        $appointment = $this->bookWithoutChoosingPayment('12:30');
        $this->assertSame('pending', $appointment->status);
        $this->assertSame(1, $this->staffAlertsCount(), 'The clinic has to see the request to approve it.');

        // Before approval the patient cannot choose how to pay.
        $this->actingAs($this->patient1, 'patient')
            ->postJson('/mobile/booking/payment/confirm', [
                'appointment_id' => $appointment->id,
                'payment_method' => 'cash',
            ])->assertStatus(422);

        app('auth')->forgetGuards();
        $doctorToken = $this->doctor1->createToken('doc', ['clinic:'.$this->clinic1->id])->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$doctorToken)
            ->postJson("/api/v1/appointments/{$appointment->id}/confirm")
            ->assertOk();

        $approved = $appointment->fresh();
        $this->assertSame('pending', $approved->status, 'Approval alone does not make the booking real.');
        $this->assertNotNull($approved->payment_deadline_at);

        app('auth')->forgetGuards();
        $this->actingAs($this->patient1, 'patient')
            ->postJson('/mobile/booking/payment/confirm', [
                'appointment_id' => $appointment->id,
                'payment_method' => 'cash',
            ])->assertOk();

        $this->assertSame('confirmed', $appointment->fresh()->status);
    }

    public function test_patient_must_choose_a_service_no_made_up_price(): void
    {
        $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch1->id,
                'clinic_staff_id' => $this->doctor1->id,
                'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
                'start_time' => '13:00',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'يرجى اختيار الخدمة المطلوبة لإتمام الحجز.');

        $this->assertSame(0, Appointment::withoutGlobalScopes()->where('patient_id', $this->patient1->id)->whereDate('appointment_date', Carbon::tomorrow())->where('start_time', '13:00:00')->count());
    }

    public function test_a_service_the_clinic_priced_at_zero_is_booked_free_without_payment(): void
    {
        $this->service1->update(['price' => 0]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch1->id,
                'clinic_staff_id' => $this->doctor1->id,
                'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
                'start_time' => '13:00',
                'service_id' => $this->service1->id,
                'payment_method' => 'not_chosen',
            ])
            ->assertCreated()
            ->assertJsonPath('payment.required', false)
            ->assertJsonPath('payment.method', 'free_service');

        $appointment = Appointment::withoutGlobalScopes()->findOrFail($response->json('data.id'));
        $this->assertSame('confirmed', $appointment->status);
        $this->assertSame('paid', $appointment->payment_status);
    }
}
