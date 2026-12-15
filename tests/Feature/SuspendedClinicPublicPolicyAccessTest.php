<?php

namespace Tests\Feature;

use App\Models\Clinic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Clinic\Models\ClinicPolicy;
use Tests\TestCase;

/**
 * Regression test for the suspended-clinic public policy exposure (M4):
 * a clinic hint cookie (active_clinic_id, unencrypted, client-forged)
 * must never unlock a suspended clinic's policy/contact data on the
 * public endpoints.
 */
class SuspendedClinicPublicPolicyAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_throttling_of_public_policy_routes(): void
    {
        // The public Paymob-facing endpoints must carry a throttle so
        // anonymous flooding cannot hammer tenant databases.
        $routes = \Illuminate\Support\Facades\Route::getRoutes();

        foreach (['api.v1.public.terms', 'api.v1.terms', 'api.v1.public.contact-us', 'api.v1.contact-us'] as $name) {
            $middleware = collect($routes->getByName($name)?->middleware() ?? []);

            $this->assertTrue(
                $middleware->contains(fn ($m) => str_starts_with((string) $m, 'throttle:')),
                "Public route [{$name}] must be throttled."
            );
        }
    }

    public function test_suspended_clinic_policies_are_not_served_via_clinic_cookie(): void
    {
        $activeClinic = Clinic::create([
            'name' => 'عيادة نشطة',
            'doctor_name' => 'د. نشطة عاملة',
            'doctor_phone' => '01066665501',
            'slug' => 'active-policy-clinic',
            'primary_color' => '#0d9488',
            'status' => 'active',
        ]);

        ClinicPolicy::create([
            'clinic_id' => $activeClinic->id,
            'type' => 'contact',
            'title' => 'تواصل معنا',
            'content' => 'قنوات التواصل للعيادة النشطة',
            'meta' => [
                'email' => 'active@clinic.test',
                'phone' => '01066665501',
                'address' => 'القاهرة',
            ],
        ]);

        $suspendedClinic = Clinic::create([
            'name' => 'عيادة موقوفة للمراجعة',
            'doctor_name' => 'د. رشا سامح',
            'doctor_phone' => '01066665502',
            'slug' => 'suspended-policy-clinic',
            'primary_color' => '#7c3aed',
            'status' => 'suspended',
        ]);

        ClinicPolicy::create([
            'clinic_id' => $suspendedClinic->id,
            'type' => 'contact',
            'title' => 'تواصل معنا',
            'content' => 'قنوات التواصل للعيادة الموقوفة',
            'meta' => [
                'email' => 'suspended@clinic.test',
                'phone' => '01066665502',
                'address' => 'عنوان سري',
            ],
        ]);

        // The client forges a clinic hint cookie pointing at the suspended clinic.
        // withCredentials(): a WebView fetch from the app origin sends cookies.
        $response = $this->withCredentials()
            ->withUnencryptedCookie('active_clinic_id', (string) $suspendedClinic->id)
            ->getJson('/api/v1/public/contact-us');

        // Either the platform's own page or a "clinic suspended" refusal: never the clinic's data.
        $this->assertContains($response->status(), [200, 403]);

        // The suspended clinic's data must never be served.
        $body = $response->getContent();
        $this->assertStringNotContainsString('suspended@clinic.test', $body);
        $this->assertStringNotContainsString('عنوان سري', $body);
        $this->assertStringNotContainsString('01066665502', $body);
    }
}
