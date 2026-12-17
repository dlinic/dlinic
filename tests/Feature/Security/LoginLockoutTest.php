<?php

namespace Tests\Feature\Security;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Role;
use App\Services\Auth\UnifiedAuthService;
use App\Support\LoginLockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginLockoutTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '01234567890';

    private function doctor(): ClinicStaff
    {
        $clinic = Clinic::factory()->create(['status' => 'active']);
        $role = Role::create(['clinic_id' => $clinic->id, 'name' => 'Doctor']);

        return ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'doctor',
            'name' => 'طبيب الاختبار',
            'phone' => self::PHONE,
            'password' => Hash::make('ValidPassword123'),
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);
    }

    public function test_five_wrong_passwords_lock_the_account_for_fifteen_minutes(): void
    {
        $this->doctor();
        $auth = app(UnifiedAuthService::class);

        for ($i = 1; $i <= 5; $i++) {
            $this->assertSame('INVALID_CREDENTIALS', $auth->staffLogin(self::PHONE, 'wrong-'.$i, null)['error_code']);
        }

        // Even the right password is refused while locked.
        $locked = $auth->staffLogin(self::PHONE, 'ValidPassword123', null);
        $this->assertSame('LOGIN_LOCKED', $locked['error_code']);
        $this->assertSame(429, $locked['status_code']);
        $this->assertGreaterThan(14 * 60, $locked['retry_after']);

        $this->travel(14)->minutes();
        $this->assertSame('LOGIN_LOCKED', $auth->staffLogin(self::PHONE, 'ValidPassword123', null)['error_code']);

        $this->travel(2)->minutes();
        $this->assertTrue($auth->staffLogin(self::PHONE, 'ValidPassword123', null)['success']);
    }

    public function test_a_right_password_starts_the_count_again(): void
    {
        $this->doctor();
        $auth = app(UnifiedAuthService::class);

        for ($i = 1; $i <= 4; $i++) {
            $auth->staffLogin(self::PHONE, 'wrong-'.$i, null);
        }
        $this->assertTrue($auth->staffLogin(self::PHONE, 'ValidPassword123', null)['success']);

        for ($i = 1; $i <= 4; $i++) {
            $this->assertSame('INVALID_CREDENTIALS', $auth->staffLogin(self::PHONE, 'wrong-again-'.$i, null)['error_code']);
        }
        $this->assertTrue($auth->staffLogin(self::PHONE, 'ValidPassword123', null)['success']);
    }

    public function test_the_lock_answers_the_app_with_its_message(): void
    {
        $this->doctor();
        for ($i = 1; $i <= 5; $i++) {
            LoginLockout::failed(LoginLockout::account(self::PHONE));
        }

        $this->postJson('/api/v1/auth/staff-login', ['phone' => self::PHONE, 'password' => 'ValidPassword123'])
            ->assertStatus(429)
            ->assertJsonPath('error_code', 'LOGIN_LOCKED');
    }
}
