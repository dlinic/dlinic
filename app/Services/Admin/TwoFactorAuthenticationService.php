<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\User;
use App\Services\ActivityLogService;
use App\Support\QrCodeSvgGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class TwoFactorAuthenticationService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const RECOVERY_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const PERIOD_SECONDS = 30;

    private const CODE_DIGITS = 6;

    public function __construct(
        private readonly ?ActivityLogService $activityLogService = null,
        private readonly ?AdminSecurityAlertService $securityAlertService = null,
    ) {}

    public function generateSecret(int $length = 32): string
    {
        $bytes = random_bytes($length);
        $secret = '';

        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[ord($bytes[$i]) & 31];
        }

        return $secret;
    }

    public function getOtpAuthUri(User $user, string $secret): string
    {
        $issuer = 'Dlinic Admin';
        $account = $user->email ?: ($user->phone ?: ('admin-'.$user->id));
        $label = rawurlencode($issuer).':'.rawurlencode((string) $account);

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            $label,
            rawurlencode($secret),
            rawurlencode($issuer),
            self::CODE_DIGITS,
            self::PERIOD_SECONDS
        );
    }

    public function getQrCodeSvg(User $user, string $secret): string
    {
        if (! class_exists(\Endroid\QrCode\QrCode::class)) {
            return '<svg xmlns="http://www.w3.org/2000/svg" width="220" height="60" viewBox="0 0 220 60" role="img" aria-label="2FA Secret Key"><rect width="220" height="60" rx="8" fill="#f8fafc" stroke="#cbd5e1"/><text x="110" y="34" text-anchor="middle" font-family="monospace" font-size="11" fill="#334155">Use manual secret key below</text></svg>';
        }

        return QrCodeSvgGenerator::generate($this->getOtpAuthUri($user, $secret), 220);
    }

    public function currentCode(string $secret, ?int $timestamp = null): string
    {
        $timeSlice = (int) floor(($timestamp ?? time()) / self::PERIOD_SECONDS);

        return $this->computeTotpForSlice($secret, $timeSlice);
    }

    public function verifyCode(string $secret, string $code, int $window = 1, ?int $userId = null, ?int $timestamp = null): bool
    {
        $normalized = preg_replace('/\s+/', '', trim($code)) ?? '';
        if (preg_match('/^\d{6}$/', $normalized) !== 1) {
            return false;
        }

        $currentSlice = (int) floor(($timestamp ?? time()) / self::PERIOD_SECONDS);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $slice = $currentSlice + $offset;
            if ($slice < 0) {
                continue;
            }

            $expected = $this->computeTotpForSlice($secret, $slice);
            if ($expected !== '' && hash_equals($expected, $normalized)) {
                if ($userId !== null) {
                    $replayKey = "admin_2fa_used:{$userId}:{$slice}";
                    if (! Cache::add($replayKey, 1, self::PERIOD_SECONDS * 3)) {
                        return false;
                    }
                }

                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        $alphabetLength = strlen(self::RECOVERY_ALPHABET);

        for ($i = 0; $i < $count; $i++) {
            $part1 = '';
            $part2 = '';
            $bytes = random_bytes(8);

            for ($j = 0; $j < 4; $j++) {
                $part1 .= self::RECOVERY_ALPHABET[ord($bytes[$j]) % $alphabetLength];
                $part2 .= self::RECOVERY_ALPHABET[ord($bytes[$j + 4]) % $alphabetLength];
            }

            $codes[] = "{$part1}-{$part2}";
        }

        return $codes;
    }

    /**
     * Confirm and enable TOTP 2FA for a super admin, returning newly generated recovery codes.
     *
     * @return list<string>
     */
    public function enableForUser(User $user, string $secret, string $code, ?string $ipAddress = null): array
    {
        if (! $this->verifyCode($secret, $code, 1, $user->id)) {
            throw ValidationException::withMessages([
                'two_factor_code' => __('رمز التحقق الثنائي غير صحيح أو منتهي الصلاحية.'),
            ]);
        }

        $recoveryCodes = $this->generateRecoveryCodes();
        $hashedCodes = array_map(static fn (string $c): string => Hash::make($c), $recoveryCodes);

        $user->two_factor_secret = Crypt::encryptString($secret);
        $user->two_factor_recovery_codes = Crypt::encryptString(json_encode($hashedCodes, JSON_THROW_ON_ERROR));
        $user->two_factor_confirmed_at = now();
        $user->save();

        $this->activityLog()->log(
            clinicId: null,
            action: 'admin.two_factor_enabled',
            description: "تم تفعيل المصادقة الثنائية (2FA) لحساب المشرف ({$user->name}).",
            subject: $user,
            causerType: get_class($user),
            causerId: $user->id,
            result: 'success',
            metadata: ['ip_address' => $ipAddress]
        );

        $this->securityAlerts()->notifyTwoFactorStateChanged($user, true, $ipAddress);

        return $recoveryCodes;
    }

    /**
     * Regenerate one-time recovery codes for an admin with active 2FA.
     *
     * @return list<string>
     */
    public function regenerateRecoveryCodes(User $user, ?string $ipAddress = null): array
    {
        if ($user->requiresTwoFactorRecovery()) {
            throw ValidationException::withMessages([
                'two_factor' => __('admin.messages.two_factor_recovery_required'),
            ]);
        }

        if (! $user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages([
                'two_factor' => __('المصادقة الثنائية غير مفعلة لهذا الحساب.'),
            ]);
        }

        $recoveryCodes = $this->generateRecoveryCodes();
        $hashedCodes = array_map(static fn (string $c): string => Hash::make($c), $recoveryCodes);

        $user->two_factor_recovery_codes = Crypt::encryptString(json_encode($hashedCodes, JSON_THROW_ON_ERROR));
        $user->security_version = \Illuminate\Support\Str::random(64);
        $user->remember_token = \Illuminate\Support\Str::random(60);
        $user->save();

        $this->activityLog()->log(
            clinicId: null,
            action: 'admin.two_factor_recovery_regenerated',
            description: "تم إعادة توليد أكواد الاسترداد للمصادقة الثنائية للمشرف ({$user->name}).",
            subject: $user,
            causerType: get_class($user),
            causerId: $user->id,
            result: 'success',
            metadata: ['ip_address' => $ipAddress]
        );

        return $recoveryCodes;
    }

    public function disableForUser(User $user, ?User $actor = null, ?string $ipAddress = null): void
    {
        $resolvedActor = $actor ?? $user;

        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->save();

        $this->activityLog()->log(
            clinicId: null,
            action: 'admin.two_factor_disabled',
            description: "تم تعطيل المصادقة الثنائية (2FA) لحساب المشرف ({$user->name}).",
            subject: $user,
            causerType: get_class($resolvedActor),
            causerId: $resolvedActor->id,
            result: 'success',
            metadata: ['ip_address' => $ipAddress]
        );

        $this->securityAlerts()->notifyTwoFactorStateChanged($user, false, $ipAddress);
    }

    /**
     * Verify either a 6-digit TOTP token or a single-use recovery code during admin login.
     */
    public function verifyLoginChallenge(User $user, string $code, ?string $ipAddress = null): bool
    {
        if (! $user->hasTwoFactorEnabled()) {
            return false;
        }

        $secret = $user->decryptedTwoFactorSecret();
        if ($secret === null) {
            return false;
        }

        if ($this->verifyCode($secret, $code, 1, $user->id)) {
            $this->activityLog()->log(
                clinicId: null,
                action: 'admin.two_factor_login_verified',
                description: "تم التحقق من رمز 2FA عند دخول المشرف ({$user->name}).",
                subject: $user,
                causerType: get_class($user),
                causerId: $user->id,
                result: 'success',
                metadata: ['method' => 'totp', 'ip_address' => $ipAddress]
            );

            return true;
        }

        $normalizedRecovery = strtoupper(trim($code));
        if ($normalizedRecovery === '') {
            return false;
        }

        $consumed = DB::transaction(function () use ($user, $normalizedRecovery): bool {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();
            if (! $lockedUser || ! $lockedUser->hasTwoFactorEnabled() || $lockedUser->requiresTwoFactorRecovery()) {
                return false;
            }

            $hashes = $lockedUser->decryptedRecoveryCodeHashes();
            foreach ($hashes as $index => $hash) {
                if (Hash::check($normalizedRecovery, $hash)) {
                    unset($hashes[$index]);
                    $lockedUser->two_factor_recovery_codes = Crypt::encryptString(
                        json_encode(array_values($hashes), JSON_THROW_ON_ERROR)
                    );
                    $lockedUser->save();

                    return true;
                }
            }

            return false;
        });

        if ($consumed) {
            $this->activityLog()->log(
                clinicId: null,
                action: 'admin.two_factor_recovery_used',
                description: "تم استخدام كود استرداد (Recovery Code) لتسجيل دخول المشرف ({$user->name}).",
                subject: $user,
                causerType: get_class($user),
                causerId: $user->id,
                result: 'success',
                metadata: ['method' => 'recovery_code', 'ip_address' => $ipAddress]
            );

            return true;
        }

        $this->activityLog()->log(
            clinicId: null,
            action: 'admin.two_factor_login_failed',
            description: "فشل التحقق الثنائي (2FA) لمحاولة دخول المشرف ({$user->name}).",
            subject: $user,
            causerType: get_class($user),
            causerId: $user->id,
            result: 'failed',
            metadata: ['ip_address' => $ipAddress]
        );

        return false;
    }

    /**
     * Revoke the requesting session and open an audited operational recovery incident.
     * No credentials or enrollment fields are changed by this path.
     */
    public function beginRecovery(User $user, ?Request $request = null): void
    {
        auth()->guard('web')->logout();
        if ($request?->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $metadata = [
            'admin_id' => $user->id,
            'ip_address' => $request?->ip(),
            'reason' => 'unreadable_credential',
            'runbook' => 'docs/admin-two-factor-recovery.md',
        ];

        Log::warning('Admin two-factor recovery required; access denied.', $metadata);
        $this->activityLog()->log(
            clinicId: null,
            action: 'admin.two_factor_recovery_required',
            description: 'تم منع الدخول لتعذر قراءة بيانات المصادقة الثنائية؛ يلزم إجراء الاسترداد الموثق.',
            subject: $user,
            causerType: get_class($user),
            causerId: $user->id,
            result: 'blocked',
            metadata: $metadata,
        );

        // Audit each denial, but avoid flooding administrators with duplicate alerts.
        if (Cache::add('admin_2fa_recovery_alert:'.$user->id, true, 3600)) {
            $this->securityAlerts()->notifyTwoFactorRecoveryRequired($user, $request?->ip());
        }
    }

    private function computeTotpForSlice(string $secret, int $timeSlice): string
    {
        $binaryKey = $this->base32Decode($secret);
        if ($binaryKey === '') {
            return '';
        }

        $timeBytes = pack('N*', 0).pack('N*', $timeSlice);
        $hash = hash_hmac('sha1', $timeBytes, $binaryKey, true);
        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF)
        );

        $otp = $truncated % (10 ** self::CODE_DIGITS);

        return str_pad((string) $otp, self::CODE_DIGITS, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $secret): string
    {
        $cleaned = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret) ?? '');
        if ($cleaned === '') {
            return '';
        }

        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        $len = strlen($cleaned);
        for ($i = 0; $i < $len; $i++) {
            $val = strpos(self::BASE32_ALPHABET, $cleaned[$i]);
            if ($val === false) {
                return '';
            }

            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }

    private function activityLog(): ActivityLogService
    {
        return $this->activityLogService ?? app(ActivityLogService::class);
    }

    private function securityAlerts(): AdminSecurityAlertService
    {
        return $this->securityAlertService ?? app(AdminSecurityAlertService::class);
    }
}
