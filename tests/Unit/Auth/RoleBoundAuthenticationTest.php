<?php

namespace Tests\Unit\Auth;

use App\Services\Auth\UnifiedAuthService;
use App\Services\Verification\VerificationEvidenceService;
use Tests\TestCase;

class RoleBoundAuthenticationTest extends TestCase
{
    public function test_phone_normalization_is_deterministic(): void
    {
        $this->assertSame('01099248764', UnifiedAuthService::normalizePhone('+201099248764'));
    }

    public function test_evidence_redaction_removes_credentials_and_tokens(): void
    {
        $safe = app(VerificationEvidenceService::class)->redact(['password' => 'secret', 'otp_code' => '123456', 'token' => 'abc', 'role' => 'patient']);
        $this->assertSame('[REDACTED]', $safe['password']);
        $this->assertSame('[REDACTED]', $safe['otp_code']);
        $this->assertSame('patient', $safe['role']);
    }
}
