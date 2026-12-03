<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Modules\Auth\Models\BlockedPhone;
use Tests\TestCase;

/**
 * Regression tests for the legacy staff login bypass (H5):
 * blocked phones and unapproved doctors must not be able to mint
 * never-expiring Sanctum tokens through /api/staff/login.
 */
class LegacyStaffLoginHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create(['name' => 'باطنة', 'is_active' => true]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النور',
            'doctor_name' => 'د. نبيل رؤوف',
            'doctor_phone' => '01011111101',
            'slug' => 'legacy-login-clinic',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);
    }

    protected function makeStaff(array $overrides = []): ClinicStaff
    {
        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        return ClinicStaff::create(array_merge([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'doctor',
            'name' => 'نبيل رؤوف',
            'phone' => '01011111101',
            'email' => 'doctor@legacy.test',
            'password' => Hash::make('Secret123!'),
            'is_active' => true,
            'kyc_status' => 'approved',
        ], $overrides));
    }

    public function test_blocked_phone_cannot_login_via_legacy_staff_login(): void
    {
        $staff = $this->makeStaff();
        BlockedPhone::create(['phone' => $staff->phone, 'reason' => 'audit']);

        $response = $this->postJson('/api/staff/login', [
            'email' => $staff->email,
            'password' => 'Secret123!',
        ]);

        $response->assertStatus(403);
        $this->assertSame(0, $staff->tokens()->count());
    }

    public function test_unapproved_doctor_cannot_login_via_legacy_staff_login(): void
    {
        $staff = $this->makeStaff(['kyc_status' => 'pending']);

        $response = $this->postJson('/api/staff/login', [
            'email' => $staff->email,
            'password' => 'Secret123!',
        ]);

        $response->assertStatus(403);
    }

    public function test_legacy_staff_token_has_expiry(): void
    {
        $staff = $this->makeStaff();

        $response = $this->postJson('/api/staff/login', [
            'email' => $staff->email,
            'password' => 'Secret123!',
        ]);

        $response->assertStatus(200);

        $token = $staff->tokens()->first();
        $this->assertNotNull($token);
        $this->assertNotNull($token->expires_at, 'Legacy staff tokens must not live forever.');
    }
}
