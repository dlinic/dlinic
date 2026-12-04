<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicPaymentGateway;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Payment\Services\PaymobRefundService;
use Tests\Support\PaymobRefundFixture;
use Tests\TestCase;

/**
 * Regression tests for the reschedule price-difference refund accounting (H2):
 * the reschedule flow already lowered paid_amount to the new service price,
 * so a successful refund must never subtract the amount a second time.
 */
class PaymobRescheduleRefundAccountingTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private ClinicStaff $doctor;

    public function test_reschedule_price_diff_refund_does_not_double_subtract_paid_amount(): void
    {
        [$clinic, $doctor, $appointment, $payment] = $this->createRescheduledPaidAppointment();

        // The reschedule flow (AppointmentService) already set paid_amount to the
        // new service price (300) before issuing the 200 EGP difference refund.
        $appointment->update([
            'paid_amount' => 300.00,
            'payment_status' => 'paid',
            'remaining_amount' => 0.00,
        ]);

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'auth_tok_reschedule'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => Http::response(
                PaymobRefundFixture::succeeded([
                    'transaction_id' => $payment->transaction_id,
                    'amount_cents' => 20000,
                ], 'REFUND-RESCHEDULE-01'),
                200
            ),
        ]);

        $result = app(PaymobRefundService::class)->executeRefund(
            paymentId: (int) $payment->id,
            clinicId: (int) $clinic->id,
            amount: 200.00,
            reason: 'استرداد فرق السعر لتعديل الخدمة أو الفرع',
            contextType: 'reschedule_price_diff',
            initiatedBy: $doctor,
            requireAppointment: true,
            allowDoctorFallback: true
        );

        $this->assertTrue((bool) ($result['success'] ?? false), json_encode($result));

        $appointment->refresh();

        // The clinic retained exactly the new service price after the refund.
        $this->assertSame(300.00, (float) $appointment->paid_amount);
        $this->assertSame('paid', $appointment->payment_status);
        $this->assertSame(0.00, (float) $appointment->remaining_amount);
    }

    private function createRescheduledPaidAppointment(): array
    {
        $clinic = Clinic::create([
            'name' => 'عيادة محاسبة الجدولة',
            'doctor_name' => 'د. رامي فؤاد',
            'doctor_phone' => '01077778899',
            'primary_color' => '#0284c7',
            'slug' => 'reschedule-refund-clinic',
            'status' => 'active',
        ]);

        $branch = Branch::create([
            'clinic_id' => $clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01077778890',
            'address' => 'القاهرة',
            'is_active' => true,
        ]);

        $service = Service::create([
            'clinic_id' => $clinic->id,
            'title' => 'كشف باطنة',
            'price' => 300.00,
            'is_active' => true,
        ]);

        $patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'سلمى رمضان',
            'phone' => '01066667788',
            'password' => bcrypt('password123'),
        ]);

        $role = Role::create([
            'clinic_id' => $clinic->id,
            'name' => 'طبيب',
            'is_default' => true,
        ]);

        $doctor = ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'branch_id' => $branch->id,
            'role_id' => $role->id,
            'name' => 'د. رامي فؤاد',
            'email' => 'dr_rami_reschedule@example.com',
            'phone' => '01077778899',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $gateway = ClinicPaymentGateway::create([
            'clinic_id' => $clinic->id,
            'clinic_staff_id' => $doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'test_sandbox_api_key_777',
                'sandbox_secret_key' => 'egy_sk_test_777',
                'sandbox_public_key' => 'egy_pk_test_777',
                'sandbox_hmac_secret' => 'test_reschedule_hmac_secret',
                'sandbox_integration_id_card' => '661100',
                'sandbox_integration_id_wallet' => '661101',
                'sandbox_iframe_id' => '661199',
                'verified_methods' => ['card', 'wallet'],
            ],
        ]);

        $gateway->refresh();
        $credentialFingerprint = $gateway->currentCredentialFingerprint();
        $gateway->forceFill([
            'test_verified_at' => now(),
            'verified_credential_fingerprint' => $credentialFingerprint,
            'verified_merchant_fingerprint' => hash_hmac(
                'sha256',
                'paymob-merchant-profile:990011',
                (string) config('app.key')
            ),
        ])->save();
        $gateway->refresh();

        $appointment = Appointment::create([
            'clinic_id' => $clinic->id,
            'branch_id' => $branch->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $doctor->id,
            'service_id' => $service->id,
            'appointment_date' => Carbon::today()->addDay()->toDateString(),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'rescheduled',
            'payment_status' => 'paid',
            'payment_method' => 'card',
            'paid_amount' => 300.00,
            'remaining_amount' => 0.00,
        ]);

        /** @var \Modules\Payment\Gateways\PaymobGateway $paymobGateway */
        $paymobGateway = app(\Modules\Payment\Services\PaymentManager::class)->forDoctor($doctor, 'paymob');
        $checkoutFingerprint = $paymobGateway->doctorCheckoutFingerprint('card', requireEnabled: false);

        $payment = Payment::create([
            'clinic_id' => $clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'amount' => 500.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => 'ORD-RESCHEDULE-77',
            'transaction_id' => 'TXN-RESCHEDULE-77',
            'status' => 'paid',
            'paid_at' => now(),
            'gateway_response' => [
                'integration_id' => '661100',
                'doctor_checkout_fingerprint' => $checkoutFingerprint,
            ],
        ]);

        $payment->forceFill([
            'doctor_gateway_id' => $gateway->id,
            'credential_generation' => $gateway->currentCredentialFingerprint(),
            'attempt_integration_id' => '661100',
        ])->save();

        return [$clinic, $doctor, $appointment, $payment];
    }
}
