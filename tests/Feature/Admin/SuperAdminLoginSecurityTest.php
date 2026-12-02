<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Tests\TestCase;

class SuperAdminLoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_FAILURE_MESSAGE = 'admin.messages.login_failed';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);
    }

    public function test_guest_can_view_admin_login_page_and_super_admin_can_login_with_email_or_phone(): void
    {
        $admin = User::factory()->rootAdmin()->create([
            'email' => 'superadmin@example.test',
            'phone' => '01099887766',
            'password' => Hash::make('StrongPass123!'),
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $this->get(route('admin.login'))->assertOk();

        $this->from(route('admin.login'))
            ->post(route('admin.post.login'), [
                'login' => 'superadmin@example.test',
                'password' => 'StrongPass123!',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'web');

        $this->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));
        $this->assertGuest('web');

        $this->from(route('admin.login'))
            ->post(route('admin.post.login'), [
                'login' => '01099887766',
                'password' => 'StrongPass123!',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'web');
    }

    public function test_login_prevents_user_role_and_status_enumeration_with_uniform_response(): void
    {
        $regularUser = User::factory()->create([
            'email' => 'doctor@example.test',
            'password' => Hash::make('ValidPass123!'),
            'is_super_admin' => false,
            'is_suspended' => false,
        ]);

        $suspendedAdmin = User::factory()->rootAdmin()->create([
            'email' => 'suspended@example.test',
            'password' => Hash::make('ValidPass123!'),
            'is_super_admin' => true,
            'is_suspended' => true,
        ]);

        $activeAdmin = User::factory()->rootAdmin()->create([
            'email' => 'active@example.test',
            'password' => Hash::make('ValidPass123!'),
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $cases = [
            ['login' => 'nonexistent@example.test', 'password' => 'AnyPass123!'],
            ['login' => $activeAdmin->email, 'password' => 'WrongPass123!'],
            ['login' => $regularUser->email, 'password' => 'ValidPass123!'],
            ['login' => $suspendedAdmin->email, 'password' => 'ValidPass123!'],
        ];

        foreach ($cases as $index => $payload) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => "10.0.0." . ($index + 1)])
                ->from(route('admin.login'))
                ->post(route('admin.post.login'), $payload);

            $response->assertRedirect(route('admin.login'));
            $response->assertSessionHasErrors([
                'login' => __(self::GENERIC_FAILURE_MESSAGE),
            ]);
            $this->assertGuest('web');
        }
    }

    public function test_login_regenerates_session_and_logout_invalidates_session_and_regenerates_token(): void
    {
        $admin = User::factory()->rootAdmin()->create([
            'email' => 'session.admin@example.test',
            'password' => Hash::make('SessionPass123!'),
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $this->get(route('admin.login'))->assertOk();
        $sessionIdBeforeLogin = session()->getId();

        $this->from(route('admin.login'))
            ->post(route('admin.post.login'), [
                'login' => $admin->email,
                'password' => 'SessionPass123!',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'web');
        $sessionIdAfterLogin = session()->getId();
        $this->assertNotSame($sessionIdBeforeLogin, $sessionIdAfterLogin);

        session()->put('admin_marker', 'sensitive_value');
        $tokenBeforeLogout = session()->token();

        $this->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('web');
        $this->assertNotSame($sessionIdAfterLogin, session()->getId());
        $this->assertNotSame($tokenBeforeLogout, session()->token());
        $this->assertNull(session()->get('admin_marker'));
    }

    public function test_rate_limiter_counts_non_super_admin_and_suspended_attempts_and_scopes_by_ip(): void
    {
        $regularUser = User::factory()->create([
            'email' => 'regular.enum@example.test',
            'password' => Hash::make('ValidPass123!'),
            'is_super_admin' => false,
            'is_suspended' => false,
        ]);

        $admin = User::factory()->rootAdmin()->create([
            'email' => 'target.admin@example.test',
            'password' => Hash::make('TargetPass123!'),
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        // Even non-super-admin accounts must increment the rate limiter and get throttled.
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.168.10.50'])
                ->from(route('admin.login'))
                ->post(route('admin.post.login'), [
                    'login' => $regularUser->email,
                    'password' => 'ValidPass123!',
                ])
                ->assertRedirect(route('admin.login'))
                ->assertSessionHasErrors(['login' => __(self::GENERIC_FAILURE_MESSAGE)]);
        }

        $throttled = $this->withServerVariables(['REMOTE_ADDR' => '192.168.10.50'])
            ->from(route('admin.login'))
            ->post(route('admin.post.login'), [
                'login' => $regularUser->email,
                'password' => 'ValidPass123!',
            ]);

        $throttled->assertRedirect(route('admin.login'));
        $errors = session('errors')->get('login');
        $this->assertStringContainsString(explode(':seconds', __('admin.messages.login_throttled'))[0], $errors[0]);

        // An attacker locking out target.admin from IP A must not lock out the real admin from IP B.
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.168.20.10'])
                ->from(route('admin.login'))
                ->post(route('admin.post.login'), [
                    'login' => $admin->email,
                    'password' => 'WrongPass123!',
                ])
                ->assertRedirect(route('admin.login'));
        }

        $this->withServerVariables(['REMOTE_ADDR' => '192.168.20.99'])
            ->from(route('admin.login'))
            ->post(route('admin.post.login'), [
                'login' => $admin->email,
                'password' => 'TargetPass123!',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'web');
    }

    public function test_ip_rate_limit_blocks_password_spraying_across_distinct_accounts_and_route_throttle_blocks_flood(): void
    {
        $attackerIp = '172.16.0.88';

        // 15 failed attempts across distinct emails hit the per-IP service limit.
        for ($i = 1; $i <= 15; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
                ->from(route('admin.login'))
                ->post(route('admin.post.login'), [
                    'login' => "probe{$i}@example.test",
                    'password' => 'SprayPass123!',
                ])
                ->assertRedirect(route('admin.login'))
                ->assertSessionHasErrors(['login' => __(self::GENERIC_FAILURE_MESSAGE)]);
        }

        // 16th attempt on a brand-new email is blocked by the IP limiter before touching DB.
        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->from(route('admin.login'))
            ->post(route('admin.post.login'), [
                'login' => 'brandnew@example.test',
                'password' => 'SprayPass123!',
            ])
            ->assertRedirect(route('admin.login'));

        $errors = session('errors')->get('login');
        $this->assertStringContainsString(explode(':seconds', __('admin.messages.login_throttled'))[0], $errors[0]);

        // Requests 17..20 are still under the 20/min route throttle; 21st request hits HTTP 429.
        for ($i = 17; $i <= 20; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
                ->from(route('admin.login'))
                ->post(route('admin.post.login'), [
                    'login' => "flood{$i}@example.test",
                    'password' => 'SprayPass123!',
                ])
                ->assertRedirect(route('admin.login'));
        }

        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->from(route('admin.login'))
            ->post(route('admin.post.login'), [
                'login' => 'flood21@example.test',
                'password' => 'SprayPass123!',
            ])
            ->assertStatus(429);

        RateLimiter::clear('admin-login-ip:' . $attackerIp);
    }

    public function test_guest_middleware_redirects_authenticated_users_away_from_admin_login_routes(): void
    {
        $admin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $regularUser = User::factory()->create([
            'is_super_admin' => false,
            'is_suspended' => false,
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin, 'web')
            ->post(route('admin.post.login'), [
                'login' => $admin->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($regularUser, 'web')
            ->get(route('admin.login'))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($regularUser, 'web')
            ->post(route('admin.post.login'), [
                'login' => $regularUser->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('dashboard'));
    }

    public function test_non_string_login_payload_is_rejected_by_validation_without_server_error(): void
    {
        $this->from(route('admin.login'))
            ->post(route('admin.post.login'), [
                'login' => ['nested' => 'array'],
                'password' => ['nested' => 'array'],
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['login', 'password']);

        $this->assertGuest('web');
    }
}
