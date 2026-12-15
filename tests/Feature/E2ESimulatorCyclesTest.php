<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\Payment;
use App\Models\Service;
use App\Services\Auth\UnifiedAuthService;
use Database\Seeders\MoSaberE2ESeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class E2ESimulatorCyclesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Run tenant migrations for in-memory sqlite testing
        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);

        // Seed initial data (Clinics, Doctor accounts, Mo Saber profile)
        $this->seed(MoSaberE2ESeeder::class);

        $this->enableGatedFeaturesForExistingClinics();
    }

    /**
     * CYCLE 1: Test Mo Saber Login, Multi-Clinic Workspace Switching, Booking, and Payment.
     */
    public function test_cycle_1_mo_saber_full_journey(): void
    {
        // 1. Verify Mo Saber exists in database with credentials
        $globalMoSaber = PatientGlobalProfile::where('phone', '01099248764')->first();
        $this->assertNotNull($globalMoSaber, 'Mo Saber global profile must exist in DB');
        $this->assertTrue(Hash::check('mosaber305', $globalMoSaber->password), 'Password hash must match mosaber305');

        // 2. Perform Login via UnifiedAuthService
        $authService = app(UnifiedAuthService::class);
        $loginResult = $authService->patientLogin('01099248764', 'mosaber305');

        $this->assertTrue($loginResult['success'], 'Login must succeed for 01099248764');
        $this->assertEquals(200, $loginResult['status_code']);
        $this->assertNotEmpty($loginResult['token'], 'Auth token must be issued');

        $token = $loginResult['token'];
        $moSaberPatient = $loginResult['user'];

        // 3. Verify Patient Workspaces (Mo Saber starts having 2 doctors/clinics)
        $workspacesResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/workspace/my-clinics');

        $workspacesResponse->assertStatus(200);
        $workspacesData = $workspacesResponse->json('data');
        $this->assertCount(2, $workspacesData, 'Mo Saber must be linked to 2 distinct clinic workspaces');

        $doctorNames = collect($workspacesData)->pluck('doctor_name')->toArray();
        $this->assertContains('د. سارة أحمد حسن', $doctorNames, 'Must contain Clinic 1 Doctor (Dr. Sara)');
        $this->assertContains('د. طارق محمود المنشاوي', $doctorNames, 'Must contain Clinic 2 Doctor (Dr. Tarek)');

        // 4. Test Switching between Doctors: Switch to Clinic 2 (Dr. Tarek Dental)
        $clinic2 = Clinic::on('central')->where('slug', 'nokhba-dental')->first();
        $this->assertNotNull($clinic2);

        $switchResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/workspace/switch', [
                'clinic_id' => $clinic2->id,
            ]);

        $switchResponse->assertStatus(200);
        $switchData = $switchResponse->json();
        $this->assertTrue($switchData['success']);
        $this->assertEquals($clinic2->id, $switchData['clinic']['id']);
        $clinic2Token = $token;

        // 5. Query Services & Available Days for Clinic 2 dynamically from DB
        $service = Service::where('clinic_id', $clinic2->id)->first();
        $this->assertNotNull($service, 'Clinic 2 must have an active service');
        $this->assertEquals(350.00, (float) $service->price);

        $branch = Branch::where('clinic_id', $clinic2->id)->first();
        $this->assertNotNull($branch, 'Clinic 2 must have an active branch');

        // Query available booking slots for tomorrow
        $bookingDate = Carbon::tomorrow()->format('Y-m-d');
        $slotsResponse = $this->withHeader('Authorization', "Bearer {$clinic2Token}")
            ->withHeader('X-Clinic-ID', (string) $clinic2->id)
            ->getJson("/mobile/booking/slots?date={$bookingDate}&service_id={$service->id}&branch_id={$branch->id}");

        $slotsResponse->assertStatus(200);
        $slotsData = $slotsResponse->json();
        $this->assertEquals('success', $slotsData['status']);

        // 6. Complete Booking for Mo Saber in Clinic 2
        $selectedTime = '11:00 ص';
        $bookingResponse = $this->withHeader('Authorization', "Bearer {$clinic2Token}")
            ->withHeader('X-Clinic-ID', (string) $clinic2->id)
            ->postJson('/mobile/booking', [
                'clinic_id' => (string) $clinic2->id,
                'branch_id' => (string) $branch->id,
                'service_id' => (string) $service->id,
                'patient_name' => 'محمد صابر',
                'patient_phone' => '01099248764',
                'appointment_date' => $bookingDate,
                'appointment_time' => $selectedTime,
                'notes' => 'حجز تجريبي للمريض محمد صابر',
            ]);

        $this->assertSame(201, $bookingResponse->status(), $bookingResponse->getContent());
        $this->assertEquals('success', $bookingResponse->json('status'));

        $appointmentId = $bookingResponse->json('data.appointment_id');
        $this->assertNotNull($appointmentId, 'Appointment ID must be returned');

        // 7. Verify Appointment persisted in MySQL
        $appointment = Appointment::find($appointmentId);
        $this->assertNotNull($appointment, 'Appointment must be stored in database');
        $this->assertEquals($clinic2->id, $appointment->clinic_id);
        $this->assertEquals($bookingDate, Carbon::parse($appointment->appointment_date)->format('Y-m-d'));

        // 8. Verify Queue Tracker & Appointment Details Screens render clean headers
        $queueView = $this->withHeader('Authorization', "Bearer {$clinic2Token}")
            ->get("/mobile/booking/queue-tracker?appointment_id={$appointment->id}");
        $queueView->assertStatus(200);
        $queueHtml = $queueView->getContent();
        $this->assertStringNotContainsString('id="theme-toggle-btn"', $queueHtml);
        $this->assertStringNotContainsString('id="lang-switcher-btn"', $queueHtml);

        $detailsView = $this->withHeader('Authorization', "Bearer {$clinic2Token}")
            ->get("/mobile/booking/appointment-details?appointment_id={$appointment->id}");
        $detailsView->assertStatus(200);
        $detailsHtml = $detailsView->getContent();
        $this->assertStringNotContainsString('id="theme-toggle-btn"', $detailsHtml);
        $this->assertStringNotContainsString('id="lang-switcher-btn"', $detailsHtml);
    }

    /**
     * CYCLE 2: Test New Patient Registration, Adding a New Doctor via QR, and Booking.
     */
    public function test_cycle_2_new_user_registration_and_doctor_addition(): void
    {
        $newPhone = '01055'.rand(100000, 999999);
        $newPassword = 'NewUserSecurePass123!';

        // 1. Check Phone (New patient identification)
        $checkResponse = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => $newPhone,
        ]);

        $checkResponse->assertStatus(200);
        $this->assertTrue($checkResponse->json('success'));
        $this->assertEquals('unknown', $checkResponse->json('user_type'));
        $this->assertTrue($checkResponse->json('requires_authentication'), 'Phone lookup must stay privacy-preserving');

        // 2. Register Step 1 (Demographics & Password)
        $step1Response = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'phone' => $newPhone,
            'name' => 'أحمد مصطفى كامل',
            'gender' => 'male',
            'birth_date' => '1998-04-20',
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
            'terms_accepted' => true,
        ]);

        $step1Response->assertStatus(200);
        $this->assertTrue($step1Response->json('success'));
        $otpCode = $step1Response->json('otp_debug_code');
        $this->assertNotEmpty($otpCode, 'Must receive debug OTP in testing');

        // 3. Register Step 2 (Verify OTP, auto creates Global Profile and logs in)
        $step2Response = $this->postJson('/api/v1/auth/patient-register-step2', [
            'phone' => $newPhone,
            'otp_code' => $otpCode,
        ]);

        $step2Response->assertStatus(200);
        $this->assertTrue($step2Response->json('success'));
        $newPatientToken = $step2Response->json('token');
        $this->assertNotEmpty($newPatientToken, 'Must receive auth token for new user');

        // Verify patient global profile created in DB
        $newGlobalProfile = PatientGlobalProfile::where('phone', $newPhone)->first();
        $this->assertNotNull($newGlobalProfile, 'New global profile must exist in MySQL');
        $this->assertEquals('أحمد مصطفى كامل', $newGlobalProfile->name);

        // 4. Add a New Doctor: Doctor 3 (عيادة الشريف للعيون, Code: SHERIF03)
        $clinic3 = Clinic::on('central')->where('workspace_short_code', 'SHERIF03')->first();
        $this->assertNotNull($clinic3, 'Doctor 3 (Sherif) must exist in DB');

        // Resolve Doctor QR / Code
        $resolveResponse = $this->postJson('/api/v1/workspace/resolve', [
            'code' => 'SHERIF03',
        ]);

        $resolveResponse->assertStatus(200);
        $this->assertTrue($resolveResponse->json('success'));
        $resolvedClinic = $resolveResponse->json('clinic');
        $this->assertEquals('د. كريم سامي الشريف', $resolvedClinic['doctor_name']);
        $this->assertEquals('عيادة الشريف للعيون', $resolvedClinic['name']);

        // Join Doctor 3's Workspace Clinic via official API
        $joinResponse = $this->withHeader('Authorization', "Bearer {$newPatientToken}")
            ->postJson('/api/v1/auth/workspace/join', [
                'short_code' => 'SHERIF03',
            ]);

        $joinResponse->assertStatus(200);
        $this->assertTrue($joinResponse->json('success'));

        // 5. Complete Booking with New Doctor (Dr. Karim Sherif)
        $branch3 = Branch::where('clinic_id', $clinic3->id)->first();
        $service3 = Service::where('clinic_id', $clinic3->id)->first();
        $this->assertNotNull($branch3);
        $this->assertNotNull($service3);

        $bookingDate = Carbon::tomorrow()->addDay()->format('Y-m-d');
        $newBookingResponse = $this->withHeader('Authorization', "Bearer {$newPatientToken}")
            ->withHeader('X-Clinic-ID', (string) $clinic3->id)
            ->postJson('/mobile/booking', [
                'clinic_id' => (string) $clinic3->id,
                'branch_id' => (string) $branch3->id,
                'service_id' => (string) $service3->id,
                'patient_name' => 'أحمد مصطفى كامل',
                'patient_phone' => $newPhone,
                'appointment_date' => $bookingDate,
                'appointment_time' => '02:30 م',
                'notes' => 'كشف عيون للمريض الجديد أحمد مصطفى',
            ]);

        $this->assertSame(201, $newBookingResponse->status(), $newBookingResponse->getContent());
        $this->assertEquals('success', $newBookingResponse->json('status'));

        $newAppointmentId = $newBookingResponse->json('data.appointment_id');
        $this->assertNotNull($newAppointmentId);

        // Verify MySQL database record
        $savedAppointment = Appointment::find($newAppointmentId);
        $this->assertNotNull($savedAppointment);
        $this->assertEquals($clinic3->id, $savedAppointment->clinic_id);
    }
}
