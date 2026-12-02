<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\Admin\AdminSecurityAlertNotification;
use App\Services\Admin\TwoFactorAuthenticationService;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TwoFactorCredentialRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXP';

    private const RECOVERY_CODE = 'ABCD-EFGH';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Notification::fake();
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
    }

    private function admin(?string $secret): User
    {
        $admin = User::factory()->rootAdmin()->create(['phone' => '01099887766'])->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode([Hash::make(self::RECOVERY_CODE)], JSON_THROW_ON_ERROR)),
        ]);
        $admin->save();

        return $admin;
    }

    public static function brokenCredentials(): array
    {
        return [
            'missing' => ['missing'],
            'empty column' => ['empty'],
            'damaged ciphertext' => ['damaged'],
            'wrong encryption key' => ['wrong-key'],
            'encrypted empty value' => ['encrypted-empty'],
            'encrypted invalid base32' => ['invalid-base32'],
        ];
    }

    #[DataProvider('brokenCredentials')]
    public function test_confirmed_broken_credentials_block_password_login_and_start_audited_recovery(string $kind): void
    {
        $raw = match ($kind) {
            'missing' => null,
            'empty' => '',
            'damaged' => 'damaged-ciphertext',
            'wrong-key' => (new Encrypter(random_bytes(32), 'AES-256-CBC'))->encryptString(self::SECRET),
            'encrypted-empty' => Crypt::encryptString(''),
            'invalid-base32' => Crypt::encryptString('!!!!'),
        };
        $admin = $this->admin($raw);
        $hashesBefore = $admin->getRawOriginal('two_factor_recovery_codes');
        $this->assertTrue($admin->hasTwoFactorEnabled());
        $this->assertTrue($admin->requiresTwoFactorRecovery());
        $this->assertNull($admin->decryptedTwoFactorSecret());

        $this->withSession([
            'admin_2fa_verified_user_id' => $admin->id,
            'admin_2fa_setup_secret' => 'stale-setup',
            'admin_2fa_pending' => ['user_id' => $admin->id],
        ])->post(route('admin.post.login'), [
            'login' => $admin->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['login' => __('admin.messages.two_factor_recovery_required')])
            ->assertSessionMissing('admin_2fa_verified_user_id')
            ->assertSessionMissing('admin_2fa_setup_secret')
            ->assertSessionMissing('admin_2fa_pending');

        $this->assertGuest('web');
        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());
        $this->assertSame($raw, $admin->fresh()->getRawOriginal('two_factor_secret'));
        $this->assertSame($hashesBefore, $admin->fresh()->getRawOriginal('two_factor_recovery_codes'));
        $event = ActivityLog::where('action', 'admin.two_factor_recovery_required')->sole();
        $this->assertSame((int) $admin->id, (int) $event->subject_id);
        $this->assertSame('docs/admin-two-factor-recovery.md', $event->metadata['runbook']);
        $this->assertStringNotContainsString(self::RECOVERY_CODE, $event->toJson());
        $this->assertStringNotContainsString(self::SECRET, $event->toJson());
        Notification::assertSentTo($admin, AdminSecurityAlertNotification::class,
            fn ($notification) => $notification->eventType === 'two_factor_recovery_required');
    }

    public function test_phone_and_public_login_cannot_bypass_recovery_and_alerts_are_deduplicated(): void
    {
        $admin = $this->admin('broken');
        $this->post(route('admin.post.login'), ['login' => $admin->phone, 'password' => 'password'])
            ->assertRedirect(route('admin.login'))->assertSessionHasErrors('login');
        $this->assertGuest('web');

        $this->from('/login')->post('/login', ['email' => $admin->email, 'password' => 'password', 'remember' => '1'])
            ->assertRedirect('/login')->assertSessionHasErrors(['email' => __('admin.messages.two_factor_recovery_required')]);
        $this->assertGuest('web');
        $this->assertSame(2, ActivityLog::where('action', 'admin.two_factor_recovery_required')->count());
        Notification::assertSentToTimes($admin, AdminSecurityAlertNotification::class, 1);
    }

    public function test_bad_password_does_not_disclose_or_start_credential_recovery(): void
    {
        $admin = $this->admin('broken');
        $this->from(route('admin.login'))->post(route('admin.post.login'), [
            'login' => $admin->email, 'password' => 'wrong-password',
        ])->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['login' => __('admin.messages.login_failed')]);
        $this->assertGuest('web');
        $this->assertDatabaseMissing('activity_logs', ['action' => 'admin.two_factor_recovery_required']);
        Notification::assertNothingSent();
    }

    public static function pendingChallengeRequests(): array
    {
        return [['get'], ['post']];
    }

    #[DataProvider('pendingChallengeRequests')]
    public function test_corruption_between_password_and_challenge_revokes_pending_session(string $method): void
    {
        $admin = $this->admin(Crypt::encryptString(self::SECRET));
        $this->post(route('admin.post.login'), ['login' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.two-factor.challenge'));

        // Simulate damaged storage without relying on model-level session revocation.
        DB::table('users')->where('id', $admin->id)->update(['two_factor_secret' => 'broken']);
        $this->{$method}(route('admin.two-factor.challenge'), ['code' => self::RECOVERY_CODE])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['login' => __('admin.messages.two_factor_recovery_required')])
            ->assertSessionMissing('admin_2fa_pending');
        $this->assertGuest('web');
    }

    public static function protectedRequests(): array
    {
        return [['admin.profile.edit', false], ['admin.dashboard', true], ['profile.edit', false]];
    }

    #[DataProvider('protectedRequests')]
    public function test_even_previously_verified_sessions_cannot_access_broken_accounts(string $route, bool $json): void
    {
        $admin = $this->admin(Crypt::encryptString(self::SECRET));
        $this->post('/login', ['email' => $admin->email, 'password' => 'password']);
        $this->post(route('admin.two-factor.verify'), ['code' => self::RECOVERY_CODE]);
        $this->assertAuthenticatedAs($admin, 'web');
        DB::table('users')->where('id', $admin->id)->update(['two_factor_secret' => 'broken']);
        auth('web')->forgetUser();

        $response = $json ? $this->getJson(route($route)) : $this->get(route($route));
        if ($json) {
            $response->assertForbidden()->assertJson(['success' => false, 'message' => __('admin.messages.two_factor_recovery_required')]);
        } else {
            $response->assertRedirect(route('admin.login'))->assertSessionHasErrors('login');
        }
        $response->assertSessionMissing('admin_2fa_verified_user_id')->assertSessionMissing('admin_2fa_pending');
        $this->assertGuest('web');
    }

    public function test_broken_secret_cannot_consume_codes_or_regenerate_them(): void
    {
        $admin = $this->admin('broken');
        $service = app(TwoFactorAuthenticationService::class);
        $hashes = $admin->getRawOriginal('two_factor_recovery_codes');
        $this->assertFalse($service->verifyLoginChallenge($admin, self::RECOVERY_CODE));
        $this->assertFalse($service->verifyLoginChallenge($admin, $service->currentCode(self::SECRET)));
        try {
            $service->regenerateRecoveryCodes($admin);
            $this->fail('Unreadable credentials must require recovery.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('two_factor', $exception->errors());
        }
        $this->assertSame($hashes, $admin->fresh()->getRawOriginal('two_factor_recovery_codes'));
    }

    public function test_remember_cookie_cannot_restore_access_to_broken_two_factor_credentials(): void
    {
        $admin = $this->admin('broken');
        $guard = auth('web');
        $this->withCookie($guard->getRecallerName(), $admin->id.'|'.$admin->remember_token.'|'.$admin->password)
            ->get('/profile')->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['login' => __('admin.messages.two_factor_recovery_required')]);
        $this->assertGuest('web');
        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());
    }

    public function test_previous_encryption_key_restores_credentials_without_disabling_two_factor(): void
    {
        $oldKey = random_bytes(32);
        $encrypted = (new Encrypter($oldKey, 'AES-256-CBC'))->encryptString(self::SECRET);
        $admin = $this->admin($encrypted);
        $this->assertTrue($admin->requiresTwoFactorRecovery());
        Crypt::getFacadeRoot()->previousKeys([$oldKey]);
        $this->assertFalse($admin->requiresTwoFactorRecovery());

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest('web');
        $this->post(route('admin.two-factor.verify'), ['code' => app(TwoFactorAuthenticationService::class)->currentCode(self::SECRET)])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'web');
        $this->assertDatabaseMissing('activity_logs', ['action' => 'admin.two_factor_recovery_required']);
    }

    public static function securityMutations(): array
    {
        return [
            ['post', 'admin.profile.two-factor.prepare'],
            ['post', 'admin.profile.two-factor.confirm'],
            ['post', 'admin.profile.two-factor.recovery-codes'],
            ['delete', 'admin.profile.two-factor.disable'],
        ];
    }

    #[DataProvider('securityMutations')]
    public function test_broken_accounts_cannot_overwrite_or_disable_two_factor_through_profile(string $method, string $route): void
    {
        $admin = $this->admin('broken');
        $hashes = $admin->getRawOriginal('two_factor_recovery_codes');
        $this->actingAs($admin, 'web')->withSession(['admin_2fa_verified_user_id' => $admin->id])
            ->{$method}(route($route), ['current_password' => 'password', 'two_factor_code' => self::RECOVERY_CODE])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['login' => __('admin.messages.two_factor_recovery_required')]);
        $this->assertGuest('web');
        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());
        $this->assertSame('broken', $admin->fresh()->getRawOriginal('two_factor_secret'));
        $this->assertSame($hashes, $admin->fresh()->getRawOriginal('two_factor_recovery_codes'));
    }

    public function test_restoring_original_ciphertext_requires_second_factor_before_login(): void
    {
        $backup = Crypt::encryptString(self::SECRET);
        $admin = $this->admin('broken');
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $admin->forceFill(['two_factor_secret' => $backup])->save();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest('web');
        $this->post(route('admin.two-factor.verify'), ['code' => app(TwoFactorAuthenticationService::class)->currentCode(self::SECRET)])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'web');
    }

    public function test_trusted_reenrollment_preserves_requirement_and_replaces_recovery_codes(): void
    {
        $admin = $this->admin('broken');
        $service = app(TwoFactorAuthenticationService::class);
        $secret = $service->generateSecret();
        $codes = $service->enableForUser($admin, $secret, $service->currentCode($secret));
        $this->assertTrue($admin->hasTwoFactorEnabled());
        $this->assertFalse($admin->requiresTwoFactorRecovery());
        $this->assertFalse($service->verifyLoginChallenge($admin, self::RECOVERY_CODE));

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest('web');
        $this->post(route('admin.two-factor.verify'), ['code' => $codes[0]])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'web');
    }

    public function test_unconfirmed_setup_stays_disabled_and_damaged_recovery_codes_do_not_break_totp(): void
    {
        $admin = $this->admin('broken');
        $admin->forceFill(['two_factor_confirmed_at' => null])->save();
        $this->assertFalse($admin->hasTwoFactorEnabled());
        $this->assertFalse($admin->requiresTwoFactorRecovery());
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
        $this->post('/logout');

        $admin->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_secret' => Crypt::encryptString(self::SECRET),
            'two_factor_recovery_codes' => 'broken',
        ])->save();
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest('web');
        $this->post(route('admin.two-factor.verify'), ['code' => app(TwoFactorAuthenticationService::class)->currentCode(self::SECRET)])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'web');
    }
}
