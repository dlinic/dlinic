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
 * Regression tests for appointment-scoped refund settlement (M2):
 * when an appointment refund confirms asynchronously (webhook/reconcile
 * after an unknown outcome), the appointment's financial state must be
 * settled instead of staying "paid" forever.
 */
class PaymobAppointmentRefundSettlementTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancel_reject_refund_settles_the_appointment_when_confirmed(): void
    {
        [$clinic, $doctor, $appointment, $payment] = $this->createPaidRejectedAppointment();

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'auth_tok_cancel_reject'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => Http::response(
                PaymobRefundFixture::succeeded([
                    'transaction_id' => $payment->transaction_id,
                    'amount_cents' => 40000,
                ], 'REFUND-CANCEL-REJECT-01'),
                200
            ),
        ]);

        $result = app(PaymobRefundService::class)->executeRefund(
            paymentId: (int) $payment->id,
            clinicId: (int) $clinic->id,
            amount: 400.00,
            reason: 'رفض الموعد واسترداد المبلغ',
            contextType: 'appointment_cancel_reject',
            initiatedBy: $doctor,
            requireAppointment: true,
            allowDoctorFallback: true
        );

        $this->assertTrue((bool) ($result['success'] ?? false), json_encode($result));

        $appointment->refresh();
        $this->assertSame('refunded', $appointment->payment_status, 'A confirmed refund must settle the appointment financial state.');
        $this->assertSame(0.0, (float) $appointment->paid_amount);
        $this->assertSame('rejected', $appointment->status, 'The rejection decision itself must be preserved.');
    }

    private function createPaidRejectedAppointment(): array
    {
        $clinic = Clinic::create([
            'name' => 'عيادة تسوية الاسترداد',
            'doctor_name' => 'د. وليد عبد الله',
            'doctor_phone' => '01088887701',
            'primary_color' => '#0284c7',
            'slug' => 'appointment-refund-settlement-clinic',
            'status' => 'active',
        ]);

        $branch = Branch::create([
            'clinic_id' => $clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01088887702',
            'address' => 'القاهرة',
            'is_active' => true,
        ]);

        $service = Service::create([
            'clinic_id' => $clinic->id,
            'title' => 'كشف عام',
            'price' => 400.00,
            'is_active' => true,
        ]);

        $patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'هالة عبد الحميد',
            'phone' => '01088887788',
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
            'name' => 'د. وليد عبد الله',
            'email' => 'dr_walid_refund@example.com',
            'phone' => '01088887701',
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
                'sandbox_api_key' => 'test_sandbox_api_key_888',
                'sandbox_secret_key' => 'egy_sk_test_888',
                'sandbox_public_key' => 'egy_pk_test_888',
                'sandbox_hmac_secret' => 'test_cancel_reject_hmac',
                'sandbox_integration_id_card' => '881100',
                'sandbox_integration_id_wallet' => '881101',
                'sandbox_iframe_id' => '881199',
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
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status' => 'rejected',
            'payment_status' => 'paid',
            'payment_method' => 'card',
            'paid_amount' => 400.00,
            'remaining_amount' => 0.00,
        ]);

        /** @var \Modules\Payment\Gateways\PaymobGateway $paymobGateway */
        $paymobGateway = app(\Modules\Payment\Services\PaymentManager::class)->forDoctor($doctor, 'paymob');
        $checkoutFingerprint = $paymobGateway->doctorCheckoutFingerprint('card', requireEnabled: false);

        $payment = Payment::create([
            'clinic_id' => $clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'amount' => 400.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => 'ORD-CANCEL-REJECT-88',
            'transaction_id' => 'TXN-CANCEL-REJECT-88',
            'status' => 'paid',
            'paid_at' => now(),
            'gateway_response' => [
                'integration_id' => '881100',
                'doctor_checkout_fingerprint' => $checkoutFingerprint,
            ],
        ]);

        $payment->forceFill([
            'doctor_gateway_id' => $gateway->id,
            'credential_generation' => $gateway->currentCredentialFingerprint(),
            'attempt_integration_id' => '881100',
        ])->save();

        return [$clinic, $doctor, $appointment, $payment];
    }
}
