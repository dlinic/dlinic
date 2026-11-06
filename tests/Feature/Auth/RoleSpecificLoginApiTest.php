<?php

namespace Tests\Feature\Auth;

use App\Services\Auth\UnifiedAuthService;
use Tests\TestCase;

class RoleSpecificLoginApiTest extends TestCase
{
    public function test_staff_login_requires_an_explicit_clinic_context(): void
    {
        $result = app(UnifiedAuthService::class)->staffLogin('01234567890', 'wrong', null);
        $this->assertFalse($result['success']);
        $this->assertSame(422, $result['status_code']);
        $this->assertSame('CLINIC_REQUIRED', $result['error_code']);
    }

    public function test_role_entry_routes_are_registered(): void
    {
        $this->get('/mobile/login?role=patient')->assertOk()->assertSee('data-role="patient"', false);
        $this->get('/mobile/login?role=doctor')->assertOk()->assertSee('data-role="doctor"', false);
    }
}
