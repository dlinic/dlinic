<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientBookingAndAppointmentsTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Branch $branch;

    protected ClinicStaff $doctor;

    protected Patient $patient1;

    protected Patient $patient2;

    protected Service $service;

    protected string $patient1Token;

    protected string $patient2Token;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'أمراض القلب',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء التخصصية',
            'doctor_name' => 'د. حسام عادل',
            'doctor_phone' => '01012349999',
            'primary_color' => '#1e3a8a',
            'slug' => 'al-shifa',
            'status' => 'active',
        ]);
        $onlineBooking = Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'Online booking', 'price' => 300, 'price_type' => 'monthly', 'is_active' => true]
        );
        $this->clinic->features()->syncWithoutDetaching([
            $onlineBooking->id => ['is_active' => true, 'is_enabled' => true, 'price' => 0],
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع الإسكندرية الرئيسي',
            'phone' => '035441122',
            'address' => 'شارع فوزي معاذ - سموحة',
            'status' => 'active',
        ]);

        $doctorRole = \App\Models\Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب',
            'is_default' => true,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. حسام عادل',
            'phone' => '01012349999',
            'password' => bcrypt('Password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد محمود مصطفى',
            'phone' => '01122334455',
            'password' => bcrypt('Secret123'),
            'phone_verified_at' => now(),
        ]);

        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سارة حسن يوسف',
            'phone' => '01233445566',
            'password' => bcrypt('Secret123'),
            'phone_verified_at' => now(),
        ]);

        $this->patient1Token = $this->patient1->createToken('token', ['guard:patient', 'clinic:'.$this->clinic->id])->plainTextToken;
        $this->patient2Token = $this->patient2->createToken('token', ['guard:patient', 'clinic:'.$this->clinic->id])->plainTextToken;

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'title' => 'كشف عيادة',
            'price' => 150.00,
            'is_active' => true,
        ]);

        // إضافة Schedule لكل أيام الأسبوع حتى تنجح validateSlotAvailability
        $days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
        foreach ($days as $day) {
            Schedule::create([
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'day_of_week' => $day,
                'start_time' => '08:00:00',
                'end_time' => '22:00:00',
                'slot_duration' => 30,
                'is_active' => true,
            ]);
        }
    }

    /** @test */
    public function patient_can_book_an_appointment_successfully()
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'appointment_date' => $tomorrow,
                'start_time' => '10:00',
                'end_time' => '10:30',
                'service_id' => $this->service->id,
                'notes' => 'فحص دوري واستشارة',
            ]);

        $response->assertStatus(201)
            ->assertJsonFragment([
                'success' => true,
                'message' => 'تم تأكيد حجز الموعد بنجاح دون أي تعارض.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'booking_code',
                'data' => [
                    'id',
                    'clinic_id',
                    'branch_id',
                    'patient_id',
                    'appointment_date',
                    'start_time',
                    'end_time',
                    'status',
                    'booking_code',
                ],
            ]);

        $this->assertDatabaseHas('appointments', [
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'status' => 'confirmed',
        ]);
    }

    /** @test */
    public function booking_fails_when_slot_overlaps_with_existing_appointment()
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');

        // Existing appointment: 10:00 - 10:30
        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        // Patient 2 attempts to book 10:15 - 10:45 (overlapping!)
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient2Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'service_id' => $this->service->id,
                'appointment_date' => $tomorrow,
                'start_time' => '10:15',
                'end_time' => '10:45',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'يوجد تعارض في الموعد المختار. الموعد غير متاح للحجز.',
            ]);
    }

    /** @test */
    public function patient_can_fetch_categorized_appointments()
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');
        $yesterday = Carbon::yesterday()->format('Y-m-d');

        // 1 Upcoming
        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'confirmed',
        ]);

        // 1 Past
        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $yesterday,
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'completed',
        ]);

        // 1 Cancelled
        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'status' => 'cancelled',
            'rejection_reason' => 'اعتذار المريض لظروف طارئة',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->getJson('/api/v1/patient/appointments');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'counts' => ['upcoming', 'past', 'cancelled'],
                    'upcoming',
                    'past',
                    'cancelled',
                ],
            ]);

        $data = $response->json('data');
        $this->assertEquals(1, $data['counts']['upcoming']);
        $this->assertEquals(1, $data['counts']['past']);
        $this->assertEquals(1, $data['counts']['cancelled']);
    }

    /** @test */
    public function patient_can_cancel_their_own_appointment()
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson("/api/v1/appointments/{$appointment->id}/cancel", [
                'reason' => 'تغيير جدول المواعيد الشخصية',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم إلغاء الموعد بنجاح.',
            ]);

        $this->assertEquals('cancelled', $appointment->fresh()->status);
        $this->assertEquals('تغيير جدول المواعيد الشخصية', $appointment->fresh()->rejection_reason);
    }

    /** @test */
    public function patient_cannot_cancel_another_patients_appointment()
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        // Patient 2 attempts to cancel Patient 1's appointment
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient2Token)
            ->postJson("/api/v1/appointments/{$appointment->id}/cancel", [
                'reason' => 'محاولة إلغاء غير مصرح بها',
            ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'غير مصرح لك بإلغاء موعد لا يخصك.',
            ]);
    }

    /** @test */
    public function patient_can_reschedule_their_own_appointment()
    {
        $day1 = Carbon::tomorrow()->format('Y-m-d');
        $day2 = Carbon::tomorrow()->addDays(2)->format('Y-m-d');

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $day1,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson("/api/v1/appointments/{$appointment->id}/reschedule", [
                'appointment_date' => $day2,
                'start_time' => '15:00',
                'end_time' => '15:30',
                'notes' => 'تعديل بسبب ارتباط مسائي',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تعديل موعد الكشف بنجاح دون أي تعارض.',
            ]);

        $fresh = $appointment->fresh();
        $this->assertEquals($day2, is_string($fresh->appointment_date) ? $fresh->appointment_date : $fresh->appointment_date->format('Y-m-d'));
        $this->assertEquals('15:00:00', $fresh->start_time);
        $this->assertEquals('rescheduled', $fresh->status);
    }

    /** @test */
    public function mobile_booking_screen_renders_successfully()
    {
        $response = $this->actingAs($this->patient1, 'patient')
            ->get('/mobile/booking');

        $response->assertStatus(200);
        $response->assertSee('حجز موعد كشف');
    }

    /** @test */
    public function mobile_booking_success_screen_renders_with_real_appointment()
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->get('/mobile/booking/success?appointment_id='.$appointment->id);

        $response->assertStatus(200);
        $response->assertSee('تم حجز موعدك بنجاح');
        $response->assertSee($appointment->booking_code);
        $response->assertSee('عرض تفاصيل الموعد');
        $response->assertSee('إضافة للتقويم');
        $response->assertSee('العودة للرئيسية');
    }

    /** @test */
    public function mobile_appointment_details_screen_renders_real_data_guidelines_and_map()
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->get('/mobile/booking/appointment-details?appointment_id='.$appointment->id);

        $response->assertStatus(200);
        $response->assertSee($appointment->booking_code);
        $response->assertSee('إرشادات التحضير للكشف');
        $response->assertSee('فتح في خرائط Google');
        $response->assertSee('إعادة جدولة');
        $response->assertSee('إلغاء الموعد');
    }

    /** @test */
    public function online_booking_success_page_has_no_branch_cash_on_arrival_or_check_in_code()
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '15:00:00',
            'end_time' => '15:20:00',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cash',
            'consultation_type' => 'video_call',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->get('/mobile/booking/success?appointment_id='.$appointment->id)
            ->assertOk();

        $response->assertSee(__('mobile.home.online_place'));
        $response->assertSee(__('mobile.backend.booking.awaiting_transfer'));
        $response->assertSee(__('mobile.booking.guidelines_card.online_room_opens'));
        $response->assertDontSee(__('mobile.backend.booking.pay_cash'));
        $response->assertDontSee(__('mobile.booking.success_comp.qr_after_approval'));
    }

    /** @test */
    public function online_booking_details_have_no_branch_and_no_change_buttons_inside_the_change_window()
    {
        \Modules\VideoCall\Models\ClinicVideoSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            ['change_window_days' => 1, 'is_enabled' => true]
        );
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => now()->addHours(3)->format('Y-m-d'),
            'start_time' => now()->addHours(3)->format('H:00:00'),
            'end_time' => now()->addHours(3)->format('H:20:00'),
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'consultation_type' => 'video_call',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->get('/mobile/booking/appointment-details?appointment_id='.$appointment->id);

        $response->assertStatus(200);
        $response->assertDontSee('فتح في خرائط Google');
        $response->assertDontSee('id="manage-appointment-buttons"', false);
        $response->assertSee('id="change-window-closed"', false);
        $response->assertSee(__('mobile.booking.guidelines_card.online_room_opens'));
        $response->assertSee(__('mobile.home.online_consultation'));
        $response->assertDontSee(__('mobile.booking.appointment_details.scan_kiosk_note'));
        $response->assertSee(__('mobile.backend.booking.paid_transfer'));
        $response->assertSee(__('mobile.booking.details_header_title_online'));
    }

    /** @test */
    public function cancel_sheet_shows_the_clinics_refund_window_and_what_this_booking_gets_back()
    {
        \Modules\Appointment\Models\ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            ['cancellation_refund_days' => 2, 'cancellation_refund_hours' => 0]
        );

        $paid = fn (string $date) => Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $date,
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'payment_method' => 'online_paymob',
            'payment_status' => 'paid',
            'paid_amount' => 360,
        ]);

        // A week away: outside the 2-day window, the money comes back.
        $early = $paid(Carbon::today()->addDays(7)->format('Y-m-d'));
        $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->get('/mobile/booking/appointment-details?appointment_id='.$early->id)
            ->assertOk()
            ->assertSee('حتى يومين قبل الموعد', false)
            ->assertSee('سيُرد لك 360', false)
            ->assertSee('مدفوع إلكترونياً (بطاقة بنكية)', false)
            ->assertDontSee('الدفع عند الوصول (كاش)', false)
            ->assertDontSee('حتى ساعتين قبل موعد الكشف', false);

        // Tomorrow: inside the window, cancelling now refunds nothing.
        $late = $paid(Carbon::tomorrow()->format('Y-m-d'));
        $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->get('/mobile/booking/appointment-details?appointment_id='.$late->id)
            ->assertOk()
            ->assertSee('لن يُرد المبلغ المدفوع', false);

        // The service applies the same rule the sheet shows.
        $service = app(\Modules\Appointment\Services\AppointmentService::class);
        $this->assertTrue($service->patientCancellationIsWithinRefundWindow($early));
        $this->assertFalse($service->patientCancellationIsWithinRefundWindow($late));
    }

    /** @test */
    public function cancelled_booking_tells_the_patient_how_much_was_refunded_and_that_the_bank_may_take_days()
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => Carbon::today()->addDays(3)->format('Y-m-d'),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'cancelled',
            'payment_method' => 'online_paymob',
            'payment_status' => 'refunded',
            'paid_amount' => 400,
        ]);
        $payment = \Modules\Payment\Models\Payment::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient1->id,
            'appointment_id' => $appointment->id,
            'amount' => 400,
            'status' => 'paid',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'transaction_id' => 'TXN-REFUNDED-1',
            'paid_at' => now(),
        ]);
        $payment->forceFill(['status' => 'refunded', 'refunded_amount' => 400])->save();

        $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->get('/mobile/booking/appointment-details?appointment_id='.$appointment->id)
            ->assertOk()
            ->assertSee('تم إلغاء هذا الموعد بنجاح', false)
            ->assertSee('تم استرداد 400 ج.م على نفس وسيلة الدفع', false)
            ->assertSee('عدة أيام عمل حسب البنك', false);
    }

    /** @test */
    public function mobile_reschedule_cancel_screen_renders_with_real_appointment()
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->get('/mobile/booking/reschedule-cancel?appointment_id='.$appointment->id);

        $response->assertStatus(200);
        $response->assertSee($appointment->booking_code);
        $response->assertSee('اختيار موعد جديد');
        $response->assertSee('إلغاء الموعد');
    }

    /** @test */
    public function mobile_my_appointments_screen_renders_with_real_appointments()
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'confirmed',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->get('/mobile/appointments?clinic_id='.$this->clinic->id);

        $response->assertStatus(200);
        $response->assertSee($appointment->booking_code);
        $response->assertSee('عرض التذكرة والباركود');
        $response->assertSee('/mobile/booking/appointment-details');
    }

    /** @test */
    public function upcoming_card_shows_what_the_patient_paid_not_the_list_price()
    {
        $service = $this->service;
        $service->forceFill(['price' => 400])->save();

        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $service->id,
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'confirmed',
            'payment_method' => 'online_paymob',
            'payment_status' => 'paid',
            'paid_amount' => 360,
            'remaining_amount' => 0,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->get('/mobile/appointments?clinic_id='.$this->clinic->id)
            ->assertOk()
            ->assertSee('360 '.__('mobile.common.egp'), false)
            ->assertDontSee('400 '.__('mobile.common.egp'), false);
    }

    /** @test */
    public function ticket_shows_what_is_still_owed_with_a_pay_button_for_online_bookings()
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'rescheduled',
            'payment_method' => 'online_paymob',
            'payment_status' => 'partial_paid',
            'paid_amount' => 350,
            'remaining_amount' => 150,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->get('/mobile/booking/appointment-details?appointment_id='.$appointment->id)
            ->assertOk()
            ->assertSee('مبلغ متبقٍ على الحجز', false)
            ->assertSee('ادفع المتبقي 150 ج.م', false)
            ->assertSee('مدفوع جزئياً - متبقٍ 150 ج.م', false)
            ->assertSee('دفعت 350 ج.م من إجمالي 500 ج.م', false)
            ->assertDontSee('مدفوع إلكترونياً (بطاقة بنكية)', false)
            ->assertDontSee('confirm-attendance-btn', false)
            ->assertSee('id="balance-pay-btn"', false)
            ->assertSee('id="paymob-iframe-modal"', false);

        // A cash booking owes the rest at reception: no online pay button.
        $appointment->update(['payment_method' => 'cash']);
        $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->get('/mobile/booking/appointment-details?appointment_id='.$appointment->id)
            ->assertOk()
            ->assertSee('نقداً في استقبال العيادة', false)
            ->assertDontSee('id="balance-pay-btn"', false);
    }

    /** @test */
    public function patient_sees_the_deposit_and_what_is_left_on_the_ticket_and_home_screen()
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'rescheduled',
            'payment_method' => 'paymob_card',
            'payment_status' => 'partial_paid',
            'paid_amount' => 200,
            'deposit_amount' => 200,
            'remaining_amount' => 200,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->get('/mobile/booking/appointment-details?appointment_id='.$appointment->id)
            ->assertOk()
            ->assertSee('دُفع عربون - متبقٍ 200 ج.م', false)
            ->assertSee('دفعت عربون 200 ج.م من إجمالي 400 ج.م', false);

        $home = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->get("/mobile/home?clinic_id={$this->clinic->id}")
            ->assertOk()
            ->assertSee('id="home-balance-card"', false)
            ->assertSee('دفعت عربون 200 ج.م، والمتبقي 200 ج.م', false);
        // A rescheduled booking still counts as the next appointment.
        $this->assertSame($appointment->id, $home->viewData('upcomingAppointment')['id'] ?? null);

        // Paid in full: the home card goes away.
        $appointment->update(['payment_status' => 'paid', 'paid_amount' => 400, 'remaining_amount' => 0]);
        $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->get("/mobile/home?clinic_id={$this->clinic->id}")
            ->assertOk()
            ->assertDontSee('id="home-balance-card"', false);
    }

    /** @test */
    public function cancelled_appointment_card_has_a_button_to_open_its_details()
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'cancelled',
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->get('/mobile/appointments?clinic_id='.$this->clinic->id)
            ->assertOk()
            ->assertSee('عرض تفاصيل الحجز والاسترداد', false)
            ->assertSee('appointment-details?appointment_id='.$appointment->id, false);
    }

    /** @test */
    public function mobile_my_appointments_screen_renders_empty_state_when_no_appointments()
    {
        $emptyPatient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض جديد بدون مواعيد',
            'phone' => '01099887766',
        ]);

        $response = $this->actingAs($emptyPatient, 'patient')
            ->get('/mobile/appointments?patient_id='.$emptyPatient->id);

        $response->assertStatus(200);
        $response->assertSee('لا توجد مواعيد قادمة');
        $response->assertSee('احجز موعدك الآن');
    }
}
