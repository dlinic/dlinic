<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class RoleSessionRecoveryTest extends TestCase
{
    public function test_logout_endpoint_is_available_and_redacts_no_credentials(): void
    {
        $this->postJson('/api/v1/auth/logout')->assertStatus(401)->assertJsonPath('success', false);
    }
}
