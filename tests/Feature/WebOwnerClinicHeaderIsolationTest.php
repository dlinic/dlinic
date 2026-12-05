<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureDoctorAdminAccess;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Regression test for the web-authenticated hub header override (B3).
 *
 * The Sanctum "staff" guard falls back to the configured web guard, so a
 * central web user is never a valid hub actor: with a cross-clinic
 * X-Clinic-ID the first clinic guard rejects the request (403), and
 * without a header the actor lacks staff context and is rejected as well.
 * A defense-in-depth check was also added to the web branch for the case
 * where the guard fallback changes in the future.
 */
class WebOwnerClinicHeaderIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinicA;

    private Clinic $clinicB;

    private User $webUser;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create(['name' => 'باطنة', 'is_active' => true]);

        $this->clinicA = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة المالك',
            'doctor_name' => 'د. مالك ويب',
            'doctor_phone' => '01011110001',
            'doctor_email' => 'owner@web.test',
            'slug' => 'web-owner-clinic',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);

        $roleA = Role::create(['clinic_id' => $this->clinicA->id, 'name' => 'طبيب', 'is_default' => true]);
        ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleA->id,
            'name' => 'د. مالك ويب',
            'email' => 'owner@web.test',
            'phone' => '01011110001',
            'password' => bcrypt('Secret123!'),
            'staff_type' => 'doctor',
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);

        $this->clinicB = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الضحية ويب',
            'doctor_name' => 'د. ضحية ويب',
            'doctor_phone' => '01011110002',
            'slug' => 'web-victim-clinic',
            'primary_color' => '#0d9488',
            'status' => 'active',
        ]);

        $this->webUser = User::factory()->rootAdmin()->create([
            'email' => 'owner@web.test',
            'is_super_admin' => false,
        ]);
    }

    public function test_web_user_cannot_reach_the_hub_with_a_cross_clinic_header(): void
    {
        auth('web')->setUser($this->webUser);

        $request = Request::create('/mobile/doctor-admin/patients', 'GET');
        $request->headers->set('X-Clinic-ID', (string) $this->clinicB->id);

        try {
            app(EnsureDoctorAdminAccess::class)->handle($request, fn () => response('passed'));
            $this->fail('A cross-clinic header must never pass the hub middleware.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_web_user_without_a_staff_session_cannot_enter_the_hub(): void
    {
        auth('web')->setUser($this->webUser);

        $request = Request::create('/mobile/doctor-admin/patients', 'GET');

        try {
            app(EnsureDoctorAdminAccess::class)->handle($request, fn () => response('passed'));
            $this->fail('A central web user is not a valid hub actor.');
        } catch (HttpException $e) {
            $this->assertContains($e->getStatusCode(), [401, 403]);
        }
    }
}
