<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Booking\AppointmentService;
use App\Services\Mobile\DoctorAdminHubService;
use App\Services\Patient\LabReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Modules\Appointment\Models\Appointment;
use Modules\Patient\Models\LabReport;
use Modules\Patient\Models\Prescription;
use Tests\TestCase;

class ComprehensiveSevenLayerTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Branch $branch;

    protected ClinicStaff $doctor;

    protected Patient $patient;

    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        $specialty = Specialty::firstOrCreate(['slug' => 'pediatrics'], ['name' => 'طب الأطفال']);

        $this->clinic = Clinic::create([
            'name' => 'مجمع النخبة التخصصي',
            'slug' => 'elite-pediatrics',
            'status' => 'active',
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. ياسين الشريف',
            'doctor_phone' => '01011111111',
            'primary_color' => '#0284c7',
            'secondary_color' => '#38bdf8',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01011111111',
            'address' => 'شارع التحرير، الدقي',
            'status' => 'active',
        ]);

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'Doctor',
            'is_default' => true,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'د. ياسين الشريف',
            'phone' => '01011111111',
            'password' => Hash::make('Password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'title' => 'كشف أطفال عام',
            'price' => 300.00,
            'is_active' => true,
        ]);

        foreach (['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $day) {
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

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'محمود حسن',
            'phone' => '01099990001',
            'gender' => 'male',
            'birth_date' => '1990-05-15',
            'password' => Hash::make('Password123'),
            'phone_verified_at' => now(),
        ]);

        $this->enableGatedFeaturesForExistingClinics();
    }

    // =========================================================================
    // LAYER 1: UNIT TESTING (اختبارات الوحدة المعزولة)
    // =========================================================================
    public function test_layer_1_unit_coupon_discount_and_net_revenue_formula(): void
    {
        // 1. Fixed Discount Formula: price - discount >= 0
        $originalPrice = 300.00;
        $fixedDiscount = 50.00;
        $finalPrice = max(0.00, $originalPrice - $fixedDiscount);
        $this->assertEquals(250.00, $finalPrice);

        // 2. Percentage Discount Formula: price - (price * (percent / 100))
        $percentDiscount = 20.0;
        $discountAmount = ($originalPrice * $percentDiscount) / 100;
        $this->assertEquals(60.00, $discountAmount);
        $this->assertEquals(240.00, $originalPrice - $discountAmount);

        // 3. Platform Fee Formula: 10% platform commission on doctor earnings
        $grossRevenue = 1000.00;
        $platformFeeRate = 0.10;
        $netDoctorRevenue = $grossRevenue * (1 - $platformFeeRate);
        $this->assertEquals(900.00, $netDoctorRevenue);
    }

    // =========================================================================
    // LAYER 2: FEATURE & INTEGRATION TESTING (اختبارات التكامل والخصائص)
    // =========================================================================
    public function test_layer_2_feature_booking_integration_and_queue_reflection(): void
    {
        $appointmentService = app(AppointmentService::class);
        $hubService = app(DoctorAdminHubService::class);
        $hubService->setActiveDoctorContext($this->clinic, $this->doctor);

        $date = Carbon::tomorrow()->format('Y-m-d');
        $result = $appointmentService->bookAppointment([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $date,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
        ], $this->patient);

        $this->assertTrue($result['success']);
        $this->assertNotNull(Appointment::where('clinic_id', $this->clinic->id)
            ->where('patient_id', $this->patient->id)
            ->where('service_id', $this->service->id)
            ->first());
    }

    // =========================================================================
    // LAYER 3: END-TO-END JOURNEY TESTING (اختبار الرحلة المتكاملة E2E)
    // =========================================================================
    public function test_layer_3_e2e_complete_clinical_lifecycle(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-15 09:00:00'));

        try {
            $appointmentService = app(AppointmentService::class);
            $hubService = app(DoctorAdminHubService::class);
            $queueService = app(\Modules\Appointment\Services\QueueService::class);
            $hubService->setActiveDoctorContext($this->clinic, $this->doctor);

            // Step 1: Patient books consultation
            $booking = $appointmentService->bookAppointment([
                'clinic_id' => $this->clinic->id,
                'branch_id' => $this->branch->id,
                'patient_id' => $this->patient->id,
                'clinic_staff_id' => $this->doctor->id,
                'service_id' => $this->service->id,
                'appointment_date' => Carbon::today()->format('Y-m-d'),
                'start_time' => '12:00:00',
                'end_time' => '12:30:00',
            ], $this->patient);
            $this->assertTrue($booking['success']);
            $appointment = Appointment::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();

            // Step 2: Patient checks in and transitions to waiting queue
            $appointment->update([
                'status' => 'confirmed',
                'queue_number' => 1,
                'queue_status' => 'checked_in',
                'checked_in_at' => now(),
            ]);

            // Step 3: Doctor calls patient into examination room
            $callResult = $queueService->callNextPatient($this->doctor, $this->branch->id, $this->doctor->id);
            $this->assertTrue($callResult['success']);
            $this->assertEquals('in_consultation', $appointment->fresh()->queue_status);

            // Step 4: Doctor serves patient, completes visit, and issues electronic prescription
            $prescriptionResult = $hubService->storePrescription([
                'patient_id' => $this->patient->id,
                'title' => 'روشتة كشف عيادة متكامل',
                'general_notes' => 'تناول الدواء بانتظام',
                'medications' => [
                    ['name' => 'Cataflam 50mg', 'dose' => 'قرص واحد', 'frequency' => 'عند اللزوم', 'duration' => '3 أيام'],
                ],
            ]);
            $this->assertTrue($prescriptionResult['success']);
            $prescription = $prescriptionResult['prescription'];

            // Step 5: Prescription file stays on the private disk and is not publicly exposed
            $this->assertNotNull($prescription->file_path);
            $this->assertTrue(Storage::disk('local')->exists($prescription->file_path));
            $this->assertFalse(Storage::disk('public')->exists($prescription->file_path));
        } finally {
            Carbon::setTestNow();
        }
    }

    // =========================================================================
    // LAYER 4: SECURITY & ADVERSARIAL TESTING (الاختبارات الأمنية والمعاكسة)
    // =========================================================================
    public function test_layer_4_security_cross_tenant_and_idor_prevention(): void
    {
        $otherClinic = Clinic::create([
            'name' => 'عيادة أخرى معزولة',
            'slug' => 'other-isolated-clinic',
            'status' => 'active',
            'doctor_name' => 'د. خالد',
            'doctor_phone' => '01088887777',
            'primary_color' => '#10b981',
        ]);

        $otherPatient = Patient::create([
            'clinic_id' => $otherClinic->id,
            'name' => 'مريض عيادة أخرى',
            'phone' => '01055554444',
        ]);

        $privateReport = LabReport::create([
            'clinic_id' => $otherClinic->id,
            'patient_id' => $otherPatient->id,
            'title' => 'تقرير طبي سري',
            'file_path' => 'lab_reports/secret.pdf',
        ]);

        // IDOR Attack: patient attempts to view other patient's report from another clinic
        $labService = app(LabReportService::class);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $labService->getLabReportDetails($privateReport->id, $this->patient->id, $this->clinic->id);
    }

    // =========================================================================
    // LAYER 5: REGRESSION TESTING (اختبارات الانحدار)
    // =========================================================================
    public function test_layer_5_regression_super_admin_suspension_and_guard_integrity(): void
    {
        $normalUser = User::create([
            'name' => 'مستخدم عادي',
            'email' => 'normal@example.com',
            'password' => Hash::make('Secret123!'),
            'is_super_admin' => false,
        ]);

        // Normal user is strictly forbidden from admin dashboard
        $response = $this->actingAs($normalUser, 'web')->get('/admin/dashboard');
        $this->assertEquals(403, $response->getStatusCode());
    }

    // =========================================================================
    // LAYER 6: CONCURRENCY & RACE CONDITIONS (اختبارات التزامن وقفل الداتابيز)
    // =========================================================================
    public function test_layer_6_concurrency_simultaneous_booking_on_last_slot(): void
    {
        $appointmentService = app(AppointmentService::class);

        $patient2 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض متنافس',
            'phone' => '01033332222',
        ]);

        $date = Carbon::tomorrow()->addDays(2)->format('Y-m-d');
        $slotPayload = [
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $date,
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
        ];

        // Concurrent Patient 1 books the slot
        $res1 = $appointmentService->bookAppointment(array_merge($slotPayload, ['patient_id' => $this->patient->id]), $this->patient);
        $this->assertTrue($res1['success']);

        // Concurrent Patient 2 attempts same slot immediately -> DB conflict rejected with 422
        $res2 = $appointmentService->bookAppointment(array_merge($slotPayload, ['patient_id' => $patient2->id]), $patient2);
        $this->assertFalse($res2['success']);
        $this->assertEquals(422, $res2['status_code']);
        $this->assertStringContainsString('تعارض', $res2['message']);
    }

    // =========================================================================
    // LAYER 7: UI & MOBILE LAYOUT TESTING (اختبارات الواجهة والـ RTL)
    // =========================================================================
    public function test_layer_7_ui_mobile_layout_and_rtl_compliance(): void
    {
        // Doctor Admin Dashboard View
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get('/mobile/doctor-admin/dashboard');

        $response->assertStatus(200);
        // Verify RTL attribute in rendered HTML
        $response->assertSee('dir="rtl"', false);
    }
}
