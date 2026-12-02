<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Laravel\Telescope\Http\Middleware\Authorize;
use Laravel\Telescope\IncomingEntry;
use Laravel\Telescope\Telescope;
use Tests\TestCase;

class TelescopeAndEnvSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_telescope_is_disabled_by_default_and_reverb_has_no_hardcoded_secret_fallback(): void
    {
        $telescopeConfigSource = (string) file_get_contents(config_path('telescope.php'));
        $this->assertStringContainsString("env('TELESCOPE_ENABLED', false)", $telescopeConfigSource);

        $reverbConfigSource = (string) file_get_contents(config_path('reverb.php'));
        $this->assertStringNotContainsString('my_clinic_secret', $reverbConfigSource);
        $this->assertStringNotContainsString('my_clinic_key', $reverbConfigSource);

        $providersSource = (string) file_get_contents(base_path('bootstrap/providers.php'));
        $this->assertStringContainsString('class_exists(Laravel\Telescope\TelescopeApplicationServiceProvider::class)', $providersSource);
    }

    public function test_env_example_uses_safe_defaults_and_contains_no_real_secrets(): void
    {
        $envExample = (string) file_get_contents(base_path('.env.example'));

        $this->assertMatchesRegularExpression('/^APP_ENV=production$/m', $envExample);
        $this->assertMatchesRegularExpression('/^APP_KEY=$/m', $envExample);
        $this->assertMatchesRegularExpression('/^APP_DEBUG=false$/m', $envExample);
        $this->assertMatchesRegularExpression('/^TELESCOPE_ENABLED=false$/m', $envExample);
        $this->assertMatchesRegularExpression('/^SESSION_ENCRYPT=true$/m', $envExample);
        $this->assertMatchesRegularExpression('/^REVERB_APP_ID=$/m', $envExample);
        $this->assertMatchesRegularExpression('/^REVERB_APP_KEY=$/m', $envExample);
        $this->assertMatchesRegularExpression('/^REVERB_APP_SECRET=$/m', $envExample);
        $this->assertMatchesRegularExpression('/^FIREBASE_PROJECT_ID=$/m', $envExample);
        $this->assertMatchesRegularExpression('/^VITE_FIREBASE_API_KEY=$/m', $envExample);
        $this->assertMatchesRegularExpression('/^VITE_FIREBASE_APP_ID=$/m', $envExample);
        $this->assertMatchesRegularExpression('/^VITE_FIREBASE_VAPID_KEY=$/m', $envExample);

        $this->assertStringNotContainsString('jsYavPAAVfQ3U2Xp7hRYGUrufpwXErYvxsktfhZXkHY', $envExample);
        $this->assertStringNotContainsString('my_clinic_secret', $envExample);
        $this->assertStringNotContainsString('AIzaSyA_', $envExample);
    }

    public function test_telescope_denies_guests_non_super_admins_and_suspended_super_admins_even_in_local_environment(): void
    {
        $regularUser = User::factory()->create([
            'email' => 'user@example.test',
            'is_super_admin' => false,
            'is_suspended' => false,
        ]);

        $suspendedSuperAdmin = User::factory()->rootAdmin()->create([
            'email' => 'suspended-admin@example.test',
            'is_super_admin' => true,
            'is_suspended' => true,
        ]);

        foreach (['local', 'production'] as $env) {
            app()->detectEnvironment(fn () => $env);

            $guestRequest = Request::create('/telescope', 'GET');
            $guestRequest->setUserResolver(fn () => null);
            $this->assertFalse(Telescope::check($guestRequest), "Guest should be denied in {$env}");

            $regularRequest = Request::create('/telescope', 'GET');
            $regularRequest->setUserResolver(fn () => $regularUser);
            $this->assertFalse(Telescope::check($regularRequest), "Regular user should be denied in {$env}");

            $suspendedRequest = Request::create('/telescope', 'GET');
            $suspendedRequest->setUserResolver(fn () => $suspendedSuperAdmin);
            $this->assertFalse(Telescope::check($suspendedRequest), "Suspended super admin should be denied in {$env}");
        }
    }

    public function test_telescope_allows_active_super_admin_and_respects_optional_email_allowlist(): void
    {
        $superAdmin = User::factory()->rootAdmin()->create([
            'email' => 'superadmin@dlinic.test',
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $otherSuperAdmin = User::factory()->rootAdmin()->create([
            'email' => 'other-admin@dlinic.test',
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        foreach (['local', 'production'] as $env) {
            app()->detectEnvironment(fn () => $env);
            config(['telescope.allowed_emails' => '']);

            $request = Request::create('/telescope', 'GET');
            $request->setUserResolver(fn () => $superAdmin);
            $this->assertTrue(Telescope::check($request), "Active super admin should be allowed in {$env}");

            config(['telescope.allowed_emails' => 'superadmin@dlinic.test']);

            $otherRequest = Request::create('/telescope', 'GET');
            $otherRequest->setUserResolver(fn () => $otherSuperAdmin);
            $this->assertFalse(Telescope::check($otherRequest), "Unlisted super admin should be denied when allowlist is set in {$env}");
            $this->assertTrue(Telescope::check($request), "Allowlisted super admin should be allowed in {$env}");
        }
    }

    public function test_telescope_authorize_middleware_returns_403_for_unauthorized_and_200_for_super_admin_in_local(): void
    {
        app()->detectEnvironment(fn () => 'local');

        $middleware = new Authorize();
        $regularUser = User::factory()->create(['is_super_admin' => false, 'is_suspended' => false]);
        $superAdmin = User::factory()->rootAdmin()->create(['is_super_admin' => true, 'is_suspended' => false]);

        $guestRequest = Request::create('/telescope', 'GET');
        $guestRequest->setUserResolver(fn () => null);

        $guestAborted = false;
        try {
            $middleware->handle($guestRequest, fn () => response('ok', 200));
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $guestAborted = $e->getStatusCode() === 403;
        }
        $this->assertTrue($guestAborted);

        $regularRequest = Request::create('/telescope', 'GET');
        $regularRequest->setUserResolver(fn () => $regularUser);

        $regularAborted = false;
        try {
            $middleware->handle($regularRequest, fn () => response('ok', 200));
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $regularAborted = $e->getStatusCode() === 403;
        }
        $this->assertTrue($regularAborted);

        $adminRequest = Request::create('/telescope', 'GET');
        $adminRequest->setUserResolver(fn () => $superAdmin);
        $response = $middleware->handle($adminRequest, fn () => response('ok', 200));
        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_telescope_hides_sensitive_parameters_headers_and_nested_secrets_even_in_local(): void
    {
        app()->detectEnvironment(fn () => 'local');

        foreach (['password', 'password_confirmation', 'api_key', 'hmac_secret', 'sandbox_api_key', 'sandbox_hmac_secret', 'token', 'access_token', 'otp', '_token'] as $param) {
            $this->assertContains($param, Telescope::$hiddenRequestParameters);
        }

        foreach (['authorization', 'cookie', 'set-cookie', 'x-csrf-token', 'x-xsrf-token', 'x-api-key'] as $header) {
            $this->assertContains($header, Telescope::$hiddenRequestHeaders);
        }

        foreach (['token', 'access_token', 'api_key', 'hmac_secret'] as $responseParam) {
            $this->assertContains($responseParam, Telescope::$hiddenResponseParameters);
        }

        $entry = IncomingEntry::make([
            'headers' => [
                'Authorization' => 'Bearer top-secret-jwt',
                'cookie' => 'laravel_session=secret-cookie',
                'x-api-key' => 'header-secret',
                'accept' => 'application/json',
            ],
            'payload' => [
                'phone' => '01012345678',
                'password' => 'MySecretPass123!',
                'otp_code' => '482910',
                'gateway' => [
                    'api_key' => 'paymob-live-key',
                    'hmac_secret' => 'paymob-hmac-secret',
                ],
            ],
            'response' => [
                'status' => 'ok',
                'message' => 'Authenticated with Bearer inline-jwt-secret',
                'data' => [
                    'access_token' => 'issued-jwt-token',
                    'user_id' => 7,
                ],
            ],
        ]);

        $passes = collect(Telescope::$filterUsing)->every->__invoke($entry);
        $this->assertTrue($passes);

        $serialized = json_encode($entry->content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->assertStringNotContainsString('top-secret-jwt', (string) $serialized);
        $this->assertStringNotContainsString('inline-jwt-secret', (string) $serialized);
        $this->assertStringNotContainsString('secret-cookie', (string) $serialized);
        $this->assertStringNotContainsString('header-secret', (string) $serialized);
        $this->assertStringNotContainsString('MySecretPass123!', (string) $serialized);
        $this->assertStringNotContainsString('482910', (string) $serialized);
        $this->assertStringNotContainsString('paymob-live-key', (string) $serialized);
        $this->assertStringNotContainsString('paymob-hmac-secret', (string) $serialized);
        $this->assertStringNotContainsString('issued-jwt-token', (string) $serialized);

        $this->assertSame('********', $entry->content['headers']['Authorization']);
        $this->assertSame('Authenticated with Bearer ********', $entry->content['response']['message']);
        $this->assertSame('********', $entry->content['headers']['cookie']);
        $this->assertSame('********', $entry->content['payload']['password']);
        $this->assertSame('********', $entry->content['payload']['gateway']['api_key']);
        $this->assertSame('********', $entry->content['payload']['gateway']['hmac_secret']);
        $this->assertSame('********', $entry->content['response']['data']['access_token']);
        $this->assertSame('01012345678', $entry->content['payload']['phone']);
        $this->assertSame(7, $entry->content['response']['data']['user_id']);
    }

    public function test_repeated_provider_registration_keeps_redaction_and_filter_lists_bounded(): void
    {
        $provider = new \App\Providers\TelescopeServiceProvider(app());
        $provider->register();
        $requestCount = count(Telescope::$hiddenRequestParameters);
        $responseCount = count(Telescope::$hiddenResponseParameters);
        for ($iteration = 0; $iteration < 1000; $iteration++) {
            $provider->register();
        }
        $this->assertSame($requestCount, count(Telescope::$hiddenRequestParameters));
        $this->assertSame($responseCount, count(Telescope::$hiddenResponseParameters));
        $this->assertCount(1, Telescope::$filterUsing);
        $this->assertContains('password', Telescope::$hiddenRequestParameters);
        $this->assertContains('access_token', Telescope::$hiddenResponseParameters);
    }
}
