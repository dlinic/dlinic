<?php

namespace Tests\Feature\Auth;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Role;
use App\Services\Auth\UnifiedAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleSpecificLoginApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_login_resolves_a_unique_clinic_from_valid_credentials_when_context_is_missing(): void
    {
        $clinic = Clinic::factory()->create(['status' => 'active']);
        $role = Role::create(['clinic_id' => $clinic->id, 'name' => 'Doctor']);
        ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'doctor',
            'name' => 'طبيب الاختبار',
            'phone' => '01234567890',
            'password' => Hash::make('ValidPassword123'),
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);

        $result = app(UnifiedAuthService::class)->staffLogin('01234567890', 'ValidPassword123', null);

        $this->assertTrue($result['success']);
        $this->assertSame($clinic->id, (int) ($result['user']->clinic_id ?? 0));
    }

    public function test_role_entry_routes_are_registered(): void
    {
        $this->get('/mobile/login?role=patient')->assertOk()->assertSee('data-role="patient"', false);
        $this->get('/mobile/login?role=doctor')->assertOk()->assertSee('data-role="doctor"', false);
    }

    public function test_sign_up_link_shows_on_the_patient_tab_only(): void
    {
        $this->get('/mobile/login?role=patient')->assertOk()->assertSee(__('mobile.login.register_link'));
        $this->get('/mobile/login?role=doctor')->assertOk()->assertDontSee(__('mobile.login.register_link'));
    }
}
