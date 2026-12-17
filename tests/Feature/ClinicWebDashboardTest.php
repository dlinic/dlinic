<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;
use Modules\Clinic\Models\Specialty;
use Modules\Clinic\Services\ClinicService;
use Tests\TestCase;

/**
 * The clinic web dashboard on {slug}.<portal domain>: who gets in, what each clinic sees,
 * and that a trial clinic stays as limited here as it is in the app.
 */
class ClinicWebDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Secret1234!';

    private function specialty(): Specialty
    {
        return Specialty::firstOrCreate(['slug' => 'web-dash-test'], ['name' => 'باطنة', 'name_en' => 'Internal', 'is_active' => true]);
    }

    /** @return array{0: Clinic, 1: ClinicStaff} */
    private function paidClinic(string $slug, bool $withWebDashboard = true, array $clinicAttributes = []): array
    {
        $clinic = Clinic::factory()->create(array_merge([
            'slug' => $slug,
            'status' => 'active',
            'specialty_id' => $this->specialty()->id,
        ], $clinicAttributes));
        $role = Role::create(['clinic_id' => $clinic->id, 'name' => 'طبيب', 'is_default' => true]);
        $doctor = ClinicStaff::withoutGlobalScopes()->create([
            'clinic_id' => $clinic->id,
            'role_id' => $role->id,
            'name' => 'Dr '.$slug,
            'phone' => '0101'.str_pad((string) ($clinic->id * 7919 % 10000000), 7, '0', STR_PAD_LEFT),
            'password' => bcrypt(self::PASSWORD),
            'staff_type' => 'doctor',
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);

        if ($withWebDashboard) {
            // The test database has no stories/videos feature row; the media screens need it.
            Feature::firstOrCreate(['key' => 'clinic-stories-video'], [
                'name' => 'الفيديوهات التعريفية القصيرة',
                'name_en' => 'Short clinic videos',
                'price' => 0,
                'price_type' => 'monthly',
                'is_active' => true,
            ]);
            foreach (Feature::query()->get() as $feature) {
                $feature->forceFill(['is_active' => true])->save();
                ClinicFeature::withoutGlobalScopes()->create([
                    'clinic_id' => $clinic->id,
                    'feature_id' => $feature->id,
                    'is_enabled' => true,
                    'is_active' => true,
                    'price' => 0,
                ]);
            }
        }

        return [$clinic->fresh(), $doctor];
    }

    private function host(Clinic|string $clinic): string
    {
        $slug = $clinic instanceof Clinic ? $clinic->slug : $clinic;

        return 'http://'.$slug.'.'.config('tenancy.web_portal_domain');
    }

    public function test_the_web_dashboard_is_a_paid_monthly_feature(): void
    {
        $feature = Feature::query()->where('key', 'clinic-web-dashboard')->first();

        $this->assertNotNull($feature);
        $this->assertSame('monthly', $feature->price_type);
        $this->assertEquals(500, (float) $feature->price);
    }

    public function test_reserved_and_unknown_subdomains_are_not_found_and_a_clinic_without_the_feature_is_refused(): void
    {
        $this->paidClinic('no-web', withWebDashboard: false);

        $this->get($this->host('admin').'/login')->assertNotFound();
        $this->get($this->host('www').'/login')->assertNotFound();
        $this->get($this->host('no-such-clinic').'/login')->assertNotFound();
        $this->get($this->host('no-web').'/login')->assertForbidden();
    }

    public function test_central_pages_do_not_open_on_a_clinic_subdomain_but_stay_on_reserved_names(): void
    {
        [$clinic] = $this->paidClinic('central-check');

        $this->get($this->host($clinic).'/admin/login')->assertNotFound();
        $this->get($this->host($clinic).'/mobile/login')->assertNotFound();

        // www is reserved, never a clinic: the app's pages must still answer there.
        $this->assertNotSame(404, $this->get($this->host('www').'/mobile/login')->status());
    }

    public function test_staff_sign_in_only_to_their_own_clinic_and_a_session_does_not_open_another_clinic(): void
    {
        [$clinicA, $doctorA] = $this->paidClinic('clinic-a');
        [$clinicB] = $this->paidClinic('clinic-b');

        $this->post($this->host($clinicB).'/login', ['login' => $doctorA->phone, 'password' => self::PASSWORD])
            ->assertSessionHasErrors('login');
        $this->assertGuest('clinic_web');

        $this->post($this->host($clinicA).'/login', ['login' => $doctorA->phone, 'password' => self::PASSWORD])
            ->assertRedirect($this->host($clinicA).'/dashboard');
        $this->assertAuthenticatedAs($doctorA, 'clinic_web');

        $this->get($this->host($clinicB).'/dashboard')->assertForbidden();
        $this->assertGuest('clinic_web');
    }

    public function test_a_doctor_without_approved_papers_cannot_sign_in(): void
    {
        [$clinic, $doctor] = $this->paidClinic('kyc-pending');
        $doctor->forceFill(['kyc_status' => 'pending'])->save();

        $this->post($this->host($clinic).'/login', ['login' => $doctor->phone, 'password' => self::PASSWORD])
            ->assertSessionHasErrors('login');
        $this->assertGuest('clinic_web');
    }

    public function test_every_screen_opens_for_the_doctor(): void
    {
        [$clinic, $doctor] = $this->paidClinic('all-screens');
        $broken = [];

        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();
            if (! str_starts_with($name, 'clinic.') || ! in_array('GET', $route->methods(), true)
                || in_array($name, ['clinic.logout', 'clinic.locale'], true)
                || preg_match('/\{(?!clinic_slug)/', $route->uri())) {
                continue;
            }

            $response = $this->actingAs($doctor, 'clinic_web')->get($this->host($clinic).'/'.ltrim($route->uri(), '/'));
            if (! in_array($response->status(), [200, 302], true)) {
                $broken[] = $name.' → '.$response->status();
            }
        }

        $this->assertSame([], $broken);
    }

    public function test_a_trial_clinic_can_look_around_but_cannot_add_staff_or_send_broadcasts(): void
    {
        ['clinic' => $clinic, 'doctor' => $doctor] = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. تجربة الويب',
            'doctor_phone' => '01066665551',
            'doctor_email' => 'trial.web@example.com',
            'password' => self::PASSWORD,
            'name' => 'عيادة تجربة الويب',
            'specialty_id' => $this->specialty()->id,
        ]);
        // Papers approved while the clinic is still on trial: the web dashboard opens for preview.
        $doctor->forceFill(['kyc_status' => 'approved'])->save();
        $clinic = $clinic->fresh();
        $this->assertTrue($clinic->isTrial());
        $host = $this->host($clinic);
        $secretaryRole = Role::create(['clinic_id' => $clinic->id, 'name' => 'سكرتارية', 'is_default' => false]);

        $this->actingAs($doctor, 'clinic_web')->get($host.'/dashboard')->assertOk();

        $this->actingAs($doctor, 'clinic_web')
            ->from($host.'/staff')
            ->post($host.'/staff', [
                'role_id' => $secretaryRole->id,
                'staff_type' => 'secretary',
                'name' => 'سكرتيرة',
                'phone' => '01112341299',
                'password' => self::PASSWORD,
            ])
            ->assertRedirect($host.'/staff');
        $this->assertSame(1, ClinicStaff::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count());

        $this->actingAs($doctor, 'clinic_web')
            ->postJson($host.'/staff', ['role_id' => $secretaryRole->id, 'staff_type' => 'secretary', 'name' => 'سكرتيرة', 'phone' => '01112341299', 'password' => self::PASSWORD])
            ->assertForbidden()
            ->assertJsonPath('code', 'TRIAL_RESTRICTED');
        $this->assertSame(1, ClinicStaff::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count());

        // Preparing the clinic stays allowed, as in the app.
        $this->actingAs($doctor, 'clinic_web')
            ->post($host.'/services', ['title' => 'كشف', 'price' => 300])
            ->assertRedirect($host.'/services-pricing');
        $this->assertTrue(\App\Models\Service::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('title', 'كشف')->exists());

        $this->actingAs($doctor, 'clinic_web')
            ->postJson($host.'/broadcast', ['title' => 'عرض', 'description' => 'خصم'])
            ->assertForbidden()
            ->assertJsonPath('code', 'TRIAL_RESTRICTED');
    }

    public function test_the_page_api_token_is_replaced_on_sign_in_and_revoked_on_sign_out(): void
    {
        [$clinic, $doctor] = $this->paidClinic('token-life');
        $credentials = ['login' => $doctor->phone, 'password' => self::PASSWORD];

        $this->post($this->host($clinic).'/login', $credentials);
        $this->post($this->host($clinic).'/login', $credentials);
        $this->assertSame(1, $doctor->tokens()->count());

        $this->post($this->host($clinic).'/logout');
        $this->assertSame(0, $doctor->tokens()->count());
    }

    public function test_a_logo_that_is_not_on_the_local_disk_is_still_shown(): void
    {
        // Production keeps logos on R2: the page must not swap them for the Dlinic logo.
        [$clinic] = $this->paidClinic('remote-logo', clinicAttributes: ['logo' => 'clinics/logos/not-on-this-disk.png']);

        $this->get($this->host($clinic).'/login')
            ->assertOk()
            ->assertSee((string) $clinic->logo_url, false);
    }

    public function test_the_sign_in_link_is_given_only_to_clinics_with_the_feature(): void
    {
        [$withFeature] = $this->paidClinic('has-web-link');
        [$withoutFeature] = $this->paidClinic('no-web-link', withWebDashboard: false);

        $this->assertSame($this->host($withFeature).'/login', $withFeature->webDashboardUrl());
        $this->assertNull($withoutFeature->webDashboardUrl());
    }

    public function test_five_wrong_passwords_lock_the_account_even_from_different_addresses(): void
    {
        [$clinic, $doctor] = $this->paidClinic('guessed-clinic');

        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$i])
                ->post($this->host($clinic).'/login', ['login' => $doctor->phone, 'password' => 'wrong-'.$i])
                ->assertStatus(302);
        }

        // Locked: the right password from a new address is still refused, with the lock message.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->post($this->host($clinic).'/login', ['login' => $doctor->phone, 'password' => self::PASSWORD])
            ->assertSessionHasErrors('login');
        $this->assertGuest('clinic_web');

        $this->travel(16)->minutes();
        $this->post($this->host($clinic).'/login', ['login' => $doctor->phone, 'password' => self::PASSWORD]);
        $this->assertAuthenticated('clinic_web');
    }
}
