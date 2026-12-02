<?php

namespace Tests\Feature\Auth;

use App\Models\Clinic;
use App\Models\Package;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Modules\Auth\Models\PatientOtp;
use Modules\Auth\Services\OtpSenderService;
use Modules\Auth\Services\UnifiedAuthService;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Services\ClinicService;
use Tests\TestCase;

class DoctorOnboardingPasswordSecurityTest extends TestCase
{
    use \Tests\Support\AuthenticatesWebSessions, RefreshDatabase;

    protected User $admin;
    protected Specialty $specialty;
    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $this->specialty = Specialty::create([
            'name'      => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name'          => 'الباقة الاحترافية',
            'price'         => 250.00,
            'billing_cycle' => 'monthly',
            'is_active'     => true,
        ]);

        Permission::firstOrCreate(
            ['key' => 'manage_clinic_settings'],
            ['name' => 'إدارة إعدادات العيادة', 'is_active' => true]
        );
    }

    /**
     * Build valid clinic creation payload.
     *
     * @return array<string, mixed>
     */
    private function makeClinicPayload(string $doctorPhone, string $clinicName): array
    {
        return [
            'doctor_name'     => 'د. طارق المنشاوي',
            'doctor_phone'    => $doctorPhone,
            'doctor_email'    => "dr.{$doctorPhone}@example.com",
            'name'            => $clinicName,
            'specialty_id'    => $this->specialty->id,
            'description'     => 'عيادة متخصصة',
            'primary_color'   => '#0284c7',
            'secondary_color' => '#dbeafe',
            'status'          => 'active',
            'package_id'      => $this->package->id,
            'app_type'        => 'workspace',
            'kyc_status'      => 'approved',
            'starts_at'       => date('Y-m-d'),
            'ends_at'         => date('Y-m-d', strtotime('+1 year')),
        ];
    }

    public function test_creating_clinic_generates_unique_random_password_and_flags_must_change_password(): void
    {
        $dispatched = [];
        $mockSender = $this->mock(OtpSenderService::class);
        $mockSender->shouldReceive('sendTemporaryPassword')
            ->twice()
            ->withArgs(function (string $phone, string $clinicName, string $doctorName, string $tempPassword, string $channel = 'sms'): bool {
                return $channel === 'sms';
            })
            ->andReturnUsing(function (string $phone, string $clinicName, string $doctorName, string $tempPassword, string $channel = 'sms') use (&$dispatched) {
                $dispatched[$phone] = $tempPassword;

                return true;
            });

        $response1 = $this->actingAs($this->admin)
            ->post(route('admin.clinics.store'), $this->makeClinicPayload('01011110001', 'عيادة الشفاء الأولى'));
        $response1->assertRedirect(route('admin.clinics.index'));
        $response1->assertSessionHas('doctor_initial_credentials');

        $creds1 = session('doctor_initial_credentials');
        $tempPass1 = $creds1['temporary_password'];

        $response2 = $this->actingAs($this->admin)
            ->post(route('admin.clinics.store'), $this->makeClinicPayload('01011110002', 'عيادة الشفاء الثانية'));
        $response2->assertRedirect(route('admin.clinics.index'));

        $creds2 = session('doctor_initial_credentials');
        $tempPass2 = $creds2['temporary_password'];

        $this->assertNotSame($tempPass1, $tempPass2);
        $this->assertGreaterThanOrEqual(10, strlen($tempPass1));
        $this->assertSame($tempPass1, $dispatched['01011110001']);
        $this->assertSame($tempPass2, $dispatched['01011110002']);

        $doctor1 = ClinicStaff::withoutGlobalScopes()->where('phone', '01011110001')->firstOrFail();
        $doctor2 = ClinicStaff::withoutGlobalScopes()->where('phone', '01011110002')->firstOrFail();

        $this->assertFalse(Hash::check('123456789', $doctor1->password));
        $this->assertFalse(Hash::check('123456789', $doctor2->password));
        $this->assertTrue(Hash::check($tempPass1, $doctor1->password));
        $this->assertTrue(Hash::check($tempPass2, $doctor2->password));
        $this->assertTrue($doctor1->must_change_password);
        $this->assertTrue($doctor2->must_change_password);
        $this->assertNull($doctor1->password_changed_at);

        // Hardcoded 123456789 login must fail
        $this->postJson('/api/v1/auth/staff-login', [
            'phone'    => '01011110001',
            'password' => '123456789',
        ])->assertStatus(401);
    }

    public function test_first_login_enforces_password_change_until_completed(): void
    {
        $this->actingAs($this->admin, 'web');
        $clinicService = app(ClinicService::class);
        $clinic = $clinicService->store($this->makeClinicPayload('01022220001', 'عيادة النور'));
        $tempPassword = $clinicService->getLastGeneratedDoctorPassword();
        $this->assertNotEmpty($tempPassword);

        // The mobile API client must not inherit the administrator's web session.
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        // 1. Login with temporary password succeeds with restricted token
        $loginRes = $this->postJson('/api/v1/auth/staff-login', [
            'phone'    => '01022220001',
            'password' => $tempPassword,
        ]);

        $loginRes->assertStatus(200)
            ->assertJson([
                'success'              => true,
                'guard'                => 'staff',
                'must_change_password' => true,
            ])
            ->assertJsonPath('user.must_change_password', true);

        $restrictedToken = $loginRes->json('token');
        $doctor = ClinicStaff::withoutGlobalScopes()->where('phone', '01022220001')->firstOrFail();
        $tokenRecord = $doctor->tokens()->latest()->first();

        $this->assertNotNull($tokenRecord);
        $this->assertContains('auth:force-password-change', $tokenRecord->abilities);
        $this->assertNotContains('role:doctor', $tokenRecord->abilities);
        $this->assertNotContains('manage_clinic_settings', $tokenRecord->abilities);

        // 2. Protected clinic APIs must block restricted token with 403 PASSWORD_CHANGE_REQUIRED
        $this->withHeader('Authorization', 'Bearer ' . $restrictedToken)
            ->withHeader('X-Clinic-ID', (string) $clinic->id)
            ->getJson('/api/v1/doctor/settings')
            ->assertStatus(403)
            ->assertJson(['error_code' => 'PASSWORD_CHANGE_REQUIRED']);

        // 3. Establishing mobile browser session must also be blocked until password is changed
        $this->withHeader('Authorization', 'Bearer ' . $restrictedToken)
            ->postJson('/mobile/auth/session', [
                'clinic_id' => $clinic->id,
                'user_type' => 'staff',
            ])
            ->assertStatus(403)
            ->assertJson(['error_code' => 'PASSWORD_CHANGE_REQUIRED']);

        // 4. Web doctor-admin route must redirect flagged staff to /mobile/force-change-password
        $this->actingAs($doctor, 'staff')
            ->get('/mobile/doctor-admin/dashboard?clinic_id=' . $clinic->id)
            ->assertRedirect(route('mobile.force-change-password', ['clinic_id' => $clinic->id]));

        // Reset in-memory guard/session state so subsequent Bearer requests resolve fresh from DB
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        // 5. Validation guards on change-password endpoint
        $this->withHeader('Authorization', 'Bearer ' . $restrictedToken)
            ->postJson('/api/v1/auth/change-password', [
                'current_password'      => 'WrongTemp999!',
                'password'              => 'StrongPass99!',
                'password_confirmation' => 'StrongPass99!',
            ])
            ->assertStatus(422);

        $this->withHeader('Authorization', 'Bearer ' . $restrictedToken)
            ->postJson('/api/v1/auth/change-password', [
                'current_password'      => $tempPassword,
                'password'              => $tempPassword,
                'password_confirmation' => $tempPassword,
            ])
            ->assertStatus(422);

        $this->withHeader('Authorization', 'Bearer ' . $restrictedToken)
            ->postJson('/api/v1/auth/change-password', [
                'current_password'      => $tempPassword,
                'password'              => '123456789',
                'password_confirmation' => '123456789',
            ])
            ->assertStatus(422);

        // 6. Valid password change succeeds, revokes restricted token, clears flag, and issues full token
        $changeRes = $this->withHeader('Authorization', 'Bearer ' . $restrictedToken)
            ->postJson('/api/v1/auth/change-password', [
                'current_password'      => $tempPassword,
                'password'              => 'ClinicOwner2026!',
                'password_confirmation' => 'ClinicOwner2026!',
            ]);

        $changeRes->assertStatus(200)
            ->assertJson([
                'success'              => true,
                'guard'                => 'staff',
                'must_change_password' => false,
            ])
            ->assertJsonPath('user.must_change_password', false);

        $newToken = $changeRes->json('token');
        $this->assertNotEmpty($newToken);
        $this->assertNotSame($restrictedToken, $newToken);

        $doctor->refresh();
        $this->assertFalse($doctor->must_change_password);
        $this->assertNotNull($doctor->password_changed_at);
        $this->assertTrue(Hash::check('ClinicOwner2026!', $doctor->password));

        // Old restricted token is deleted from personal_access_tokens
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenRecord->id]);

        // Reset in-memory Sanctum guard cache before simulating requests with the new token
        $this->app['auth']->forgetGuards();

        // 7. Full access works with the new token
        $this->withHeader('Authorization', 'Bearer ' . $newToken)
            ->withHeader('X-Clinic-ID', (string) $clinic->id)
            ->getJson('/api/v1/doctor/settings')
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->withHeader('Authorization', 'Bearer ' . $newToken)
            ->postJson('/mobile/auth/session', [
                'clinic_id' => $clinic->id,
                'user_type' => 'staff',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_admin_can_reset_doctor_password_and_revoke_active_sessions(): void
    {
        $this->actingAs($this->admin, 'web');
        $clinicService = app(ClinicService::class);
        $clinic = $clinicService->store($this->makeClinicPayload('01033330001', 'عيادة الأمل'));
        $doctor = $clinic->doctorOwner();
        $doctor->update([
            'password'             => Hash::make('OldStrongPass123!'),
            'must_change_password' => false,
            'password_changed_at'  => now(),
        ]);
        $activeToken = $doctor->createToken('active_session', ['guard:staff', 'role:doctor', "clinic:{$clinic->id}"])->plainTextToken;

        $response = $this->actingAs($this->admin)
            ->post(route('admin.clinics.reset-doctor-password', $clinic));

        $response->assertRedirect();
        $response->assertSessionHas('doctor_initial_credentials');
        $newTempPassword = session('doctor_initial_credentials.temporary_password');

        $doctor->refresh();
        $this->assertTrue($doctor->must_change_password);
        $this->assertNull($doctor->password_changed_at);
        $this->assertTrue(Hash::check($newTempPassword, $doctor->password));
        $this->assertCount(0, $doctor->tokens);

        // Simulate a separate API client (clear admin web session & cached guards)
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        // Old token no longer accepted
        $this->withHeader('Authorization', 'Bearer ' . $activeToken)
            ->withHeader('X-Clinic-ID', (string) $clinic->id)
            ->getJson('/api/v1/doctor/settings')
            ->assertStatus(401);
    }

    public function test_otp_password_reset_clears_must_change_password_flag(): void
    {
        $this->actingAs($this->admin, 'web');
        $clinicService = app(ClinicService::class);
        $clinic = $clinicService->store($this->makeClinicPayload('01044440001', 'عيادة الرحمة'));
        $doctor = $clinic->doctorOwner();
        $this->assertTrue($doctor->must_change_password);

        PatientOtp::create([
            'clinic_id'  => $clinic->id,
            'staff_id'   => $doctor->id,
            'phone'      => '01044440001',
            'code'       => Hash::make('654321'),
            'purpose'    => 'password_reset',
            'expires_at' => now()->addMinutes(5),
            'is_used'    => false,
        ]);

        Cache::flush();

        $res = app(UnifiedAuthService::class)->resetPassword(
            '01044440001',
            '654321',
            'ResetStrongPass2026!',
            $clinic->id
        );

        $this->assertTrue($res['success']);
        $doctor->refresh();
        $this->assertFalse($doctor->must_change_password);
        $this->assertNotNull($doctor->password_changed_at);
    }

    public function test_flag_default_passwords_command_flags_only_legacy_default_accounts(): void
    {
        $clinic = Clinic::create([
            'user_id'       => $this->admin->id,
            'specialty_id'  => $this->specialty->id,
            'doctor_name'   => 'د. قديم',
            'doctor_phone'  => '01055550001',
            'name'          => 'عيادة قديمة',
            'primary_color' => '#0284c7',
            'app_type'      => 'workspace',
            'status'        => 'active',
            'starts_at'     => date('Y-m-d'),
            'ends_at'       => date('Y-m-d', strtotime('+1 year')),
        ]);
        $role = Role::create(['clinic_id' => $clinic->id, 'name' => 'Owner', 'is_default' => true]);

        $legacyStaff = ClinicStaff::create([
            'clinic_id'            => $clinic->id,
            'role_id'              => $role->id,
            'staff_type'           => 'doctor',
            'name'                 => 'د. قديم',
            'phone'                => '01055550001',
            'password'             => Hash::make('123456789'),
            'must_change_password' => false,
            'is_active'            => true,
        ]);
        $legacyStaff->createToken('old_token', ['guard:staff']);

        $safeStaff = ClinicStaff::create([
            'clinic_id'            => $clinic->id,
            'role_id'              => $role->id,
            'staff_type'           => 'secretary',
            'name'                 => 'سارة الآمنة',
            'phone'                => '01055550002',
            'password'             => Hash::make('SafeSecret987!'),
            'must_change_password' => false,
            'is_active'            => true,
        ]);

        $this->artisan('clinic:flag-default-passwords --revoke-tokens')
            ->assertExitCode(0);

        $legacyStaff->refresh();
        $safeStaff->refresh();

        $this->assertTrue($legacyStaff->must_change_password);
        $this->assertCount(0, $legacyStaff->tokens);
        $this->assertFalse($safeStaff->must_change_password);
    }
}
