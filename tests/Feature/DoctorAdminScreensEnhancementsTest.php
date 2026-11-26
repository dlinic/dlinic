<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\DoctorAward;
use App\Models\DoctorCertificate;
use App\Models\DoctorPayoutRequest;
use App\Models\Patient;
use App\Services\Booking\AppointmentService;
use App\Services\Mobile\BookingService;
use App\Services\Mobile\DoctorAdminHubService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorAdminScreensEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Branch $branch;

    protected ClinicStaff $doctor;

    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Patient/database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Clinic/database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Appointment/database/migrations/tenant']);

        $this->clinic = Clinic::factory()->create([
            'status' => 'active',
            'app_type' => 'workspace',
            'name' => 'عيادة النخبة التخصصية',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'address' => 'شارع التحرير، الدقي، الجيزة',
            'status' => 'active',
        ]);

        $this->doctor = ClinicStaff::factory()->create([
            'clinic_id' => $this->clinic->id,
            'name' => 'د. حازم القاضي',
            'title' => 'استشاري أول',
            'specialty' => 'أمراض الباطنة والسكري',
            'staff_type' => 'doctor',
            'is_active' => true,
            'experience_years' => 15,
            'bio' => 'طبيب متخصص في أمراض السكري والغدد الصماء حاصل على الزمالة البريطانية.',
            'featured_certificate' => 'الزمالة البريطانية للأطباء MRCP',
            'memberships' => 'الجمعية المصرية للغدد الصماء والسكري (EASD), الجمعية الأمريكية للسكري (ADA)',
        ]);
        $this->doctor->branches()->sync([$this->branch->id]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سامي عبد الرحمن',
            'phone' => '01099887766',
            'phone_verified_at' => now(),
            'notes' => [
                'allergies' => ['سلفا'],
                'chronic_diseases' => ['سكري نوع ثاني'],
                'blood_group' => 'A+',
            ],
        ]);

        session([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ]);
    }

    // =========================================================================
    // 1. Doctor Certificates & Credentials Manager Tests
    // =========================================================================

    /**
     * Test doctor can view certificates manager screen.
     */
    public function test_doctor_can_view_certificates_manager_screen(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get(route('mobile.doctor-admin.doctor-certificates'));

        $response->assertOk();
        $response->assertSee('الشهادات والاعتمادات الطبية');
        $response->assertSee('د. حازم القاضي');
        $response->assertSee('MRCP');
    }

    /**
     * Test doctor can update professional credentials, bio, and memberships.
     */
    public function test_doctor_can_update_credentials_and_memberships(): void
    {
        $payload = [
            'title' => 'أستاذ واستشاري الغدد الصماء',
            'specialty' => 'الغدد الصماء والتمثيل الغذائي',
            'experience_years' => 18,
            'bio' => 'خبرة أكثر من 18 عاماً في علاج مضاعفات السكري واضطرابات الغدة الدرقية.',
            'featured_certificate' => 'الدكتوراه في أمراض الباطنة والغدد',
            'memberships' => "الجمعية الأوروبية لدراسة السكري (EASD)\nالجمعية الأمريكية للغدد الصماء (AACE)",
        ];

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.doctor-certificates.credentials'), $payload);

        $response->assertRedirect(route('mobile.doctor-admin.doctor-certificates'));

        $this->doctor->refresh();
        $this->assertEquals('أستاذ واستشاري الغدد الصماء', $this->doctor->title);
        $this->assertEquals(18, $this->doctor->experience_years);
        $this->assertStringContainsString('EASD', (string) $this->doctor->memberships);
    }

    /**
     * Test doctor can add and delete academic certificate and medical award.
     */
    public function test_doctor_can_add_and_delete_certificates_and_awards(): void
    {
        // 1. Add certificate
        $certPayload = [
            'name' => 'الزمالة البريطانية لأطباء الباطنة MRCP',
            'institution' => 'الكلية الملكية للأطباء - لندن',
            'year' => 2014,
        ];

        $certResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.doctor-certificates.store'), $certPayload);

        $certResponse->assertRedirect(route('mobile.doctor-admin.doctor-certificates'));
        $cert = DoctorCertificate::where('clinic_staff_id', $this->doctor->id)->first();
        $this->assertNotNull($cert);
        $this->assertEquals('الزمالة البريطانية لأطباء الباطنة MRCP', $cert->name);

        // 2. Add award
        $awardPayload = [
            'title' => 'جائزة التميز الطبي في أبحاث السكري',
            'organization' => 'مؤتمر الجمعية المصرية للسكري',
            'year' => 2022,
        ];

        $awardResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.doctor-awards.store'), $awardPayload);

        $awardResponse->assertRedirect(route('mobile.doctor-admin.doctor-certificates'));
        $award = DoctorAward::where('clinic_staff_id', $this->doctor->id)->first();
        $this->assertNotNull($award);
        $this->assertEquals('جائزة التميز الطبي في أبحاث السكري', $award->title);

        // 3. Patient doctor-certificates screen renders the added certificate and award
        $patientViewResponse = $this->actingAs($this->patient, 'patient')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get(route('mobile.booking.doctor-certificates'));

        $patientViewResponse->assertOk();
        $patientViewResponse->assertSee('الزمالة البريطانية لأطباء الباطنة MRCP');
        $patientViewResponse->assertSee('جائزة التميز الطبي في أبحاث السكري');

        // 4. Delete certificate and award
        $delCertResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->delete(route('mobile.doctor-admin.doctor-certificates.destroy', $cert->id));

        $delCertResponse->assertRedirect(route('mobile.doctor-admin.doctor-certificates'));
        $this->assertDatabaseMissing('doctor_certificates', ['id' => $cert->id]);

        $delAwardResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->delete(route('mobile.doctor-admin.doctor-awards.destroy', $award->id));

        $delAwardResponse->assertRedirect(route('mobile.doctor-admin.doctor-certificates'));
        $this->assertDatabaseMissing('doctor_awards', ['id' => $award->id]);
    }

    // =========================================================================
    // 2. Vacation Mode & Booking Interception Tests
    // =========================================================================

    /**
     * Test doctor vacation mode blocks booking engine.
     */
    public function test_vacation_mode_blocks_booking_engine_and_slots(): void
    {
        // 1. Enable vacation mode via doctor settings
        $settingsPayload = [
            'booking_mode' => 'slots',
            'slot_duration' => 20,
            'consultation_fee' => 300,
            'vacation_mode' => 1,
            'vacation_message' => 'الطبيب في إجازة لحضور مؤتمر طبي دولي حتى نهاية الأسبوع.',
        ];

        $updateResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.settings.update'), $settingsPayload);

        $updateResponse->assertRedirect(route('mobile.doctor-admin.settings'));

        // 2. Check BookingService detects vacation mode
        $bookingService = app(BookingService::class);
        $vacationStatus = $bookingService->isDoctorOnVacation($this->clinic->id, $this->doctor->id);
        $this->assertTrue($vacationStatus['is_on_vacation']);
        $this->assertStringContainsString('مؤتمر طبي دولي', $vacationStatus['message']);

        // 3. Upcoming dates show vacation status
        $upcomingDates = $bookingService->getUpcomingDates(7, $this->branch->id, $this->doctor->id);
        $this->assertNotEmpty($upcomingDates);
        $this->assertFalse($upcomingDates[0]['is_working_day']);
        $this->assertFalse($upcomingDates[0]['is_available']);
        $this->assertStringContainsString('مؤتمر طبي دولي', $upcomingDates[0]['status_text']);

        // 4. Slots return empty array in vacation mode
        $slots = $bookingService->getTimeSlots(Carbon::tomorrow()->toDateString(), $this->branch->id, $this->doctor->id);
        $this->assertEquals('vacation', $slots['booking_mode'] ?? null);
        $this->assertTrue($slots['vacation_mode'] ?? false);
        $this->assertEmpty($slots['morning'] ?? []);
        $this->assertEmpty($slots['evening'] ?? []);

        // 5. Direct appointment booking fails with 422 error
        $appointmentService = app(AppointmentService::class);
        $result = $appointmentService->bookAppointment([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:20:00',
        ], $this->patient);

        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status_code']);
        $this->assertStringContainsString('مؤتمر طبي دولي', $result['message']);

        // 6. Disable vacation mode and verify booking is allowed again
        $settingsPayload['vacation_mode'] = 0;
        $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.settings.update'), $settingsPayload);

        $vacationStatusAfter = $bookingService->isDoctorOnVacation($this->clinic->id, $this->doctor->id);
        $this->assertFalse($vacationStatusAfter['is_on_vacation']);
    }

    // =========================================================================
    // 3. Patient Diet & Care Instructions Manager Tests
    // =========================================================================

    /**
     * Test doctor can write diet and care instructions saved to patient medical record.
     */
    public function test_doctor_can_write_diet_and_care_instructions_for_patient(): void
    {
        $service = \App\Models\Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'title' => 'استشارة ومتابعة',
            'price' => 0,
            'is_active' => true,
        ]);
        \App\Models\Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'service_id' => $service->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => today()->toDateString(),
            'start_time' => now()->format('H:i:s'),
            'end_time' => now()->addMinutes(30)->format('H:i:s'),
            'status' => 'confirmed',
        ]);

        // 1. Doctor views diet instructions screen for patient
        $viewResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get(route('mobile.doctor-admin.patients.diet-instructions', $this->patient->id));

        $viewResponse->assertOk();
        $viewResponse->assertSee('التعليمات الغذائية والطبية');
        $viewResponse->assertSee('سامي عبد الرحمن');

        // 2. Doctor prescribes custom diabetes dietary instruction
        $instructionPayload = [
            'category' => 'حمية غذائية لمرضى السكري',
            'title' => 'نظام غذائي منخفض المؤشر السكري وتقليل النشويات',
            'summary' => 'تجنب المشروبات الغازية والعصائر المحلاة، والاعتماد على الخضروات الورقية والبروتين الخالي من الدهون.',
            'tips' => "شرب 2.5 لتر ماء يومياً\nتناول وجبات صغيرة كل 3 ساعات\nالمشي 30 دقيقة بعد الوجبة الرئيسية",
            'color' => 'emerald',
            'icon' => 'nutrition',
        ];

        $storeResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.patients.diet-instructions.store', $this->patient->id), $instructionPayload);

        $storeResponse->assertRedirect(route('mobile.doctor-admin.patients.diet-instructions', $this->patient->id));

        // 3. Verify saved inside patient notes / medical record
        $this->patient->refresh();
        $notes = (array) $this->patient->notes;
        $this->assertNotEmpty($notes['care_instructions'] ?? []);
        $firstInstruction = $notes['care_instructions'][0];
        $this->assertEquals('نظام غذائي منخفض المؤشر السكري وتقليل النشويات', $firstInstruction['title']);
        $this->assertEquals(3, count($firstInstruction['tips']));

        // 4. Patient profile diet-instructions screen dynamically renders this instruction
        app('auth')->forgetGuards();
        $patientDietResponse = $this->actingAs($this->patient, 'patient')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get(route('mobile.profile.diet-instructions'));

        $patientDietResponse->assertOk();
        $patientDietResponse->assertSee('نظام غذائي منخفض المؤشر السكري');
        $patientDietResponse->assertSee('شرب 2.5 لتر ماء يومياً');

        // 5. Doctor can delete the instruction
        app('auth')->forgetGuards();
        $instructionId = $firstInstruction['id'];
        $delResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->delete(route('mobile.doctor-admin.patients.diet-instructions.destroy', [
                'id' => $this->patient->id,
                'instructionId' => $instructionId,
            ]));

        $delResponse->assertRedirect(route('mobile.doctor-admin.patients.diet-instructions', $this->patient->id));
        $this->patient->refresh();
        $notesAfter = (array) $this->patient->notes;
        $this->assertEmpty($notesAfter['care_instructions'] ?? []);
    }

    // =========================================================================
    // 4. Doctor Earnings Settlement & Payout Requests Tests
    // =========================================================================

    /**
     * Test doctor can view wallet balance and manage payout withdrawal requests.
     */
    public function test_doctor_can_view_wallet_and_manage_payout_requests(): void
    {
        // 1. Configure clinic payment methods and electronic payments in appointments
        $hubService = app(DoctorAdminHubService::class);
        $hubService->saveClinicPaymentMethods([
            'card_enabled' => true,
            'vodafone_cash_enabled' => true,
            'instapay_enabled' => true,
            'cash_on_arrival_enabled' => true,
            'payout_bank_name' => 'البنك الأهلي المصري',
            'payout_account_holder' => 'د. حازم القاضي',
            'payout_iban' => 'EG1234567890123456789012345',
            'payout_wallet_phone' => '01012345678',
            'payout_instapay_ipa' => 'hazem@instapay',
        ]);

        // Create completed appointments with electronic payment
        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => Carbon::yesterday()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'card',
            'paid_amount' => 1000.00,
        ]);

        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => Carbon::yesterday()->toDateString(),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'vodafone_cash',
            'paid_amount' => 500.00,
        ]);

        // 2. Doctor views payment-methods screen
        $viewResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get(route('mobile.doctor-admin.payment-methods'));

        $viewResponse->assertOk();
        $viewResponse->assertSee('محفظة المستحقات الإلكترونية');
        $viewResponse->assertSee('طلب سحب أرباح');
        $viewResponse->assertSee('البنك الأهلي المصري');

        // 3. Test validation: cannot request below 50 or above available balance
        $invalidSmall = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.payout-requests.store'), [
                'amount' => 20,
                'payout_method' => 'bank_transfer',
            ]);

        $invalidSmall->assertSessionHasErrors(['amount']);

        $invalidHigh = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.payout-requests.store'), [
                'amount' => 50000,
                'payout_method' => 'bank_transfer',
            ]);

        $invalidHigh->assertRedirect();
        $this->assertEquals(0, DoctorPayoutRequest::count());

        // 4. Submit valid payout request via bank transfer
        $validPayload = [
            'amount' => 500,
            'payout_method' => 'bank_transfer',
            'doctor_note' => 'تحويل الدفعة الأولى من مستحقات كشوفات الأسبوع',
        ];

        $storePayout = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.payout-requests.store'), $validPayload);

        $storePayout->assertRedirect(route('mobile.doctor-admin.payment-methods'));

        $payoutReq = DoctorPayoutRequest::where('clinic_id', $this->clinic->id)->first();
        $this->assertNotNull($payoutReq);
        $this->assertEquals(500, (float) $payoutReq->requested_amount);
        $this->assertEquals('pending', $payoutReq->status);
        $this->assertEquals('bank_transfer', $payoutReq->payout_method);
        $this->assertEquals('البنك الأهلي المصري', $payoutReq->account_details['bank_name'] ?? null);

        // 5. Doctor cancels the pending payout request
        $cancelResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.payout-requests.cancel', $payoutReq->id));

        $cancelResponse->assertRedirect(route('mobile.doctor-admin.payment-methods'));

        $payoutReq->refresh();
        $this->assertEquals('cancelled', $payoutReq->status);
    }
}
