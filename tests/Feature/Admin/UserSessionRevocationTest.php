<?php

namespace Tests\Feature\Admin;

use App\Models\AdminSession;
use App\Models\User;
use App\Services\Admin\SuperAdminManagementService;
use App\Support\AdminSessionSecurity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserSessionRevocationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
    }

    private function browser(array $state = []): void
    {
        $this->app['auth']->forgetGuards();
        $this->startSession();
        session()->invalidate();
        $this->withSession($state);
        $this->defaultCookies = [];
    }

    private function login(User $user, string $password = 'password'): array
    {
        $this->browser();
        $this->post('/login', ['email' => $user->email, 'password' => $password])
            ->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user, 'web');

        return session()->all();
    }

    public static function passwordEndpoints(): array
    {
        return [['public-admin'], ['panel'], ['public-user']];
    }

    #[DataProvider('passwordEndpoints')]
    public function test_password_change_revokes_other_browser_but_keeps_current_browser(string $endpoint): void
    {
        $user = $endpoint === 'public-user' ? User::factory()->create() : User::factory()->rootAdmin()->create();
        $stolen = $this->login($user);
        $this->login($user);
        $oldVersion = $user->security_version;
        $oldToken = $user->fresh()->remember_token;
        $oldSessionId = session()->getId();
        $payload = $endpoint === 'panel'
            ? ['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'old_password' => 'password', 'password' => 'Changed123!']
            : ['current_password' => 'password', 'password' => 'Changed123!', 'password_confirmation' => 'Changed123!'];
        $this->put($endpoint === 'panel' ? route('admin.profile.update') : '/password', $payload)->assertSessionHasNoErrors();
        $current = session()->all();
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertNotSame($oldVersion, $user->fresh()->security_version);
        $this->assertNotSame($oldToken, $user->fresh()->remember_token);
        $this->assertTrue(Hash::check('Changed123!', $user->fresh()->password));
        $this->browser($stolen);
        $this->get($user->isSuperAdmin() ? route('admin.profile.edit') : '/profile')
            ->assertRedirect(route($user->isSuperAdmin() ? 'admin.login' : 'login'));
        $this->assertGuest('web');
        $this->browser($current);
        $this->get($user->isSuperAdmin() ? route('admin.profile.edit') : '/profile')->assertOk();
    }

    public function test_failed_password_change_does_not_revoke_any_session(): void
    {
        $user = User::factory()->rootAdmin()->create();
        $stolen = $this->login($user);
        $this->login($user);
        $version = $user->fresh()->security_version;
        $this->put('/password', ['current_password' => 'wrong', 'password' => 'Changed123!', 'password_confirmation' => 'Changed123!'])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->assertSame($version, $user->fresh()->security_version);
        $this->browser($stolen);
        $this->get(route('admin.profile.edit'))->assertOk();
    }

    public function test_password_reset_revokes_all_browsers_and_old_remember_cookie(): void
    {
        $user = User::factory()->rootAdmin()->create(['remember_token' => 'original-remember-token']);
        $first = $this->login($user);
        $second = $this->login($user);
        $recallerName = auth('web')->getRecallerName();
        $recaller = $user->id.'|'.$user->fresh()->remember_token.'|'.auth('web')->hashPasswordForCookie($user->password);
        $this->browser();
        $token = Password::createToken($user);
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'Reset123!', 'password_confirmation' => 'Reset123!'])
            ->assertRedirect(route('login'))->assertSessionHasNoErrors();
        foreach ([$first, $second] as $browser) {
            $this->browser($browser);
            $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
        }
        $this->browser();
        $this->withCookie($recallerName, $recaller)->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
        $this->assertGuest('web');
        $this->login($user->fresh(), 'Reset123!');
        $this->get(route('admin.profile.edit'))->assertOk();
    }

    public function test_management_password_reset_and_suspend_reactivate_never_restore_old_sessions(): void
    {
        $root = User::factory()->rootAdmin()->create();
        $target = User::factory()->rootAdmin()->create();
        $snapshot = $this->login($target);
        app(SuperAdminManagementService::class)->update($target, ['password' => 'ResetByRoot123!'], $root);
        $this->browser($snapshot);
        $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
        $snapshot = $this->login($target->fresh(), 'ResetByRoot123!');
        app(SuperAdminManagementService::class)->update($target->fresh(), ['suspended' => true], $root);
        app(SuperAdminManagementService::class)->update($target->fresh(), ['suspended' => false], $root);
        $this->browser($snapshot);
        $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
    }

    public function test_pending_two_factor_password_proof_is_invalid_after_password_change(): void
    {
        $user = User::factory()->rootAdmin()->create();
        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode([Hash::make('ABCD-EFGH')])),
        ])->save();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('admin.two-factor.challenge'));
        $user->update(['password' => 'Changed123!']);
        $this->post(route('admin.two-factor.verify'), ['code' => 'ABCD-EFGH'])
            ->assertRedirect(route('admin.login'))->assertSessionMissing('admin_2fa_pending');
        $this->assertGuest('web');
        $this->assertCount(1, $user->fresh()->decryptedRecoveryCodeHashes());
    }

    public function test_user_id_only_two_factor_marker_is_rejected_and_security_version_is_not_mass_assignable(): void
    {
        $user = User::factory()->rootAdmin()->create();
        $user->forceFill(['two_factor_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'), 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($user)->withSession(['admin_2fa_verified_user_id' => $user->id]);
        $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertNotContains('security_version', $user->getFillable());
        $this->assertArrayNotHasKey('security_version', $user->toArray());
        $request = Request::create('/');
        $request->setLaravelSession(session()->driver());
        AdminSessionSecurity::markTwoFactorVerified($user, $request);
        $this->assertTrue(AdminSessionSecurity::hasVerifiedTwoFactor($user, $request));
        $user->update(['password' => 'Changed123!']);
        $this->assertFalse(AdminSessionSecurity::hasVerifiedTwoFactor($user, $request));
    }

    public function test_legacy_session_with_no_security_binding_cannot_be_silently_upgraded(): void
    {
        $user = User::factory()->rootAdmin()->create();
        $snapshot = $this->login($user);
        unset($snapshot['auth_security_version']);
        $this->browser($snapshot);
        $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_list_and_revoke_a_specific_session_without_revoking_current_session(): void
    {
        $user = User::factory()->rootAdmin()->create(['remember_token' => 'remember-before-revoke']);
        $other = $this->login($user);
        $record = AdminSession::where('token_hash', hash('sha256', $other['admin_session_token']))->firstOrFail();
        $this->login($user);
        $this->get(route('admin.sessions.index'))->assertOk()->assertSee($record->ip_address)
            ->assertDontSee($other['admin_session_token'])->assertDontSee($record->token_hash);
        $this->delete(route('admin.sessions.destroy', $record->id), ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertNull($record->fresh()->revoked_at);
        $this->delete(route('admin.sessions.destroy', $record->id), ['current_password' => 'password'])->assertRedirect();
        $current = session()->all();
        $this->assertNotNull($record->fresh()->revoked_at);
        $this->assertNotSame('remember-before-revoke', $user->fresh()->remember_token);
        $this->browser($other);
        $this->getJson(route('admin.profile.edit'))->assertUnauthorized();
        $this->browser($current);
        $this->get(route('admin.profile.edit'))->assertOk();
    }

    public function test_end_other_sessions_uses_laravel_revocation_and_keeps_current_session(): void
    {
        $user = User::factory()->rootAdmin()->create();
        $other = $this->login($user);
        $this->login($user);
        $this->post(route('admin.sessions.others'), ['current_password' => 'password'])->assertRedirect();
        $current = session()->all();
        $this->browser($other);
        $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
        $this->browser($current);
        $this->get(route('admin.profile.edit'))->assertOk();
        $this->get(route('admin.sessions.index'))->assertOk()->assertViewHas('sessions', fn ($sessions) => $sessions->total() === 1);
    }

    public function test_non_root_admin_cannot_list_or_revoke_another_admins_sessions(): void
    {
        $owner = User::factory()->rootAdmin()->create();
        $this->login($owner);
        $record = AdminSession::firstOrFail();
        $restricted = User::factory()->create(['is_super_admin' => true]);
        $this->login($restricted);
        $this->get(route('admin.sessions.index'))->assertOk()->assertDontSee($record->id);
        $this->get(route('admin.sessions.index', ['all' => 1]))->assertForbidden();
        $this->delete(route('admin.sessions.destroy', $record->id), ['current_password' => 'password'])->assertForbidden();
        $this->assertNull($record->fresh()->revoked_at);
    }

    public function test_root_can_review_and_end_another_admins_session(): void
    {
        $target = User::factory()->rootAdmin()->create();
        $snapshot = $this->login($target);
        $record = AdminSession::firstOrFail();
        $root = User::factory()->rootAdmin()->create();
        $this->login($root);
        $this->get(route('admin.sessions.index', ['all' => 1]))->assertOk()->assertSee($target->name);
        $this->delete(route('admin.sessions.destroy', $record->id), ['current_password' => 'password'])->assertRedirect();
        $this->browser($snapshot);
        $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
    }

    public function test_non_sensitive_profile_update_keeps_security_version_and_other_sessions(): void
    {
        $user = User::factory()->rootAdmin()->create();
        $other = $this->login($user);
        $this->login($user);
        $version = $user->fresh()->security_version;
        $this->put(route('admin.profile.update'), ['name' => 'Updated name', 'email' => $user->email, 'phone' => $user->phone])->assertSessionHasNoErrors();
        $this->assertSame($version, $user->fresh()->security_version);
        $this->browser($other);
        $this->get(route('admin.profile.edit'))->assertOk();
    }

    private function twoFactorUser(): User
    {
        $user = User::factory()->rootAdmin()->create();
        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode([Hash::make('AAAA-BBBB'), Hash::make('CCCC-DDDD')])),
        ])->save();

        return $user;
    }

    private function loginTwoFactor(User $user, string $code): array
    {
        $this->browser();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('admin.two-factor.challenge'));
        $this->post(route('admin.two-factor.verify'), ['code' => $code])->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.profile.edit'))->assertOk();

        return session()->all();
    }

    public function test_password_change_preserves_verified_two_factor_only_for_current_browser(): void
    {
        $user = $this->twoFactorUser();
        $other = $this->loginTwoFactor($user, 'AAAA-BBBB');
        $this->loginTwoFactor($user, 'CCCC-DDDD');
        $this->put('/password', ['current_password' => 'password', 'password' => 'Changed123!', 'password_confirmation' => 'Changed123!'])
            ->assertSessionHasNoErrors()->assertSessionHas('admin_2fa_verified_version', $user->fresh()->security_version);
        $current = session()->all();
        $this->browser($other);
        $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
        $this->browser($current);
        $this->get(route('admin.profile.edit'))->assertOk();
    }

    public static function twoFactorChanges(): array
    {
        return [['enable'], ['disable'], ['recovery-codes']];
    }

    #[DataProvider('twoFactorChanges')]
    public function test_two_factor_security_changes_revoke_other_browsers_and_preserve_current(string $action): void
    {
        if ($action === 'enable') {
            $user = User::factory()->rootAdmin()->create();
            $other = $this->login($user);
            $this->login($user);
            $this->post(route('admin.profile.two-factor.prepare'))->assertRedirect();
            $secret = session('admin_2fa_setup_secret');
            $this->post(route('admin.profile.two-factor.confirm'), [
                'current_password' => 'password',
                'two_factor_code' => app(\App\Services\Admin\TwoFactorAuthenticationService::class)->currentCode($secret),
            ])->assertSessionHasNoErrors()->assertRedirect();
        } else {
            $user = $this->twoFactorUser();
            $other = $this->loginTwoFactor($user, 'AAAA-BBBB');
            $this->loginTwoFactor($user, 'CCCC-DDDD');
            if ($action === 'disable') {
                $this->delete(route('admin.profile.two-factor.disable'), [
                    'current_password' => 'password',
                    'two_factor_code' => app(\App\Services\Admin\TwoFactorAuthenticationService::class)->currentCode('JBSWY3DPEHPK3PXP'),
                ])->assertSessionHasNoErrors()->assertRedirect();
            } else {
                $this->post(route('admin.profile.two-factor.recovery-codes'), ['current_password' => 'password'])
                    ->assertSessionHasNoErrors()->assertRedirect();
            }
        }
        $current = session()->all();
        $this->assertNotSame($other['auth_security_version'], $user->fresh()->security_version);
        $this->browser($other);
        $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
        $this->browser($current);
        $this->get(route('admin.profile.edit'))->assertOk();
    }

    public function test_role_changes_invalidate_existing_admin_sessions(): void
    {
        $root = User::factory()->rootAdmin()->create();
        $target = User::factory()->rootAdmin()->create();
        $snapshot = $this->login($target);
        app(SuperAdminManagementService::class)->update($target, ['roles' => []], $root);
        $this->browser($snapshot);
        $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
    }

    public function test_expired_session_is_rejected_and_session_rows_are_prunable(): void
    {
        $user = User::factory()->rootAdmin()->create();
        $this->login($user);
        $record = AdminSession::firstOrFail();
        $record->update(['last_activity' => now()->subMinutes((int) config('session.lifetime') + 1)]);
        $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
        $record->update(['last_activity' => now()->subDays(31)]);
        $this->assertTrue((new AdminSession)->prunable()->whereKey($record->id)->exists());
    }
}
