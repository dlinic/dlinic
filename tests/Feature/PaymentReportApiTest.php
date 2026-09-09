<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentReportApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected ClinicStaff $doctor;
    protected ClinicStaff $secretary;
    protected ClinicStaff $nurse;
    protected Branch $branch;
    protected Patient $patient;
    protected Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::first() ?? Clinic::factory()->create();

        // Ensure online-payments feature is active
        $feature = Feature::firstOrCreate(
            ['key' => 'online-payments'],
            ['name' => 'المدفوعات الإلكترونية', 'is_active' => true, 'price' => 0, 'price_type' => 'monthly']
        );

        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'price' => 0.00]
        );

        // Permissions
        $viewPaymentsPerm = Permission::firstOrCreate(
            ['key' => 'view_payments'],
            ['name' => 'عرض السجلات والتقارير المالية', 'is_active' => true, 'feature_id' => $feature->id]
        );

        // Roles
        $doctorRole = Role::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'name' => 'طبيب معالج'],
            ['is_default' => true]
        );

        $secRole = Role::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'name' => 'سكرتارية'],
            ['is_default' => false]
        );
        $secRole->permissions()->syncWithoutDetaching([$viewPaymentsPerm->id]);

        $nurseRole = Role::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'name' => 'تمريض'],
            ['is_default' => false]
        );
        // Nurse has NO view_payments permission

        // Staff
        $this->doctor = ClinicStaff::firstOrCreate(
            ['phone' => '01012345678', 'clinic_id' => $this->clinic->id],
            ['name' => 'د. أحمد', 'staff_type' => 'doctor', 'role_id' => $doctorRole->id, 'password' => '123456789', 'is_active' => true]
        );

        $this->secretary = ClinicStaff::firstOrCreate(
            ['phone' => '01599998888', 'clinic_id' => $this->clinic->id],
            ['name' => 'أ. سارة', 'staff_type' => 'secretary', 'role_id' => $secRole->id, 'password' => '123456789', 'is_active' => true]
        );

        $this->nurse = ClinicStaff::firstOrCreate(
            ['phone' => '01288887777', 'clinic_id' => $this->clinic->id],
            ['name' => 'ممرضة نهى', 'staff_type' => 'nurse', 'role_id' => $nurseRole->id, 'password' => '123456789', 'is_active' => true]
        );

        $this->branch = Branch::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'name' => 'الفرع الرئيسي'],
            ['status' => 'active', 'address' => 'القاهرة - شارع التحرير', 'phone' => '0222748901']
        );

        $this->patient = Patient::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'phone' => '01000001111'],
            ['name' => 'مريض تجريبي', 'password' => '123456789']
        );

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'status' => 'confirmed',
        ]);

        $this->payment = Payment::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 500.00,
            'currency' => 'EGP',
            'paymob_order_id' => 'TEST-ORD-1',
            'transaction_id' => 'TEST-TXN-1',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
    }

    public function test_doctor_can_list_payments(): void
    {
        $token = $this->doctor->createToken('doc_token', ['guard:staff'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/payments');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'summary',
                    'payments',
                    'pagination',
                ],
            ]);
    }

    public function test_secretary_with_permission_can_list_payments(): void
    {
        $token = $this->secretary->createToken('sec_token', ['guard:staff', 'view_payments'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/payments');

        $response->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_nurse_without_permission_is_forbidden(): void
    {
        $token = $this->nurse->createToken('nurse_token', ['guard:staff'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/payments');

        $response->assertStatus(403);
    }

    public function test_doctor_can_view_revenue_report(): void
    {
        $token = $this->doctor->createToken('doc_token', ['guard:staff'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/revenue/report');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'period',
                    'filter',
                    'totals' => [
                        'total_revenue',
                        'paid_amount',
                        'pending_amount',
                        'refunded_amount',
                        'failed_amount',
                    ],
                    'by_branch',
                    'by_service',
                ],
            ]);
    }

    public function test_doctor_can_view_single_payment(): void
    {
        $token = $this->doctor->createToken('doc_token', ['guard:staff'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/payments/' . $this->payment->id);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.amount', 500)
            ->assertJsonPath('data.status', 'paid');
    }
}
