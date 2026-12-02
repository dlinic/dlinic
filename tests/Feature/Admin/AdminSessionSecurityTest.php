<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Services\Admin\TwoFactorAuthenticationService;
use App\Support\AdminSessionSecurity;
use App\Support\UserSessionSecurity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Laravel\Telescope\Http\Middleware\Authorize;
use Laravel\Telescope\Telescope;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminSessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXP';

    private const RECOVERY_CODE = 'ABCDE-12345';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
    }

    private function twoFactorAdmin(): User
    {
        $admin = User::factory()->rootAdmin()->create()->forceFill([
            'two_factor_secret' => Crypt::encryptString(self::SECRET),
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode([Hash::make(self::RECOVERY_CODE)])),
        ]);
        $admin->save();

        return $admin;
    }

    private function bindAdminSession(User $admin, bool $verified = false): void
    {
        $this->actingAs($admin, 'web');
        $request = Request::create('/');
        $request->setLaravelSession(app('session.store'));
        UserSessionSecurity::bind($admin, $request);
        if ($verified) {
            AdminSessionSecurity::markTwoFactorVerified($admin, $request);
        }
    }

    public static function challengeCodes(): array
    {
        return [['totp'], ['recovery']];
    }

    #[DataProvider('challengeCodes')]
    public function test_public_login_keeps_admin_guest_until_second_factor_succeeds(string $kind): void
    {
        $admin = $this->twoFactorAdmin();
        $response = $this->withSession([
            'admin_2fa_verified_user_id' => $admin->id,
            'admin_2fa_setup_secret' => 'stale-secret',
        ])->post('/login', ['email' => $admin->email, 'password' => 'password', 'remember' => '1']);

        $response->assertRedirect(route('admin.two-factor.challenge'))
            ->assertSessionHas('admin_2fa_pending.user_id', $admin->id)
            ->assertSessionHas('admin_2fa_pending.remember', true)
            ->assertSessionMissing('admin_2fa_verified_user_id')
            ->assertSessionMissing('admin_2fa_setup_secret');
        $this->assertGuest('web');
        $this->get(route('admin.two-factor.challenge'))->assertOk();
        $this->patch('/profile', ['name' => 'Attacker', 'email' => 'attacker@example.test'])->assertRedirect(route('login'));
        $this->assertSame($admin->email, $admin->fresh()->email);

        $code = $kind === 'totp'
            ? app(TwoFactorAuthenticationService::class)->currentCode(self::SECRET)
            : self::RECOVERY_CODE;
        $this->post(route('admin.two-factor.verify'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('admin_2fa_verified_user_id', $admin->id)
            ->assertSessionMissing('admin_2fa_pending');
        $this->assertAuthenticatedAs($admin, 'web');
        $this->get(route('admin.profile.edit'))->assertOk();
        $this->post('/logout')->assertRedirect('/')->assertSessionMissing('admin_2fa_verified_user_id');
        $this->assertGuest('web');
    }

    public function test_public_login_rejects_suspended_admin_and_bad_password_without_creating_pending_state(): void
    {
        $admin = $this->twoFactorAdmin();
        $this->post('/login', ['email' => $admin->email, 'password' => 'incorrect'])
            ->assertSessionHasErrors('email')->assertSessionMissing('admin_2fa_pending');
        $admin->forceFill(['is_suspended' => true])->save();
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('email')->assertSessionMissing('admin_2fa_pending');
        $this->assertGuest('web');
    }

    public function test_admin_without_two_factor_can_use_public_login_and_is_sent_to_panel(): void
    {
        $admin = User::factory()->rootAdmin()->create();
        $this->withSession(['admin_2fa_verified_user_id' => 999, 'admin_2fa_setup_secret' => 'stale'])
            ->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionMissing('admin_2fa_verified_user_id')->assertSessionMissing('admin_2fa_setup_secret');
        $this->assertAuthenticatedAs($admin, 'web');
    }

    public static function protectedRequests(): array
    {
        return [
            ['GET', '/profile', false],
            ['PATCH', '/profile', false],
            ['DELETE', '/profile', false],
            ['GET', '/dashboard', false],
            ['GET', '/verify-email', false],
            ['POST', '/email/verification-notification', true],
            ['PUT', '/password', true],
            ['POST', '/confirm-password', true],
            ['PATCH', '/profile', true],
        ];
    }

    #[DataProvider('protectedRequests')]
    public function test_existing_unverified_admin_session_is_rejected_across_general_web_routes(string $method, string $uri, bool $json): void
    {
        $admin = $this->twoFactorAdmin();
        $this->bindAdminSession($admin);
        $this->withSession(['admin_2fa_verified_user_id' => $admin->id + 1]);
        $data = ['name' => 'Attacker', 'email' => 'attacker@example.test', 'password' => 'password'];
        $response = $json ? $this->json($method, $uri, $data) : $this->call($method, $uri, $data);
        $json ? $response->assertForbidden() : $response->assertRedirect(route('admin.two-factor.challenge'));
        $response->assertSessionHas('admin_2fa_pending.user_id', $admin->id)->assertSessionMissing('admin_2fa_verified_user_id');
        $this->assertGuest('web');
        $this->assertSame($admin->email, $admin->fresh()->email);
        $this->assertSame($admin->name, $admin->fresh()->name);
    }

    #[DataProvider('protectedRequests')]
    public function test_suspension_revokes_even_verified_sessions_on_general_web_routes(string $method, string $uri, bool $json): void
    {
        $admin = $this->twoFactorAdmin()->forceFill(['is_suspended' => true]);
        $admin->save();
        $this->bindAdminSession($admin, true);
        $data = ['name' => 'Attacker', 'email' => 'attacker@example.test', 'password' => 'password'];
        $response = $json ? $this->json($method, $uri, $data) : $this->call($method, $uri, $data);
        $json ? $response->assertForbidden() : $response->assertRedirect(route('admin.login'));
        $response->assertSessionMissing('admin_2fa_verified_user_id')->assertSessionMissing('admin_2fa_pending');
        $this->assertGuest('web');
        $this->assertSame($admin->email, $admin->fresh()->email);
    }

    public function test_remember_cookie_does_not_replace_two_factor_verification(): void
    {
        $admin = $this->twoFactorAdmin();
        $guard = auth('web');
        $this->withCookie($guard->getRecallerName(), $admin->id.'|'.$admin->remember_token.'|'.$admin->password)
            ->get('/profile')->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest('web');
    }

    public function test_verified_admin_must_use_panel_profile_and_confirm_password_to_change_email(): void
    {
        $admin = $this->twoFactorAdmin();
        $this->bindAdminSession($admin, true);
        $this->get('/profile')->assertRedirect(route('admin.profile.edit'));
        $this->patch('/profile', ['name' => 'Attacker', 'email' => 'attacker@example.test'])->assertForbidden();
        $this->delete('/profile', ['password' => 'password'])->assertForbidden();

        $data = ['name' => $admin->name, 'email' => 'changed@example.test', 'phone' => $admin->phone];
        $this->put(route('admin.profile.update'), $data)->assertSessionHasErrors('old_password');
        $this->put(route('admin.profile.update'), $data + ['old_password' => 'incorrect'])->assertSessionHasErrors('old_password');
        $this->assertSame($admin->email, $admin->fresh()->email);
        $this->put(route('admin.profile.update'), $data + ['old_password' => 'password'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.profile.edit'));
        $this->assertSame($data['email'], $admin->fresh()->email);
        $this->assertNull($admin->fresh()->email_verified_at);
        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_public_and_admin_login_share_admin_password_attempt_limits(): void
    {
        $admin = $this->twoFactorAdmin();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $admin->email, 'password' => 'incorrect'])->assertSessionHasErrors('email');
        }
        $this->post(route('admin.post.login'), ['login' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('login')->assertSessionMissing('admin_2fa_pending');
        $this->assertGuest('web');
    }

    public function test_admin_suspended_between_password_and_second_factor_cannot_complete_login(): void
    {
        $admin = $this->twoFactorAdmin();
        $this->post('/login', ['email' => $admin->email, 'password' => 'password']);
        $admin->forceFill(['is_suspended' => true])->save();
        $this->post(route('admin.two-factor.verify'), ['code' => self::RECOVERY_CODE])
            ->assertRedirect(route('admin.login'))->assertSessionMissing('admin_2fa_pending');
        $this->assertGuest('web');
    }

    public function test_public_login_challenge_rejects_bad_codes_throttles_attempts_and_expires(): void
    {
        $admin = $this->twoFactorAdmin();
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.two-factor.challenge'));
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.two-factor.verify'), ['code' => 'invalid-code'])
                ->assertSessionHasErrors('code');
            $this->assertGuest('web');
        }
        $this->post(route('admin.two-factor.verify'), ['code' => self::RECOVERY_CODE])
            ->assertSessionHasErrors('code')->assertSessionMissing('admin_2fa_verified_user_id');
        $this->assertGuest('web');

        $this->travel(11)->minutes();
        $this->get(route('admin.two-factor.challenge'))
            ->assertRedirect(route('admin.login'))->assertSessionMissing('admin_2fa_pending');
        $this->assertGuest('web');
    }

    public function test_telescope_requires_matching_verified_session_in_every_environment(): void
    {
        $admin = $this->twoFactorAdmin();
        foreach (['local', 'production'] as $environment) {
            app()->detectEnvironment(fn () => $environment);
            config(['telescope.allowed_emails' => '']);
            $request = Request::create('/telescope');
            $request->setUserResolver(fn () => $admin);
            $this->assertFalse(Telescope::check($request));
            $request->setLaravelSession(app('session.store'));
            $request->session()->forget('admin_2fa_verified_user_id');
            $this->assertFalse(Telescope::check($request));
            $request->session()->put('admin_2fa_verified_user_id', $admin->id + 1);
            $this->assertFalse(Telescope::check($request));
            AdminSessionSecurity::markTwoFactorVerified($admin, $request);
            $this->assertTrue(Telescope::check($request));
            $this->assertTrue(Gate::forUser($admin)->check('viewTelescope', [$request]));
            config(['telescope.allowed_emails' => 'someone-else@example.test']);
            $this->assertFalse(Telescope::check($request));
            config(['telescope.allowed_emails' => '']);
            $admin->is_suspended = true;
            $this->assertFalse(Telescope::check($request));
            $admin->is_suspended = false;
        }
    }

    public function test_telescope_http_middleware_blocks_incomplete_sessions_and_allows_verified_admins(): void
    {
        Route::middleware(['web', Authorize::class])->get('/_security/telescope', fn () => response('authorized'));
        $admin = $this->twoFactorAdmin();
        $this->bindAdminSession($admin);
        $this->getJson('/_security/telescope')->assertForbidden();
        $this->assertGuest('web');

        $this->bindAdminSession($admin, true);
        $this->getJson('/_security/telescope')->assertOk()->assertSee('authorized');
    }
}
