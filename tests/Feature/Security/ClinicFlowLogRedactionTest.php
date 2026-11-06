<?php

namespace Tests\Feature\Security;

use App\Services\ActivityLogService;
use App\Services\Verification\VerificationEvidenceService;
use Tests\TestCase;

class ClinicFlowLogRedactionTest extends TestCase
{
    public function test_activity_log_redacts_nested_credentials_and_bearer_values(): void
    {
        $safe = app(ActivityLogService::class)->redact([
            'password' => 'secret',
            'nested' => [
                'otp_code' => '123456',
                'access_token' => 'plain-token',
                'authorization' => 'Bearer abc.def',
            ],
            'description' => 'Bearer abc.def',
        ]);

        $json = json_encode($safe, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->assertStringNotContainsString('secret', (string) $json);
        $this->assertStringNotContainsString('123456', (string) $json);
        $this->assertStringNotContainsString('abc.def', (string) $json);
        $this->assertSame('[REDACTED]', $safe['nested']['access_token']);
    }

    public function test_verification_evidence_redacts_secrets_before_recording(): void
    {
        $safe = app(VerificationEvidenceService::class)->redact([
            'role' => 'patient',
            'input' => [
                'password' => 'secret',
                'otp' => '987654',
                'qr_token' => 'qr-secret',
                'clinic_id' => 1,
            ],
        ]);

        $this->assertSame('[REDACTED]', $safe['input']['password']);
        $this->assertSame('[REDACTED]', $safe['input']['otp']);
        $this->assertSame('[REDACTED]', $safe['input']['qr_token']);
        $this->assertSame(1, $safe['input']['clinic_id']);
    }
}
