<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicPaymentGateway;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MultiTenantPaymentStrategyTest extends TestCase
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
            'name'      => 'الفرع الرئيسي',
            'address'   => 'القاهرة - شارع التحرير',
            'phone'     => '0222748901',
            'is_active' => true,
        ]);

        $doctorRole = Role::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'name' => 'طبيب معالج'],
            ['is_default' => true]
        );

        $this->doctor = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $doctorRole->id,
            'name'       => 'د. طارق الحكيم',
            'phone'      => '01099887766',
            'password'   => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active'  => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'محمد علي',
            'phone'     => '01122334455',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'title'     => 'كشف استشاري',
            'price'     => 350.00,
            'is_active' => true,
        ]);

        // Schedule for today
        Schedule::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => strtolower(now()->format('l')),
            'start_time'      => '08:00:00',
            'end_time'        => '22:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);
    }

    /**
     * 1. Test: Clinic without online-payments feature only returns Cash as available method.
     */
    public function test_default_payment_methods_returns_only_cash_when_feature_disabled(): void
    {
        // Ensure clinic feature is disabled
        ClinicFeature::where('clinic_id', $this->clinic->id)->delete();

        $response = $this->getJson("/api/v1/clinics/{$this->clinic->id}/payment-methods");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', 'cash');
    }

    /**
     * 2. Test: Clinic with online-payments feature and active gateway returns Cash (default) + Card + Wallet.
     */
    public function test_returns_cash_and_online_methods_when_clinic_has_active_gateway(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'gateway_name' => 'paymob'],
            [
                'is_active'             => true,
                'api_key'               => 'test_api_key_123',
                'integration_id_card'   => '1001',
                'integration_id_wallet' => '1002',
                'hmac_secret'           => 'test_hmac_secret_456',
            ]
        );

        $response = $this->getJson("/api/v1/clinics/{$this->clinic->id}/payment-methods");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', 'cash')
            ->assertJsonPath('data.1.id', 'card')
            ->assertJsonPath('data.2.id', 'wallet');
    }

    /**
     * 3. Test: Patient can book with default Cash method.
     */
    public function test_patient_can_book_appointment_with_default_cash_payment(): void
    {
        $token = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/appointments', [
                'branch_id'        => $this->branch->id,
                'clinic_staff_id'  => $this->doctor->id,
                'patient_id'       => $this->patient->id,
                'service_id'       => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time'       => '10:00',
                'end_time'         => '10:30',
                'payment_method'   => 'cash',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('payment.required', false)
            ->assertJsonPath('payment.method', 'cash');

        $this->assertDatabaseHas('appointments', [
            'clinic_id'      => $this->clinic->id,
            'patient_id'     => $this->patient->id,
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'status'         => 'confirmed',
        ]);
    }

    /**
     * 4. Test: Booking with online payment fails if clinic does not have online-payments feature.
     */
    public function test_booking_with_online_payment_fails_if_clinic_lacks_feature(): void
    {
        ClinicFeature::where('clinic_id', $this->clinic->id)->delete();

        $token = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/appointments', [
                'branch_id'        => $this->branch->id,
                'clinic_staff_id'  => $this->doctor->id,
                'patient_id'       => $this->patient->id,
                'service_id'       => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time'       => '11:00',
                'end_time'         => '11:30',
                'payment_method'   => 'card',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /**
     * 5. Test: Booking with online payment succeeds when clinic has feature, and initiates Paymob order.
     */
    public function test_booking_with_online_payment_succeeds_and_creates_pending_payment(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'gateway_name' => 'paymob'],
            [
                'is_active'             => true,
                'api_key'               => 'test_api_key_123',
                'integration_id_card'   => '1001',
                'integration_id_wallet' => '1002',
                'iframe_id'             => '5555',
                'hmac_secret'           => 'test_hmac_secret_456',
            ]
        );

        // Fake Paymob HTTP calls
        Http::fake([
            '*/auth/tokens' => Http::response(['token' => 'mock_auth_token_xyz'], 200),
            '*/ecommerce/orders' => Http::response(['id' => 987654], 200),
            '*/acceptance/payment_keys' => Http::response(['token' => 'mock_payment_key_abc'], 200),
        ]);

        $token = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/appointments', [
                'branch_id'        => $this->branch->id,
                'clinic_staff_id'  => $this->doctor->id,
                'patient_id'       => $this->patient->id,
                'service_id'       => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time'       => '12:00',
                'end_time'         => '12:30',
                'payment_method'   => 'card',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('payment.required', true)
            ->assertJsonPath('payment.payment_token', 'mock_payment_key_abc');

        $this->assertDatabaseHas('appointments', [
            'clinic_id'      => $this->clinic->id,
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'status'         => 'pending',
        ]);

        $this->assertDatabaseHas('payments', [
            'clinic_id'       => $this->clinic->id,
            'paymob_order_id' => '987654',
            'status'          => 'pending',
        ]);
    }

    /**
     * 6. Test: Paymob webhook confirms appointment and marks payment as paid with valid HMAC.
     */
    public function test_paymob_webhook_confirms_appointment_and_marks_payment_paid(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        $hmacSecret = 'super_secret_hmac_123';

        ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'gateway_name' => 'paymob'],
            [
                'is_active'             => true,
                'api_key'               => 'test_api_key_123',
                'integration_id_card'   => '1001',
                'hmac_secret'           => $hmacSecret,
            ]
        );

        $appointment = Appointment::create([
            'clinic_id'           => $this->clinic->id,
            'branch_id'           => $this->branch->id,
            'patient_id'          => $this->patient->id,
            'clinic_staff_id'     => $this->doctor->id,
            'service_id'          => $this->service->id,
            'appointment_date'    => now()->format('Y-m-d'),
            'start_time'          => '14:00:00',
            'end_time'            => '14:30:00',
            'status'              => 'pending',
            'payment_method'      => 'online_paymob',
            'payment_status'      => 'pending',
            'paid_amount'         => 350.00,
            'payment_deadline_at' => now()->addMinutes(15),
        ]);

        Payment::create([
            'clinic_id'       => $this->clinic->id,
            'appointment_id'  => $appointment->id,
            'patient_id'      => $this->patient->id,
            'amount'          => 350.00,
            'currency'        => 'EGP',
            'payment_method'  => 'card',
            'gateway_name'    => 'paymob',
            'paymob_order_id' => 'PMB-ORD-777',
            'status'          => 'pending',
        ]);

        // Build valid Paymob Webhook payload
        $data = [
            'amount_cents'             => 35000,
            'created_at'               => '2026-09-24T12:00:00.000000',
            'currency'                 => 'EGP',
            'error_occured'            => 'false',
            'has_parent_transaction'   => 'false',
            'id'                       => 888999,
            'integration_id'           => 1001,
            'is_3d_secure'             => 'true',
            'is_auth'                  => 'false',
            'is_capture'               => 'false',
            'is_refunded'              => 'false',
            'is_standalone_payment'    => 'true',
            'is_voided'                => 'false',
            'order'                    => ['id' => 'PMB-ORD-777'],
            'owner'                    => 1,
            'pending'                  => 'false',
            'source_data_pan'          => '2345',
            'source_data_sub_type'     => 'MasterCard',
            'source_data_type'         => 'card',
            'success'                  => 'true',
        ];

        $string = $data['amount_cents'] .
                  $data['created_at'] .
                  $data['currency'] .
                  $data['error_occured'] .
                  $data['has_parent_transaction'] .
                  $data['id'] .
                  $data['integration_id'] .
                  $data['is_3d_secure'] .
                  $data['is_auth'] .
                  $data['is_capture'] .
                  $data['is_refunded'] .
                  $data['is_standalone_payment'] .
                  $data['is_voided'] .
                  $data['order']['id'] .
                  $data['owner'] .
                  $data['pending'] .
                  $data['source_data_pan'] .
                  $data['source_data_sub_type'] .
                  $data['source_data_type'] .
                  $data['success'];

        $hmac = hash_hmac('sha512', $string, $hmacSecret);

        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}?hmac={$hmac}", [
            'obj'  => $data,
            'hmac' => $hmac,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('appointments', [
            'id'             => $appointment->id,
            'status'         => 'confirmed',
            'payment_status' => 'paid',
        ]);

        $this->assertDatabaseHas('payments', [
            'paymob_order_id' => 'PMB-ORD-777',
            'transaction_id'  => '888999',
            'status'          => 'paid',
        ]);
    }

    /**
     * 7. Test: Staff can mark appointment as paid cash at reception.
     */
    public function test_staff_can_mark_appointment_as_paid_cash(): void
    {
        $managePerm = Permission::firstOrCreate(
            ['key' => 'manage_appointments'],
            ['name' => 'إدارة المواعيد', 'is_active' => true]
        );

        $role = Role::create([
            'clinic_id'  => $this->clinic->id,
            'name'       => 'سكرتيرة الاستقبال',
            'is_default' => false,
        ]);
        $role->permissions()->attach($managePerm->id);

        $secretary = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $role->id,
            'name'       => 'سارة أحمد',
            'phone'      => '01011223344',
            'password'   => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active'  => true,
        ]);

        $appointment = Appointment::create([
            'clinic_id'           => $this->clinic->id,
            'branch_id'           => $this->branch->id,
            'patient_id'          => $this->patient->id,
            'clinic_staff_id'     => $this->doctor->id,
            'service_id'          => $this->service->id,
            'appointment_date'    => now()->format('Y-m-d'),
            'start_time'          => '15:00:00',
            'end_time'            => '15:30:00',
            'status'              => 'confirmed',
            'payment_method'      => 'cash',
            'payment_status'      => 'unpaid',
            'paid_amount'         => 350.00,
        ]);

        $token = $secretary->createToken('staff-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/mark-paid-cash");

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('appointments', [
            'id'             => $appointment->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
        ]);

        $this->assertDatabaseHas('payments', [
            'appointment_id' => $appointment->id,
            'payment_method' => 'cash',
            'status'         => 'paid',
            'collected_by'   => $secretary->id,
        ]);
    }

    /**
     * 8. Test: Super Admin can update and encrypt clinic Paymob credentials via Admin route.
     */
    public function test_admin_can_save_and_update_clinic_paymob_credentials(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        $admin = User::first() ?? User::factory()->create();

        $response = $this->actingAs($admin)
            ->post(route('admin.clinics.payment-gateway.update', $this->clinic), [
                'is_active'             => 1,
                'api_key'               => 'live_sec_key_xyz987',
                'integration_id_card'   => '765432',
                'integration_id_wallet' => '765433',
                'iframe_id'             => '12345',
                'hmac_secret'           => 'hmac_secret_super_999',
            ]);

        $response->assertRedirect();

        $gateway = ClinicPaymentGateway::where('clinic_id', $this->clinic->id)->first();
        $this->assertNotNull($gateway);
        $this->assertTrue($gateway->is_active);
        $this->assertEquals('live_sec_key_xyz987', $gateway->api_key);
        $this->assertEquals('765432', $gateway->integration_id_card);
        $this->assertEquals('hmac_secret_super_999', $gateway->hmac_secret);

        // Ensure clinic helper reports online payments enabled
        $this->assertTrue($this->clinic->fresh()->hasOnlinePaymentsEnabled());
    }

    /**
     * 9. Test: requires_approval setting holds cash appointment in pending until staff confirms.
     */
    public function test_requires_approval_setting_holds_cash_appointment_pending_until_staff_confirms(): void
    {
        // 1. Staff enables requires_approval in appointment settings
        $managerRole = Role::firstOrCreate(['clinic_id' => $this->clinic->id, 'name' => 'مدير العيادة']);
        $permSchedule = Permission::firstOrCreate(['key' => 'manage_branch_schedule'], ['name' => 'إدارة المواعيد والجدول', 'is_active' => true]);
        $permConfirm = Permission::firstOrCreate(['key' => 'confirm_appointments'], ['name' => 'تأكيد الحجوزات', 'is_active' => true]);
        $managerRole->permissions()->syncWithoutDetaching([$permSchedule->id, $permConfirm->id]);

        $manager = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $managerRole->id,
            'name'       => 'مدير العيادة',
            'phone'      => '01011223344',
            'password'   => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active'  => true,
        ]);

        $managerToken = $manager->createToken('manager-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $settingResponse = $this->withHeader('Authorization', "Bearer {$managerToken}")
            ->postJson('/api/v1/appointment-settings', [
                'requires_approval' => true,
            ]);

        $settingResponse->assertOk()
            ->assertJsonPath('data.requires_approval', true);

        // 2. Patient books appointment with Cash
        app('auth')->forgetGuards();
        $patientToken = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $bookResponse = $this->withHeader('Authorization', "Bearer {$patientToken}")
            ->postJson('/api/v1/appointments', [
                'branch_id'        => $this->branch->id,
                'clinic_staff_id'  => $this->doctor->id,
                'patient_id'       => $this->patient->id,
                'service_id'       => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time'       => '14:00',
                'end_time'         => '14:30',
                'payment_method'   => 'cash',
            ]);

        $bookResponse->assertCreated()
            ->assertJsonPath('payment.pending_approval', true);

        $appointmentId = $bookResponse->json('data.id');
        $appointment = Appointment::find($appointmentId);
        $this->assertEquals('pending', $appointment->status);
        $this->assertEquals('unpaid', $appointment->payment_status);

        // 3. Staff confirms the appointment
        app('auth')->forgetGuards();
        $confirmResponse = $this->withHeader('Authorization', "Bearer {$managerToken}")
            ->postJson("/api/v1/appointments/{$appointmentId}/confirm");

        $confirmResponse->assertOk()
            ->assertJsonPath('data.status', 'مؤكد');

        $this->assertEquals('confirmed', $appointment->fresh()->status);
    }

    /**
     * 10. Test: requires_approval setting with online payment halts payment until staff approves.
     */
    public function test_requires_approval_with_online_payment_workflow(): void
    {
        // 1. Enable online payments feature and gateway
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            [
                'gateway_name'          => 'paymob',
                'is_active'             => true,
                'api_key'               => 'test_api_key_12345',
                'integration_id_card'   => '111222',
                'integration_id_wallet' => '333444',
                'iframe_id'             => '555666',
                'hmac_secret'           => 'test_hmac_secret_abc',
            ]
        );

        // Enable requires_approval setting
        \Modules\Appointment\Models\ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            ['requires_approval' => true]
        );

        // Mock Paymob HTTP endpoints
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'mock_auth_token'], 200),
            'https://accept.paymob.com/api/ecommerce/orders' => Http::response(['id' => 999888], 201),
            'https://accept.paymob.com/api/acceptance/payment_keys' => Http::response(['token' => 'mock_payment_key_xyz'], 201),
        ]);

        // 2. Patient books appointment with online payment
        app('auth')->forgetGuards();
        $patientToken = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $bookResponse = $this->withHeader('Authorization', "Bearer {$patientToken}")
            ->postJson('/api/v1/appointments', [
                'branch_id'        => $this->branch->id,
                'clinic_staff_id'  => $this->doctor->id,
                'patient_id'       => $this->patient->id,
                'service_id'       => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time'       => '16:00',
                'end_time'         => '16:30',
                'payment_method'   => 'online_paymob',
            ]);

        $bookResponse->assertCreated()
            ->assertJsonPath('payment.pending_approval', true)
            ->assertJsonPath('payment.required', false);

        $appointmentId = $bookResponse->json('data.id');
        $appointment = Appointment::find($appointmentId);
        $this->assertEquals('pending', $appointment->status);
        $this->assertEquals('unpaid', $appointment->payment_status);
        $this->assertNull($appointment->payment_deadline_at);

        // 3. Patient tries to pay BEFORE staff approval -> rejected
        $earlyPayResponse = $this->withHeader('Authorization', "Bearer {$patientToken}")
            ->postJson("/api/v1/appointments/{$appointmentId}/pay");

        $earlyPayResponse->assertStatus(400);

        // 4. Staff approves the appointment
        app('auth')->forgetGuards();
        $doctorToken = $this->doctor->createToken('doctor-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $confirmResponse = $this->withHeader('Authorization', "Bearer {$doctorToken}")
            ->postJson("/api/v1/appointments/{$appointmentId}/confirm");

        $confirmResponse->assertOk()
            ->assertJsonPath('payment.required', true)
            ->assertJsonStructure(['payment' => ['redirect_url', 'payment_token', 'deadline_at']]);

        $appointment->refresh();
        $this->assertEquals('pending', $appointment->payment_status);
        $this->assertNotNull($appointment->payment_deadline_at);

        // 5. Patient requests payment checkout details
        app('auth')->forgetGuards();
        $payResponse = $this->withHeader('Authorization', "Bearer {$patientToken}")
            ->postJson("/api/v1/appointments/{$appointmentId}/pay", ['channel' => 'card']);

        $payResponse->assertOk()
            ->assertJsonPath('data.channel', 'card')
            ->assertJsonStructure(['data' => ['redirect_url', 'payment_token']]);

        // 6. Paymob webhook confirms payment
        $objData = [
            'amount_cents'             => 35000,
            'created_at'               => '2026-09-24T18:00:00Z',
            'currency'                 => 'EGP',
            'error_occured'            => 'false',
            'has_parent_transaction'   => 'false',
            'id'                       => 777888999,
            'integration_id'           => 111222,
            'is_3d_secure'             => 'true',
            'is_auth'                  => 'false',
            'is_capture'               => 'false',
            'is_refunded'              => 'false',
            'is_standalone_payment'    => 'true',
            'is_voided'                => 'false',
            'order'                    => ['id' => 999888],
            'owner'                    => 1,
            'pending'                  => 'false',
            'source_data_pan'          => '2345',
            'source_data_sub_type'     => 'MasterCard',
            'source_data_type'         => 'card',
            'success'                  => 'true',
        ];

        $string = $objData['amount_cents'] .
                  $objData['created_at'] .
                  $objData['currency'] .
                  $objData['error_occured'] .
                  $objData['has_parent_transaction'] .
                  $objData['id'] .
                  $objData['integration_id'] .
                  $objData['is_3d_secure'] .
                  $objData['is_auth'] .
                  $objData['is_capture'] .
                  $objData['is_refunded'] .
                  $objData['is_standalone_payment'] .
                  $objData['is_voided'] .
                  $objData['order']['id'] .
                  $objData['owner'] .
                  $objData['pending'] .
                  $objData['source_data_pan'] .
                  $objData['source_data_sub_type'] .
                  $objData['source_data_type'] .
                  $objData['success'];

        $hmac = hash_hmac('sha512', $string, 'test_hmac_secret_abc');

        $webhookResponse = $this->postJson(
            "/api/v1/payments/paymob/webhook/{$this->clinic->id}?hmac={$hmac}",
            [
                'obj'  => $objData,
                'hmac' => $hmac,
            ]
        );

        $webhookResponse->assertOk();

        // 7. Appointment is now confirmed & paid!
        $appointment->refresh();
        $this->assertEquals('confirmed', $appointment->status);
        $this->assertEquals('paid', $appointment->payment_status);
        $this->assertEquals(350.00, (float)$appointment->paid_amount);
    }

    /**
     * 11. Test: Setting payment_timeout_hours via API is persisted properly.
     */
    public function test_appointment_setting_supports_payment_timeout_hours(): void
    {
        $managerRole = Role::firstOrCreate(['clinic_id' => $this->clinic->id, 'name' => 'مدير الإعدادات']);
        $permSchedule = Permission::firstOrCreate(['key' => 'manage_branch_schedule'], ['name' => 'إدارة المواعيد والجدول', 'is_active' => true]);
        $managerRole->permissions()->syncWithoutDetaching([$permSchedule->id]);

        $manager = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $managerRole->id,
            'name'       => 'مدير العيادة 3',
            'phone'      => '01099112233',
            'password'   => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active'  => true,
        ]);

        $managerToken = $manager->createToken('manager-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$managerToken}")
            ->postJson('/api/v1/appointment-settings', [
                'requires_approval'     => true,
                'payment_timeout_hours' => 12,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.requires_approval', true)
            ->assertJsonPath('data.payment_timeout_hours', 12);

        $setting = \Modules\Appointment\Models\ClinicAppointmentSetting::where('clinic_id', $this->clinic->id)->first();
        $this->assertEquals(12, $setting->payment_timeout_hours);
    }

    /**
     * 12. Test: Expired online payment appointment is automatically cancelled and frees the time slot.
     */
    public function test_expired_payment_appointment_is_automatically_cancelled_and_slot_freed(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            [
                'gateway_name'          => 'paymob',
                'is_active'             => true,
                'api_key'               => 'test_api_key_12345',
                'integration_id_card'   => '111222',
                'integration_id_wallet' => '333444',
                'iframe_id'             => '555666',
                'hmac_secret'           => 'test_hmac_secret_abc',
            ]
        );

        \Modules\Appointment\Models\ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            [
                'is_time_slot_enabled'  => true,
                'requires_approval'     => true,
                'payment_timeout_hours' => 10,
            ]
        );

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'mock_auth_token'], 200),
            'https://accept.paymob.com/api/ecommerce/orders' => Http::response(['id' => 888111], 201),
            'https://accept.paymob.com/api/acceptance/payment_keys' => Http::response(['token' => 'mock_key'], 201),
        ]);

        // 1. Patient 1 books 15:00
        app('auth')->forgetGuards();
        $patientToken = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $bookResponse = $this->withHeader('Authorization', "Bearer {$patientToken}")
            ->postJson('/api/v1/appointments', [
                'branch_id'        => $this->branch->id,
                'clinic_staff_id'  => $this->doctor->id,
                'patient_id'       => $this->patient->id,
                'service_id'       => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time'       => '15:00',
                'end_time'         => '15:30',
                'payment_method'   => 'online_paymob',
            ]);

        $bookResponse->assertCreated();
        $appointmentId = $bookResponse->json('data.id');
        $appointment = Appointment::find($appointmentId);

        // 2. Doctor confirms -> sets 10 hours deadline
        app('auth')->forgetGuards();
        $doctorToken = $this->doctor->createToken('doctor-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $confirmResponse = $this->withHeader('Authorization', "Bearer {$doctorToken}")
            ->postJson("/api/v1/appointments/{$appointmentId}/confirm");

        $confirmResponse->assertOk();
        $appointment->refresh();
        $this->assertEquals('pending', $appointment->payment_status);
        $this->assertTrue(now()->addHours(9)->lessThan($appointment->payment_deadline_at));

        // 3. Simulate passage of 11 hours (deadline expired)
        $appointment->update([
            'payment_deadline_at' => now()->subMinutes(10),
        ]);

        // 4. Patient 2 checks slots / tries to book the exact same slot at 15:00
        $patient2 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'أحمد محمود',
            'phone'     => '01223344556',
            'is_active' => true,
        ]);
        $patient2Token = $patient2->createToken('p2-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        app('auth')->forgetGuards();
        $book2Response = $this->withHeader('Authorization', "Bearer {$patient2Token}")
            ->postJson('/api/v1/appointments', [
                'branch_id'        => $this->branch->id,
                'clinic_staff_id'  => $this->doctor->id,
                'patient_id'       => $patient2->id,
                'service_id'       => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time'       => '15:00',
                'end_time'         => '15:30',
                'payment_method'   => 'cash',
            ]);

        // Booking 2 succeeds because the expired appointment was cancelled and the slot was freed!
        $book2Response->assertCreated();

        // Check that patient 1 appointment was marked as rejected with proper reason
        $appointment->refresh();
        $this->assertEquals('rejected', $appointment->status);
        $this->assertStringContainsString('10 ساعات', $appointment->rejection_reason);
    }

    /**
     * 13. Test: Auto-detect free follow-up appointment within window.
     */
    public function test_followup_free_appointment_confirmed_without_payment(): void
    {
        // 1. Setup follow-up policy: 14 days window, 0 fee
        ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            [
                'followup_window_days' => 14,
                'followup_fee'         => 0.00,
                'requires_approval'    => false,
            ]
        );

        // 2. Patient had a completed visit 5 days ago
        Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient->id,
            'clinic_staff_id'  => $this->doctor->id,
            'service_id'       => $this->service->id,
            'appointment_date' => now()->subDays(5)->format('Y-m-d'),
            'start_time'       => '11:00:00',
            'end_time'         => '11:30:00',
            'status'           => 'completed',
            'payment_method'   => 'cash',
            'payment_status'   => 'paid',
            'paid_amount'      => 350.00,
        ]);

        $token = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        // 3. Patient books follow-up appointment
        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/appointments', [
                'branch_id'        => $this->branch->id,
                'clinic_staff_id'  => $this->doctor->id,
                'patient_id'       => $this->patient->id,
                'service_id'       => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time'       => '10:00',
                'end_time'         => '10:30',
                'payment_method'   => 'online_paymob',
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('payment.required', false)
            ->assertJsonPath('payment.method', 'free_followup')
            ->assertJsonPath('payment.is_followup', true);

        $appointmentId = $response->json('data.id');
        $appointment = Appointment::find($appointmentId);

        $this->assertEquals('confirmed', $appointment->status);
        $this->assertEquals('paid', $appointment->payment_status);
        $this->assertEquals('free_followup', $appointment->payment_method);
        $this->assertTrue((bool)$appointment->is_followup);
        $this->assertEquals(0.00, (float)$appointment->paid_amount);
    }

    /**
     * 14. Test: Deposit / Partial Online Payment (20% online deposit, 80% clinic cash remainder).
     */
    public function test_deposit_online_payment_workflow(): void
    {
        // 1. Enable online payments feature & configure active gateway
        ClinicFeature::firstOrCreate([
            'clinic_id'  => $this->clinic->id,
            'feature_id' => $this->onlinePaymentFeature->id,
        ], ['is_active' => true, 'price' => 0.00]);

        ClinicPaymentGateway::create([
            'clinic_id'             => $this->clinic->id,
            'gateway_name'          => 'paymob',
            'api_key'               => 'test_api_key_dep',
            'integration_id_card'   => '2001',
            'integration_id_wallet' => '2002',
            'iframe_id'             => '3001',
            'hmac_secret'           => 'mock_hmac_secret',
            'currency'              => 'EGP',
            'is_active'             => true,
        ]);

        // 2. Configure 20% deposit policy
        ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            [
                'requires_approval' => false,
                'deposit_type'      => 'percentage',
                'deposit_amount'    => 20.00, // 20%
            ]
        );

        // Mock Paymob HTTP endpoints
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'auth_token_dep'], 200),
            'https://accept.paymob.com/api/ecommerce/orders' => Http::response(['id' => 'PMB-DEP-100'], 200),
            'https://accept.paymob.com/api/acceptance/payment_keys' => Http::response(['token' => 'mock_dep_key'], 200),
        ]);

        $token = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        // 3. Book appointment (Service is 350.00 -> 20% is 70.00)
        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/appointments', [
                'branch_id'        => $this->branch->id,
                'clinic_staff_id'  => $this->doctor->id,
                'patient_id'       => $this->patient->id,
                'service_id'       => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time'       => '12:00',
                'end_time'         => '12:30',
                'payment_method'   => 'card',
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('payment.required', true)
            ->assertJsonPath('payment.amount', 70)
            ->assertJsonPath('payment.deposit_amount', 70)
            ->assertJsonPath('payment.remaining_amount', 280);

        $appointmentId = $response->json('data.id');
        $appointment = Appointment::find($appointmentId);

        $this->assertEquals(70.00, (float)$appointment->deposit_amount);
        $this->assertEquals(280.00, (float)$appointment->remaining_amount);

        // 4. Simulate Paymob Webhook confirming 70.00 deposit
        $data = [
            'amount_cents'              => 7000,
            'created_at'                => now()->toIso8601String(),
            'currency'                  => 'EGP',
            'error_occured'             => 'false',
            'has_parent_transaction'    => 'false',
            'id'                        => 998877,
            'integration_id'            => 2001,
            'is_3d_secure'              => 'true',
            'is_auth'                   => 'false',
            'is_capture'                => 'false',
            'is_refunded'               => 'false',
            'is_standalone_payment'     => 'true',
            'is_voided'                 => 'false',
            'order'                     => ['id' => 'PMB-DEP-100'],
            'owner'                     => 1,
            'pending'                   => 'false',
            'source_data_pan'           => '2345',
            'source_data_sub_type'      => 'MasterCard',
            'source_data_type'          => 'card',
            'success'                   => 'true',
        ];

        $webhookResponse = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}", [
            'obj' => $data,
        ]);

        $webhookResponse->assertOk();

        // 5. Appointment status is confirmed and payment_status is partial_paid
        $appointment->refresh();
        $this->assertEquals('confirmed', $appointment->status);
        $this->assertEquals('partial_paid', $appointment->payment_status);
        $this->assertEquals(70.00, (float)$appointment->paid_amount);
        $this->assertEquals(280.00, (float)$appointment->remaining_amount);
    }

    /**
     * 15. Test: Cash appointment cancellation marks payment refunded for in-clinic handling.
     */
    public function test_cash_appointment_cancellation_marks_refunded(): void
    {
        $appointment = Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient->id,
            'clinic_staff_id'  => $this->doctor->id,
            'service_id'       => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time'       => '14:00:00',
            'end_time'         => '14:30:00',
            'status'           => 'confirmed',
            'payment_method'   => 'cash',
            'payment_status'   => 'paid',
            'paid_amount'      => 350.00,
        ]);

        $token = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/cancel", [
                'reason' => 'ظرف طارئ للمريض',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $appointment->refresh();
        $this->assertEquals('cancelled', $appointment->status);
        $this->assertEquals('refunded', $appointment->payment_status);
    }

    /**
     * 16. Test: Online paid appointment cancellation triggers direct Paymob refund to patient card.
     */
    public function test_online_cancellation_refunds_directly_to_card_via_gateway(): void
    {
        ClinicFeature::firstOrCreate([
            'clinic_id'  => $this->clinic->id,
            'feature_id' => $this->onlinePaymentFeature->id,
        ], ['is_active' => true, 'price' => 0.00]);

        ClinicPaymentGateway::create([
            'clinic_id'             => $this->clinic->id,
            'gateway_name'          => 'paymob',
            'api_key'               => 'test_api_key_cancel',
            'integration_id_card'   => '2001',
            'integration_id_wallet' => '2002',
            'iframe_id'             => '3001',
            'hmac_secret'           => 'mock_hmac_secret',
            'currency'              => 'EGP',
            'is_active'             => true,
        ]);

        $appointment = Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient->id,
            'clinic_staff_id'  => $this->doctor->id,
            'service_id'       => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time'       => '16:00:00',
            'end_time'         => '16:30:00',
            'status'           => 'confirmed',
            'payment_method'   => 'online_paymob',
            'payment_status'   => 'paid',
            'paid_amount'      => 350.00,
        ]);

        $payment = Payment::create([
            'clinic_id'        => $this->clinic->id,
            'appointment_id'   => $appointment->id,
            'patient_id'       => $this->patient->id,
            'amount'           => 350.00,
            'currency'         => 'EGP',
            'payment_method'   => 'card',
            'gateway_name'     => 'paymob',
            'transaction_id'   => 'TXN-CANCEL-123',
            'status'           => 'paid',
        ]);

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'auth_ref_token'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => Http::response(['success' => true, 'id' => 'REF-999'], 200),
        ]);

        $token = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/cancel", [
                'reason' => 'ظرف طارئ للمريض',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $appointment->refresh();
        $this->assertEquals('cancelled', $appointment->status);
        $this->assertEquals('refunded', $appointment->payment_status);

        $payment->refresh();
        $this->assertEquals('refunded', $payment->status);
    }

    /**
     * 17. Test: Staff can refund appointment payment via gateway.
     */
    public function test_staff_can_refund_appointment_via_gateway(): void
    {
        $managePerm = Permission::firstOrCreate(
            ['key' => 'confirm_appointments'],
            ['name' => 'تأكيد وإدارة الحجوزات', 'is_active' => true]
        );

        $role = Role::create([
            'clinic_id'  => $this->clinic->id,
            'name'       => 'سكرتيرة الاستقبال',
            'is_default' => false,
        ]);
        $role->permissions()->attach($managePerm->id);

        $secretary = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $role->id,
            'name'       => 'منى أحمد',
            'phone'      => '01012348888',
            'password'   => bcrypt('secret'),
            'staff_type' => 'secretary',
            'is_active'  => true,
        ]);

        ClinicFeature::firstOrCreate([
            'clinic_id'  => $this->clinic->id,
            'feature_id' => $this->onlinePaymentFeature->id,
        ], ['is_active' => true, 'price' => 0.00]);

        ClinicPaymentGateway::create([
            'clinic_id'             => $this->clinic->id,
            'gateway_name'          => 'paymob',
            'api_key'               => 'test_api_key_ref',
            'integration_id_card'   => '2001',
            'integration_id_wallet' => '2002',
            'iframe_id'             => '3001',
            'hmac_secret'           => 'mock_hmac_secret',
            'currency'              => 'EGP',
            'is_active'             => true,
        ]);

        $appointment = Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient->id,
            'clinic_staff_id'  => $this->doctor->id,
            'service_id'       => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time'       => '11:00:00',
            'end_time'         => '11:30:00',
            'status'           => 'confirmed',
            'payment_method'   => 'online_paymob',
            'payment_status'   => 'paid',
            'paid_amount'      => 350.00,
        ]);

        Payment::create([
            'clinic_id'        => $this->clinic->id,
            'appointment_id'   => $appointment->id,
            'patient_id'       => $this->patient->id,
            'amount'           => 350.00,
            'currency'         => 'EGP',
            'payment_method'   => 'card',
            'gateway_name'     => 'paymob',
            'transaction_id'   => 'TXN-999000',
            'status'           => 'paid',
        ]);

        // Mock Paymob refund endpoints
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'auth_ref_token'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => Http::response(['success' => true, 'id' => 'REF-12345'], 200),
        ]);

        $token = $secretary->createToken('staff-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/refund", [
                'refund_type' => 'gateway',
                'reason'      => 'طلب استرداد إلى الحساب البنكي',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.refund_type', 'gateway')
            ->assertJsonPath('data.refunded_amount', 350);

        $appointment->refresh();
        $this->assertEquals('refunded', $appointment->payment_status);
        $this->assertEquals('cancelled', $appointment->status);
    }

    /**
     * 18. Test: Rescheduling paid appointment preserves payment status and handles price difference.
     */
    public function test_rescheduling_paid_appointment_preserves_payment_and_handles_difference(): void
    {
        $appointment = Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient->id,
            'clinic_staff_id'  => $this->doctor->id,
            'service_id'       => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time'       => '12:00:00',
            'end_time'         => '12:30:00',
            'status'           => 'confirmed',
            'payment_method'   => 'online_paymob',
            'payment_status'   => 'paid',
            'paid_amount'      => 350.00,
        ]);

        // Higher price service (500.00)
        $expensiveService = Service::create([
            'clinic_id' => $this->clinic->id,
            'title'     => 'جلسة علاجية مكثفة',
            'price'     => 500.00,
            'is_active' => true,
        ]);

        Schedule::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => strtolower(now()->addDay()->format('l')),
            'start_time'      => '08:00:00',
            'end_time'        => '22:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);

        $token = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/reschedule", [
                'appointment_date' => now()->addDay()->format('Y-m-d'),
                'start_time'       => '12:00',
                'end_time'         => '12:30',
                'service_id'       => $expensiveService->id,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $appointment->refresh();
        $this->assertEquals('rescheduled', $appointment->status);
        $this->assertEquals('partial_paid', $appointment->payment_status);
        $this->assertEquals(350.00, (float)$appointment->paid_amount);
        $this->assertEquals(150.00, (float)$appointment->remaining_amount);
    }

    /**
     * 18.b Test: Rescheduling to a different branch with branch-specific service price and cash difference.
     */
    public function test_rescheduling_to_different_branch_with_branch_service_pricing(): void
    {
        // Second branch for same clinic
        $branch2 = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'فرع المعادي',
            'phone'     => '01000000099',
            'address'   => 'شارع 9 المعادي',
            'is_active' => true,
        ]);

        // Branch 2 schedule for doctor
        Schedule::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $branch2->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => strtolower(now()->addDay()->format('l')),
            'start_time'      => '08:00:00',
            'end_time'        => '22:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);

        // Branch 2 specific service with different price (e.g. 200 instead of 350)
        $branch2Service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $branch2->id,
            'title'     => 'كشف استشاري فرع المعادي',
            'price'     => 200.00,
            'is_active' => true,
        ]);

        // Existing paid cash appointment in branch 1 (350 EGP)
        $appointment = Appointment::create([
            'clinic_id'           => $this->clinic->id,
            'branch_id'           => $this->branch->id,
            'patient_id'          => $this->patient->id,
            'clinic_staff_id'     => $this->doctor->id,
            'service_id'          => $this->service->id,
            'appointment_date'    => now()->format('Y-m-d'),
            'start_time'          => '10:00:00',
            'end_time'            => '10:30:00',
            'status'              => 'confirmed',
            'payment_method'      => 'cash',
            'payment_status'      => 'paid',
            'paid_amount'         => 350.00,
            'remaining_amount'    => 0.00,
        ]);

        $token = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        // Reschedule to branch 2 with branch 2 service (price 200) -> 150 EGP refund due in cash
        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/reschedule", [
                'branch_id'        => $branch2->id,
                'service_id'       => $branch2Service->id,
                'appointment_date' => now()->addDay()->format('Y-m-d'),
                'start_time'       => '14:00',
                'end_time'         => '14:30',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('financial_summary.refund_due', 150)
            ->assertJsonPath('financial_summary.refund_type', 'cash');

        $appointment->refresh();
        $this->assertEquals($branch2->id, $appointment->branch_id);
        $this->assertEquals($branch2Service->id, $appointment->service_id);
        $this->assertEquals('rescheduled', $appointment->status);
        $this->assertEquals('paid', $appointment->payment_status);
        $this->assertEquals(200.00, (float)$appointment->paid_amount);
        $this->assertEquals(0.00, (float)$appointment->remaining_amount);
        $this->assertStringContainsString('مستحق استرداد نقدي للمريض: 150 ج.م', $appointment->notes);
    }

    /**
     * 19. Test: Payment deadline reminder notification command.
     */
    public function test_payment_deadline_reminder_command(): void
    {
        // Create pending payment appointment expiring in 1.5 hours
        $appointment = Appointment::create([
            'clinic_id'           => $this->clinic->id,
            'branch_id'           => $this->branch->id,
            'patient_id'          => $this->patient->id,
            'clinic_staff_id'     => $this->doctor->id,
            'service_id'          => $this->service->id,
            'appointment_date'    => now()->format('Y-m-d'),
            'start_time'          => '14:00:00',
            'end_time'            => '14:30:00',
            'status'              => 'pending',
            'payment_method'      => 'online_paymob',
            'payment_status'      => 'pending',
            'paid_amount'         => 350.00,
            'payment_deadline_at' => now()->addMinutes(90),
        ]);

        $this->assertNull($appointment->payment_reminder_sent_at);

        $this->artisan('appointments:send-payment-reminders')
            ->assertSuccessful();

        $appointment->refresh();
        $this->assertNotNull($appointment->payment_reminder_sent_at);
    }

    /**
     * 21. Test: Patient with 3 repeated unpaid expired appointments is flagged for clinic approval.
     */
    public function test_repeated_unpaid_cancellations_flags_patient_for_approval(): void
    {
        // 1. Create 3 past appointments cancelled due to payment timeout
        for ($i = 0; $i < 3; $i++) {
            Appointment::create([
                'clinic_id'        => $this->clinic->id,
                'branch_id'        => $this->branch->id,
                'patient_id'       => $this->patient->id,
                'clinic_staff_id'  => $this->doctor->id,
                'service_id'       => $this->service->id,
                'appointment_date' => now()->subDays($i + 1)->format('Y-m-d'),
                'start_time'       => '10:00:00',
                'end_time'         => '10:30:00',
                'status'           => 'rejected',
                'payment_method'   => 'online_paymob',
                'payment_status'   => 'unpaid',
                'rejection_reason' => 'تم إلغاء الحجز لتجاوز مهلة السداد المحددة دون إتمام عملية الدفع.',
                'created_at'       => now()->subDays($i + 1),
            ]);
        }

        // Clinic does not ordinarily require approval
        ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            ['requires_approval' => false]
        );

        $token = $this->patient->createToken('patient-token', ['clinic_id:' . $this->clinic->id])->plainTextToken;

        // 2. Patient attempts 4th booking
        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/appointments', [
                'branch_id'        => $this->branch->id,
                'clinic_staff_id'  => $this->doctor->id,
                'patient_id'       => $this->patient->id,
                'service_id'       => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time'       => '16:00',
                'end_time'         => '16:30',
                'payment_method'   => 'cash',
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('payment.pending_approval', true);

        $appointmentId = $response->json('data.id');
        $appointment = Appointment::find($appointmentId);
        $this->assertEquals('pending', $appointment->status);
        $this->assertStringContainsString('تنبيه نظام', $appointment->notes);
    }
}

