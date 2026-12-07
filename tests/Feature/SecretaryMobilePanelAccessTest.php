<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Permission;
use App\Models\Role;
use App\Support\DoctorAdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Secretaries and nurses sign in to the clinic panel on the phone and see only the
 * screens their role's permissions allow.
 */
class SecretaryMobilePanelAccessTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected ClinicStaff $secretary;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => 'database/migrations/tenant',
            '--force' => true,
        ]);

        $this->clinic = Clinic::create([
            'name' => 'عيادة الاختبار',
            'doctor_name' => 'د. اختبار',
            'doctor_phone' => '01019990001',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب',
            'slug' => 'doctor',
            'is_system' => true,
        ]);
        ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'name' => 'د. اختبار',
            'email' => 'doctor@panel-access.test',
            'phone' => '01019990001',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سكرتارية',
            'slug' => 'secretary',
            'is_system' => false,
        ]);
        $permission = Permission::firstOrCreate([
            'key' => 'manage_appointments',
            'name' => 'إدارة المواعيد',
            'group' => 'appointments',
            'is_active' => true,
        ]);
        $role->permissions()->attach($permission->id);

        $this->secretary = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'secretary',
            'name' => 'سكرتيرة العيادة',
            'email' => 'secretary@panel-access.test',
            'phone' => '01019990002',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);
    }

    public function test_secretary_can_open_a_phone_session(): void
    {
        $token = $this->secretary->createToken('android-staff-session', [
            'guard:staff',
            'clinic:'.$this->clinic->id,
        ]);

        $this->withToken($token->plainTextToken)
            ->postJson('/mobile/auth/session', [
                'clinic_id' => $this->clinic->id,
                'user_type' => 'staff',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame($this->secretary->id, session('active_staff_id'));
        $this->assertNull(session('active_doctor_id'));
    }

    public function test_inactive_staff_still_cannot_open_a_phone_session(): void
    {
        $this->secretary->update(['status' => 'inactive', 'is_active' => false]);
        $token = $this->secretary->fresh()->createToken('android-staff-session', [
            'guard:staff',
            'clinic:'.$this->clinic->id,
        ]);

        $this->withToken($token->plainTextToken)
            ->postJson('/mobile/auth/session', [
                'clinic_id' => $this->clinic->id,
                'user_type' => 'staff',
            ])
            ->assertForbidden();
    }

    public function test_secretary_opens_the_panel_home_and_permitted_screens_only(): void
    {
        $this->actingAs($this->secretary, 'staff')
            ->get('/mobile/doctor-admin/dashboard?clinic_id='.$this->clinic->id)
            ->assertOk()
            ->assertSee(route('mobile.doctor-admin.pending-approvals'), false)
            ->assertDontSee(route('mobile.doctor-admin.finance'), false)
            ->assertDontSee(route('mobile.doctor-admin.staff'), false)
            ->assertDontSee('إيراد اليوم');

        $this->actingAs($this->secretary, 'staff')
            ->get('/mobile/doctor-admin/settings?clinic_id='.$this->clinic->id)
            ->assertForbidden();

        $this->actingAs($this->secretary, 'staff')
            ->get('/mobile/doctor-admin/branding?clinic_id='.$this->clinic->id)
            ->assertForbidden();
    }

    public function test_secretary_side_menu_lists_panel_screens_not_patient_pages(): void
    {
        $html = $this->actingAs($this->secretary, 'staff')
            ->get('/mobile/doctor-admin/calendar?clinic_id='.$this->clinic->id)
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('href="'.route('mobile.doctor-admin.pending-approvals').'"', $html);
        $this->assertStringNotContainsString('href="/mobile/profile/prescriptions"', $html);
        $this->assertStringNotContainsString('href="/mobile/booking"', $html);
        $this->assertStringNotContainsString('href="'.route('mobile.doctor-admin.settings').'"', $html);
        // One bottom bar only (the calendar page used to add a second one).
        $this->assertSame(1, substr_count($html, 'aria-label="شريط تحكم الطبيب السفلي"'));
    }

    public function test_secretary_notifications_page_uses_panel_endpoints(): void
    {
        $html = $this->actingAs($this->secretary, 'staff')
            ->get('/mobile/doctor-admin/notifications?clinic_id='.$this->clinic->id)
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString("const notificationsBase = '\\/mobile\\/doctor-admin\\/notifications'", $html);
        $this->assertStringContainsString('href="'.route('mobile.doctor-admin.dashboard').'"', $html);
    }

    public function test_staff_and_patient_notifications_use_the_central_connection_on_split_databases(): void
    {
        // Production: the notifications table is only in the central database, while
        // staff/patients are on the tenant connection (SQLSTATE 42S02 before the fix).
        config(['tenancy.simulate_multi_database_in_tests' => true]);
        $central = config('tenancy.central_connection');

        $this->assertSame($central, $this->secretary->notifications()->getRelated()->getConnectionName());
        $this->assertSame($central, (new \Modules\Patient\Models\Patient)->notifications()->getRelated()->getConnectionName());
        $this->assertSame($central, $this->secretary->unreadNotifications()->getRelated()->getConnectionName());
    }

    public function test_device_tokens_are_read_from_the_clinic_database_on_split_databases(): void
    {
        // Paymob callbacks run with the central database as default; phone tokens must
        // still come from the clinic database (QueryException before the fix).
        config(['tenancy.simulate_multi_database_in_tests' => true]);

        $this->assertSame(
            config('tenancy.tenant_connection', 'tenant'),
            (new \Modules\Notification\Models\DeviceToken)->getConnectionName()
        );
    }

    public function test_access_map_follows_role_permissions(): void
    {
        $this->assertTrue(DoctorAdminAccess::allows($this->secretary, 'mobile.doctor-admin.dashboard'));
        $this->assertTrue(DoctorAdminAccess::allows($this->secretary, 'mobile.doctor-admin.calendar'));
        $this->assertTrue(DoctorAdminAccess::allows($this->secretary, 'mobile.doctor-admin.pending-approvals'));
        $this->assertFalse(DoctorAdminAccess::allows($this->secretary, 'mobile.doctor-admin.finance'));
        $this->assertFalse(DoctorAdminAccess::allows($this->secretary, 'mobile.doctor-admin.settings'));
        $this->assertFalse(DoctorAdminAccess::allows($this->secretary, 'mobile.doctor-admin.payout-requests.store'));
        $this->assertFalse(DoctorAdminAccess::allows($this->secretary, 'mobile.doctor-admin.unknown-screen'));
        $this->assertFalse(DoctorAdminAccess::allows(null, 'mobile.doctor-admin.dashboard'));
    }
}
