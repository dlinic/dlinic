<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicPaymentGateway;
use App\Models\ClinicStaff;
use App\Models\ClinicAppointmentSetting;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientPaymentMethodsApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Feature $onlinePaymentFeature;
    protected Branch $branch;
    protected ClinicStaff $doctor;
    protected Patient $patient;
    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::first() ?? Clinic::factory()->create();

        $this->onlinePaymentFeature = Feature::firstOrCreate(
            ['key' => 'online-payments'],
            ['name' => 'المدفوعات الإلكترونية', 'is_active' => true, 'price' => 400.00, 'price_type' => 'monthly']
        );

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'فرع مدينة نصر',
            'address'   => 'شارع عباس العقاد',
            'phone'     => '01012345678',
            'is_active' => true,
        ]);

        $doctorRole = Role::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'name' => 'طبيب معالج'],
            ['is_default' => true]
        );

        $this->doctor = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $doctorRole->id,
            'staff_type' => 'doctor',
            'name'       => 'د. حسام الأحمدي',
            'email'      => 'dr.hossam.' . uniqid() . '@example.com',
            'phone'      => '01099887766',
            'password'   => bcrypt('password123'),
            'is_active'  => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'أحمد محمود',
            'phone'     => '01122334455',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'title'     => 'كشف باطنة واستشارة',
            'price'     => 300.00,
            'duration'  => 30,
            'is_active' => true,
        ]);
    }

    public function test_authenticated_patient_can_get_clinic_payment_methods(): void
    {
        ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            [
                'followup_window_days' => 14,
                'followup_fee'         => 0.00,
                'deposit_type'         => 'none',
                'deposit_amount'       => 0.00,
            ]
        );

        // Enable online payments for clinic
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'gateway_name' => 'paymob'],
            [
                'is_active'             => true,
                'api_key'               => 'test_key',
                'integration_id_card'   => '1001',
                'integration_id_wallet' => '1002',
                'hmac_secret'           => 'test_secret',
            ]
        );

        $token = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/patient/payment-methods');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('clinic.id', $this->clinic->id)
            ->assertJsonPath('deposit_policy.required', false)
            ->assertJsonPath('followup_policy.is_free', true)
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', 'cash')
            ->assertJsonPath('data.1.id', 'card')
            ->assertJsonPath('data.2.id', 'wallet');
    }

    public function test_patient_payment_methods_with_service_estimation_detects_free_followup(): void
    {
        ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            [
                'followup_window_days' => 14,
                'followup_fee'         => 0.00,
                'deposit_type'         => 'fixed',
                'deposit_amount'       => 50.00,
            ]
        );

        // Create completed appointment 5 days ago
        Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient->id,
            'clinic_staff_id'  => $this->doctor->id,
            'service_id'       => $this->service->id,
            'appointment_date' => Carbon::now()->subDays(5)->format('Y-m-d'),
            'start_time'       => '10:00:00',
            'end_time'         => '10:30:00',
            'status'           => 'completed',
            'payment_status'   => 'paid',
            'payment_method'   => 'cash',
        ]);

        $token = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/v1/patient/payment-methods?service_id={$this->service->id}&clinic_staff_id={$this->doctor->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('estimation.service_id', $this->service->id)
            ->assertJsonPath('estimation.is_followup', true)
            ->assertJsonPath('estimation.is_free_followup', true)
            ->assertJsonPath('estimation.final_price', 0)
            ->assertJsonPath('estimation.deposit_required', 0);
    }

    public function test_public_query_param_resolution_works(): void
    {
        $response = $this->getJson("/api/v1/payment-methods?branch_id={$this->branch->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('clinic.id', $this->clinic->id)
            ->assertJsonPath('data.0.id', 'cash');
    }
}
