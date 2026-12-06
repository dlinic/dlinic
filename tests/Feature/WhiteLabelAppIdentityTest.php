<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\User;
use App\Support\NativeShellIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Clinic\Models\AppVersion;
use Modules\Clinic\Models\ClinicApp;
use Tests\TestCase;

/**
 * A clinic's own (white-label) app and the shared Dlinic app both load the same
 * backend; the user agent tokens the app adds tell them apart.
 */
class WhiteLabelAppIdentityTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_UA = 'Mozilla/5.0 (Linux; Android 14; wv) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36 NativePHP/Android DlinicApp';

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();

        // The shared Dlinic app's rule; a clinic's app must never be judged by it.
        AppVersion::create([
            'platform' => 'android', 'app_type' => 'patient', 'min_supported_version' => '1.0.0',
            'latest_version' => '9.9.9', 'is_force_update' => false, 'is_active' => true,
            'google_play_url' => 'https://play.google.com/store/apps/details?id=com.dlinic.app',
        ]);
    }

    public function test_user_agent_tokens_are_parsed_strictly(): void
    {
        $identity = NativeShellIdentity::parse(self::BASE_UA.' DlinicShell/1.2.3+45 DlinicPkg/com.dlinic.elamal DlinicClinic/elamal-pediatrics');
        $this->assertNotNull($identity);
        $this->assertSame('com.dlinic.elamal', $identity->package);
        $this->assertSame('1.2.3', $identity->version);
        $this->assertSame(45, $identity->build);
        $this->assertSame('elamal-pediatrics', $identity->clinicSlug);

        $workspace = NativeShellIdentity::parse(self::BASE_UA.' DlinicShell/2.0.0 DlinicPkg/com.dlinic.app');
        $this->assertNull($workspace->clinicSlug);
        $this->assertNull($workspace->build);

        $this->assertNull(NativeShellIdentity::parse(self::BASE_UA));
        $this->assertNull(NativeShellIdentity::parse(self::BASE_UA.' DlinicShell/1.0.0'));
        $this->assertNull(NativeShellIdentity::parse(self::BASE_UA.' DlinicShell/1.0.0 DlinicPkg/Com.Bad..pkg'));
        $this->assertNull(NativeShellIdentity::parse(self::BASE_UA.' DlinicShell/1.0.0x DlinicPkg/com.dlinic.app'));
    }

    public function test_clinic_app_update_follows_its_own_published_version_and_store(): void
    {
        $clinic = $this->clinic('elamal', 'white_label');
        $this->clinicApp($clinic, 'com.dlinic.elamal', ['version' => '1.3.0', 'status' => 'published']);

        $data = $this->versionCheck('DlinicShell/1.0.0+3 DlinicPkg/com.dlinic.elamal DlinicClinic/elamal', '5.0.0');

        $this->assertTrue($data['update_available']);
        $this->assertFalse($data['force_update']);
        $this->assertSame('1.0.0', $data['client_version'], 'The installed version must come from the app, not the page.');
        $this->assertSame('1.3.0', $data['latest_version']);
        $this->assertSame('https://play.google.com/store/apps/details?id=com.dlinic.elamal', $data['store_url']);
        $this->assertStringContainsString('تطبيق مجمع elamal', (string) $data['title']);

        $current = $this->versionCheck('DlinicShell/1.3.0+4 DlinicPkg/com.dlinic.elamal DlinicClinic/elamal');
        $this->assertFalse($current['update_available']);
    }

    public function test_clinic_app_build_that_is_not_live_in_the_store_offers_no_update(): void
    {
        $clinic = $this->clinic('elamal', 'white_label');
        $this->clinicApp($clinic, 'com.dlinic.elamal', ['version' => '1.3.0', 'status' => 'ready']);

        $data = $this->versionCheck('DlinicShell/1.0.0+3 DlinicPkg/com.dlinic.elamal DlinicClinic/elamal');

        $this->assertFalse($data['update_available']);
        $this->assertFalse($data['force_update']);
    }

    public function test_workspace_app_keeps_the_shared_rule_but_reports_its_installed_version(): void
    {
        $data = $this->versionCheck('DlinicShell/1.0.0+2 DlinicPkg/com.dlinic.app', '9.9.9');

        $this->assertTrue($data['update_available']);
        $this->assertSame('1.0.0', $data['client_version']);
        $this->assertSame('9.9.9', $data['latest_version']);
        $this->assertSame('https://play.google.com/store/apps/details?id=com.dlinic.app', $data['store_url']);
    }

    public function test_a_package_cannot_claim_another_clinic(): void
    {
        $elamal = $this->clinic('elamal', 'white_label');
        $this->clinic('other', 'white_label');
        $this->clinicApp($elamal, 'com.dlinic.elamal', ['version' => '1.3.0', 'status' => 'published']);

        $data = $this->versionCheck('DlinicShell/1.0.0 DlinicPkg/com.dlinic.elamal DlinicClinic/other');

        $this->assertSame('9.9.9', $data['latest_version'], 'A mismatched pair falls back to the shared rule.');
    }

    public function test_clinic_app_shows_its_clinic_branding_and_the_shared_app_shows_dlinic(): void
    {
        $this->clinic('first-white-label', 'white_label', ['name' => 'عيادة أخرى', 'logo' => 'clinics/other.png']);
        $clinic = $this->clinic('elamal', 'white_label', ['logo' => 'clinics/elamal-logo.png']);
        $this->clinicApp($clinic, 'com.dlinic.elamal', ['version' => '1.0.0', 'status' => 'ready']);

        $this->withHeader('User-Agent', self::BASE_UA.' DlinicShell/1.0.0 DlinicPkg/com.dlinic.elamal DlinicClinic/elamal')
            ->get('/mobile/onboarding')
            ->assertOk()
            ->assertSee(asset('storage/clinics/elamal-logo.png'), false)
            ->assertSee('د. elamal')
            ->assertDontSee(asset('storage/clinics/other.png'), false)
            ->assertSee('<meta name="app-version" content="1.0.0">', false);

        $this->assertNotSame('white_label', config('clinicapps.app_mode'), 'The clinic lock must not outlive its request.');

        $this->withHeader('User-Agent', self::BASE_UA.' DlinicShell/1.0.0 DlinicPkg/com.dlinic.app')
            ->get('/mobile/onboarding')
            ->assertOk()
            ->assertSee(asset('images/dlinic/Dlinic_Symbol_Transparent.png'), false)
            ->assertDontSee(asset('storage/clinics/elamal-logo.png'), false);
    }

    /** @return array<string, mixed> */
    private function versionCheck(string $tokens, string $pageVersion = '1.0.0'): array
    {
        return $this->withHeader('User-Agent', self::BASE_UA.' '.$tokens)
            ->getJson('/api/v1/app/version-check?platform=android&app_type=patient&version='.$pageVersion)
            ->assertOk()
            ->json('data');
    }

    private function clinic(string $slug, string $appType, array $attributes = []): Clinic
    {
        return Clinic::create(array_merge([
            'user_id' => $this->owner->id,
            'name' => 'مجمع '.$slug,
            'slug' => $slug,
            'doctor_name' => 'د. '.$slug,
            'primary_color' => '#0ea5e9',
            'secondary_color' => '#0284c7',
            'doctor_phone' => '0101234'.random_int(1000, 9999),
            'app_type' => $appType,
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
            'workspace_qr_token' => Str::random(48),
            'workspace_short_code' => strtoupper(Str::random(6)),
        ], $attributes));
    }

    private function clinicApp(Clinic $clinic, string $package, array $attributes): ClinicApp
    {
        return ClinicApp::withoutGlobalScopes()->create(array_merge([
            'clinic_id' => $clinic->id,
            'app_name' => 'تطبيق '.$clinic->name,
            'app_mode' => 'white_label',
            'primary_color' => '#0ea5e9',
            'secondary_color' => '#0284c7',
            'android_package_name' => $package,
            'google_play_url' => 'https://play.google.com/store/apps/details?id='.$package,
        ], $attributes));
    }
}
