<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Modules\Auth\Jobs\SendOtpMessageJob;
use Tests\TestCase;

/**
 * Regression test for the password-reset timing oracle (B2):
 * the OTP delivery must be queued so the response time does not depend
 * on external SMS/WhatsApp provider latency for registered phones.
 */
class ForgotPasswordOtpQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_queues_the_otp_delivery(): void
    {
        $clinic = Clinic::create([
            'name' => 'عيادة استعادة كلمة المرور',
            'doctor_name' => 'د. آمنة سعيد',
            'doctor_phone' => '01099990001',
            'slug' => 'forgot-password-queue-clinic',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);

        $patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'مريض استعادة',
            'phone' => '01099990002',
            'password' => bcrypt('Secret123!'),
        ]);

        Queue::fake();

        $response = $this->postJson('/api/v1/auth/forgot-password', [
            'phone' => $patient->phone,
            'clinic_id' => $clinic->id,
        ]);

        $response->assertOk();

        Queue::assertPushed(SendOtpMessageJob::class, function (SendOtpMessageJob $job) use ($patient): bool {
            return \App\Support\PhoneNormalizer::normalize($job->phone) === \App\Support\PhoneNormalizer::normalize($patient->phone)
                && $job->channel === 'sms';
        });
    }
}
