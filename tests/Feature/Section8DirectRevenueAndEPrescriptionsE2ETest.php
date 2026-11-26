<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\MedicationRefillRequest;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Section8DirectRevenueAndEPrescriptionsE2ETest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;

    protected Clinic $clinicB;

    protected User $doctorUserA;

    protected User $doctorUserB;

    protected ClinicStaff $doctorStaffA;

    protected ClinicStaff $doctorStaffB;

    protected Patient $patientA;

    protected Patient $patientB;

    protected Branch $branchA;

    protected Service $serviceA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Patient/database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Clinic/database/migrations/tenant']);

        // 1. Create Clinic A & B
        $this->clinicA = Clinic::factory()->create([
            'name' => 'عيادة الشفاء التخصصية',
        ]);

        $this->clinicB = Clinic::factory()->create([
            'name' => 'عيادة النور',
        ]);

        // 2. Doctor Staff for Clinic A
        $this->doctorUserA = User::factory()->create([
            'name' => 'د. حسام الألفي',
            'phone' => '01011112222',
        ]);

        $doctorRoleA = Role::firstOrCreate(
            ['clinic_id' => $this->clinicA->id, 'name' => 'طبيب معالج'],
            ['is_default' => true]
        );

        $this->branchA = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'الفرع الرئيسي',
            'address' => 'شارع التحرير، الدقي، الجيزة',
            'phone' => '0233445566',
            'is_active' => true,
        ]);

        $this->doctorStaffA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $doctorRoleA->id,
            'name' => 'د. حسام الألفي',
            'email' => 'dr.hossam@alshifa.test',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        // 3. Doctor Staff for Clinic B
        $this->doctorUserB = User::factory()->create([
            'name' => 'د. كريم عبد الله',
            'phone' => '01033334444',
        ]);

        $doctorRoleB = Role::firstOrCreate(
            ['clinic_id' => $this->clinicB->id, 'name' => 'طبيب معالج'],
            ['is_default' => true]
        );

        $branchB = Branch::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'فرع النور',
            'address' => 'شارع عباس العقاد، مدينة نصر، القاهرة',
            'phone' => '0222778899',
            'is_active' => true,
        ]);

        $this->doctorStaffB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'branch_id' => $branchB->id,
            'role_id' => $doctorRoleB->id,
            'name' => 'د. كريم عبد الله',
            'email' => 'dr.kareem@elnoor.test',
            'phone' => '01033334444',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        // 4. Patients
        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'أحمد سمير الشريف',
            'phone' => '01122334455',
            'gender' => 'male',
            'is_active' => true,
        ]);

        $this->patientB = Patient::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'محمود عثمان',
            'phone' => '01233445566',
            'gender' => 'male',
            'is_active' => true,
        ]);

        // 5. Service

        $this->serviceA = Service::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'title' => 'استشارة طبية تخصصية',
            'price' => 500.00,
            'is_active' => true,
        ]);
    }

    /**
     * Test 1: Direct revenue analytics accurately computes electronic vs cash revenues without escrow.
     */
    public function test_doctor_finance_overview_computes_direct_electronic_and_cash_revenues_accurately(): void
    {
        // 1 Electronic Payment (500 EGP)
        Payment::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'amount' => 500.00,
            'currency' => 'EGP',
            'status' => 'paid',
            'payment_method' => 'card',
        ]);

        // 1 Cash Payment (300 EGP)
        Payment::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'amount' => 300.00,
            'currency' => 'EGP',
            'status' => 'paid',
            'payment_method' => 'cash',
        ]);

        // 1 Refunded Electronic Payment (100 EGP)
        Payment::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'amount' => 100.00,
            'currency' => 'EGP',
            'status' => 'refunded',
            'payment_method' => 'card',
            'refunded_amount' => 100.00,
        ]);

        $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
        $data = $hubService->getElectronicBalanceData($this->clinicA->id);

        $this->assertEquals('direct_merchant', $data['settlement_mode']);
        $this->assertStringContainsString('تدخل مباشرة في حساب Paymob', $data['settlement_notice']);
        $this->assertEquals(500.00, $data['total_electronic_revenue']);
        $this->assertEquals(300.00, $data['total_cash_revenue']);
        $this->assertEquals(800.00, $data['total_direct_revenue']);
        $this->assertEquals(700.00, $data['net_direct_revenue']); // 800 - 100 refund
    }

    /**
     * Test 2: Direct merchant settlement model metadata is returned in payment methods.
     */
    public function test_doctor_finance_overview_reflects_direct_merchant_settlement_model(): void
    {
        $this->actingAs($this->doctorStaffA, 'staff');
        session(['active_clinic_id' => $this->clinicA->id]);

        $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
        $result = $hubService->getClinicPaymentMethodsData();

        $this->assertArrayHasKey('balance', $result);
        $this->assertEquals('direct_merchant', $result['balance']['settlement_mode']);
        $this->assertNotEmpty($result['balance']['settlement_notice']);
    }

    /**
     * Doctors cannot provision, activate, or overwrite their Paymob credentials.
     */
    public function test_doctor_cannot_update_doctor_scoped_gateway_credentials(): void
    {
        $this->actingAs($this->doctorStaffA, 'staff');
        session(['active_clinic_id' => $this->clinicA->id]);

        $response = $this->post(route('mobile.doctor-admin.payment-methods.save'), [
            'card_enabled' => 1,
            'cash_on_arrival_enabled' => 1,
            'gateway_active' => 1,
            'gateway_api_key' => 'untrusted-secret',
            'gateway_integration_card' => '4289101',
        ]);

        $response->assertSessionHasErrors([
            'gateway_active',
            'gateway_api_key',
            'gateway_integration_card',
        ]);
        $this->assertDatabaseMissing('clinic_payment_gateways', [
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorStaffA->id,
        ]);

        $page = $this->get(route('mobile.doctor-admin.payment-methods'));
        $page->assertOk()
            ->assertDontSee('name="gateway_api_key"', false)
            ->assertDontSee('untrusted-secret', false);
    }

    /**
     * Test 4: Doctor can issue e-prescription with medication items and refill limits.
     */
    public function test_doctor_can_issue_e_prescription_with_medications_and_refill_limits(): void
    {
        $this->actingAs($this->doctorStaffA, 'staff');
        session(['active_clinic_id' => $this->clinicA->id]);

        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'service_id' => $this->serviceA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorStaffA->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status' => 'confirmed',
        ]);

        $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
        $result = $hubService->storePrescription([
            'patient_id' => $this->patientA->id,
            'title' => 'علاج ارتفاع ضغط الدم وتنظيم ضربات القلب',
            'date' => now()->format('Y-m-d'),
            'is_refillable' => 1,
            'refills_allowed' => 3,
            'notes' => 'كونكور 5 مجم قرص صباحاً، وأملوديبين 5 مجم قرص مساءً بعد الأكل مع تقليل الملح.',
        ]);

        $this->assertTrue($result['success']);
        $this->assertDatabaseHas('prescriptions', [
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'is_refillable' => 1,
            'refills_allowed' => 3,
            'refills_used' => 0,
        ]);
    }

    /**
     * Test 5: Patient can view their prescriptions with refill badges and details.
     */
    public function test_patient_can_view_prescriptions_with_dosage_and_refill_badge(): void
    {
        $rx = Prescription::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'doctor_id' => $this->doctorStaffA->id,
            'title' => 'علاج السكري والضغط',
            'prescription_date' => now(),
            'file_path' => 'prescriptions/rx_test_1.pdf',
            'file_name' => 'rx_test_1.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'notes' => 'ميتفورمين 500 مجم بعد الغداء',
            'is_refillable' => true,
            'refills_allowed' => 4,
            'refills_used' => 1,
        ]);

        $this->actingAs($this->patientA, 'patient');

        $response = $this->get(route('mobile.profile.prescriptions'));
        $response->assertOk();
        $response->assertSee('علاج السكري والضغط');
    }

    /**
     * Test 6: Patient can submit a valid medication refill request.
     */
    public function test_patient_can_submit_valid_medication_refill_request(): void
    {
        $rx = Prescription::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'doctor_id' => $this->doctorStaffA->id,
            'title' => 'علاج الحساسية المزمنة',
            'prescription_date' => now(),
            'file_path' => 'prescriptions/rx_test_2.pdf',
            'file_name' => 'rx_test_2.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'is_refillable' => true,
            'refills_allowed' => 3,
            'refills_used' => 0,
        ]);

        $this->actingAs($this->patientA, 'patient');

        $response = $this->post(route('mobile.profile.refill-request.store'), [
            'medications' => [$rx->id],
            'delivery_method' => 'pickup',
            'patient_note' => 'العلاج أوشك على الانتهاء وأرغب في استلامه من فرع العيادة.',
        ]);

        $response->assertRedirect(route('mobile.profile.prescriptions'));

        $this->assertDatabaseHas('medication_refill_requests', [
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'prescription_id' => $rx->id,
            'delivery_method' => 'pickup',
            'status' => 'pending',
        ]);
    }

    /**
     * Test 7: Patient cannot submit duplicate refill request while one is pending.
     */
    public function test_patient_cannot_submit_duplicate_refill_while_request_is_pending(): void
    {
        $rx = Prescription::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'doctor_id' => $this->doctorStaffA->id,
            'title' => 'علاج الربو الشعبي',
            'prescription_date' => now(),
            'file_path' => 'prescriptions/rx_test_3.pdf',
            'file_name' => 'rx_test_3.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'is_refillable' => true,
            'refills_allowed' => 3,
            'refills_used' => 0,
        ]);

        MedicationRefillRequest::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'prescription_id' => $rx->id,
            'delivery_method' => 'pickup',
            'status' => 'pending',
        ]);

        $this->actingAs($this->patientA, 'patient');

        $response = $this->postJson(route('mobile.profile.refill-request.store'), [
            'medications' => [$rx->id],
            'delivery_method' => 'pickup',
        ]);

        $response->assertStatus(409);
    }

    /**
     * Test 8: Patient cannot submit refill request when quota is exhausted.
     */
    public function test_patient_cannot_submit_refill_when_quota_exhausted(): void
    {
        $rx = Prescription::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'doctor_id' => $this->doctorStaffA->id,
            'title' => 'مضاد حيوي',
            'prescription_date' => now(),
            'file_path' => 'prescriptions/rx_test_4.pdf',
            'file_name' => 'rx_test_4.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'is_refillable' => true,
            'refills_allowed' => 2,
            'refills_used' => 2, // Quota exhausted
        ]);

        $this->actingAs($this->patientA, 'patient');

        $response = $this->postJson(route('mobile.profile.refill-request.store'), [
            'medications' => [$rx->id],
            'delivery_method' => 'pickup',
        ]);

        $response->assertStatus(422);
    }

    /**
     * Test 9: Doctor can approve refill request, incrementing refills_used and notifying patient.
     */
    public function test_doctor_can_approve_refill_request_incrementing_quota_and_notifying_patient(): void
    {
        $rx = Prescription::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'doctor_id' => $this->doctorStaffA->id,
            'title' => 'علاج الغدة الدرقية',
            'prescription_date' => now(),
            'file_path' => 'prescriptions/rx_test_5.pdf',
            'file_name' => 'rx_test_5.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'is_refillable' => true,
            'refills_allowed' => 3,
            'refills_used' => 0,
        ]);

        $refill = MedicationRefillRequest::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'prescription_id' => $rx->id,
            'delivery_method' => 'pickup',
            'status' => 'pending',
        ]);

        $this->actingAs($this->doctorStaffA, 'staff');
        session(['active_clinic_id' => $this->clinicA->id]);

        $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
        $result = $hubService->approveRefillRequest($refill->id, 'تمت الموافقة، الجرعة سليمة ويستمر لنفس المدة.');

        $this->assertTrue($result['success']);
        $this->assertEquals(1, $rx->fresh()->refills_used);
        $this->assertEquals('approved', $refill->fresh()->status);

        // Verify patient notification was created
        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'type' => 'refill_approved',
            'reference_type' => 'medication_refill_request',
            'reference_id' => $refill->id,
        ]);
    }

    /**
     * Test 10: Doctor can reject refill request with consultation instructions and notify patient.
     */
    public function test_doctor_can_reject_refill_with_consultation_instructions_and_notifying_patient(): void
    {
        $rx = Prescription::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'doctor_id' => $this->doctorStaffA->id,
            'title' => 'مسكن قوي لآلام الظهر',
            'prescription_date' => now(),
            'file_path' => 'prescriptions/rx_test_6.pdf',
            'file_name' => 'rx_test_6.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'is_refillable' => true,
            'refills_allowed' => 2,
            'refills_used' => 0,
        ]);

        $refill = MedicationRefillRequest::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'prescription_id' => $rx->id,
            'delivery_method' => 'pickup',
            'status' => 'pending',
        ]);

        $this->actingAs($this->doctorStaffA, 'staff');
        session(['active_clinic_id' => $this->clinicA->id]);

        $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
        $result = $hubService->rejectRefillRequest($refill->id, 'يجب عمل أشعة رنين مغناطيسي جديدة قبل تكرار المسكن.');

        $this->assertTrue($result['success']);
        $this->assertEquals('rejected', $refill->fresh()->status);
        $this->assertEquals(0, $rx->fresh()->refills_used);

        // Verify patient notification was created
        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'type' => 'refill_rejected',
            'reference_type' => 'medication_refill_request',
            'reference_id' => $refill->id,
        ]);
    }

    /**
     * Test 11: Immutable terminal refill status prevents double decision.
     */
    public function test_immutable_refill_terminal_states(): void
    {
        $rx = Prescription::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'doctor_id' => $this->doctorStaffA->id,
            'title' => 'دواء ضغط',
            'prescription_date' => now(),
            'file_path' => 'prescriptions/rx_test_7.pdf',
            'file_name' => 'rx_test_7.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'is_refillable' => true,
            'refills_allowed' => 3,
            'refills_used' => 1,
        ]);

        $refill = MedicationRefillRequest::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'prescription_id' => $rx->id,
            'delivery_method' => 'pickup',
            'status' => 'approved',
        ]);

        $this->actingAs($this->doctorStaffA, 'staff');
        session(['active_clinic_id' => $this->clinicA->id]);

        $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);

        // Attempting to approve again
        $resultApprove = $hubService->approveRefillRequest($refill->id);
        $this->assertFalse($resultApprove['success']);
        $this->assertEquals(422, $resultApprove['status_code']);

        // Attempting to reject already approved
        $resultReject = $hubService->rejectRefillRequest($refill->id);
        $this->assertFalse($resultReject['success']);
        $this->assertEquals(422, $resultReject['status_code']);
    }

    /**
     * Test 12: Cross-clinic and cross-patient IDOR isolation on prescriptions and refills.
     */
    public function test_cross_clinic_and_cross_patient_idor_isolation_on_prescriptions_and_refills(): void
    {
        // Prescription in Clinic B for Patient B
        $rxB = Prescription::create([
            'clinic_id' => $this->clinicB->id,
            'patient_id' => $this->patientB->id,
            'doctor_id' => $this->doctorStaffB->id,
            'title' => 'روشتة عيادة النور الخاصة',
            'prescription_date' => now(),
            'file_path' => 'prescriptions/rx_test_8.pdf',
            'file_name' => 'rx_test_8.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'is_refillable' => true,
            'refills_allowed' => 2,
            'refills_used' => 0,
        ]);

        $refillB = MedicationRefillRequest::create([
            'clinic_id' => $this->clinicB->id,
            'patient_id' => $this->patientB->id,
            'prescription_id' => $rxB->id,
            'delivery_method' => 'pickup',
            'status' => 'pending',
        ]);

        // 1. Patient A cannot request refill for Patient B's prescription
        $this->actingAs($this->patientA, 'patient');
        $response = $this->postJson(route('mobile.profile.refill-request.store'), [
            'medications' => [$rxB->id],
            'delivery_method' => 'pickup',
        ]);
        $response->assertStatus(422);

        // 2. Doctor in Clinic A cannot approve refill of Clinic B
        $this->actingAs($this->doctorStaffA, 'staff');
        session(['active_clinic_id' => $this->clinicA->id]);

        $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
        $result = $hubService->approveRefillRequest($refillB->id);

        $this->assertFalse($result['success']);
        $this->assertEquals(404, $result['status_code']);
    }
}
