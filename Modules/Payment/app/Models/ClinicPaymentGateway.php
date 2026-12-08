<?php

declare(strict_types=1);

namespace Modules\Payment\Models;

use App\Models\Clinic;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Modules\Clinic\Models\ClinicStaff;

class ClinicPaymentGateway extends Model
{
    use BelongsToTenant, HasFactory;

    private const SECRET_EXTRA_FIELDS = [
        'api_key',
        'hmac_secret',
        'sandbox_api_key',
        'sandbox_secret_key',
        'sandbox_public_key',
        'sandbox_hmac_secret',
        'production_api_key',
        'production_hmac_secret',
    ];

    protected $table = 'clinic_payment_gateways';

    protected $fillable = [
        'clinic_id',
        'clinic_staff_id',
        'gateway_name',
        'is_active',
        'api_key',
        'integration_id_card',
        'integration_id_wallet',
        'iframe_id',
        'hmac_secret',
        'currency',
        'extra_settings',
        'test_verified_at',
        'verified_credential_fingerprint',
        'verified_merchant_fingerprint',
    ];

    /** Never serialize credentials or the settings bag that may contain them. */
    protected $hidden = [
        'api_key',
        'hmac_secret',
        'extra_settings',
        'verified_credential_fingerprint',
        'verified_merchant_fingerprint',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'test_verified_at' => 'datetime',
    ];

    /**
     * Per-instance memoized decrypted extra_settings keyed by the raw stored JSON string.
     *
     * @var array{raw: string, decoded: array<string, mixed>}|null
     */
    private ?array $memoizedExtraSettings = null;

    /**
     * Per-instance memoized decrypted scalar credentials keyed by raw ciphertext.
     *
     * @var array<string, array{raw: string, value: ?string}>
     */
    private array $memoizedScalarSecrets = [];

    /** Keep credential material in the JSON settings column authenticated and encrypted. */
    public function getExtraSettingsAttribute($value): array
    {
        $rawKey = is_array($value)
            ? json_encode($value, JSON_UNESCAPED_UNICODE)
            : (string) ($value ?? '');

        if ($this->memoizedExtraSettings !== null && $this->memoizedExtraSettings['raw'] === $rawKey) {
            return $this->memoizedExtraSettings['decoded'];
        }

        $settings = is_array($value) ? $value : (json_decode((string) $value, true) ?: []);

        foreach (self::SECRET_EXTRA_FIELDS as $secretField) {
            if (empty($settings[$secretField]) || ! is_string($settings[$secretField])) {
                continue;
            }

            try {
                $settings[$secretField] = Crypt::decryptString($settings[$secretField]);
            } catch (\Throwable) {
                // Legacy plaintext and corrupt ciphertext are never usable credentials.
                $settings[$secretField] = null;
            }
        }

        $this->memoizedExtraSettings = ['raw' => $rawKey, 'decoded' => $settings];

        return $settings;
    }

    public function setExtraSettingsAttribute($value): void
    {
        $settings = is_array($value) ? $value : [];

        foreach (self::SECRET_EXTRA_FIELDS as $secretField) {
            if (empty($settings[$secretField]) || ! is_string($settings[$secretField])) {
                continue;
            }

            try {
                Crypt::decryptString($settings[$secretField]);
            } catch (\Throwable) {
                $settings[$secretField] = Crypt::encryptString($settings[$secretField]);
            }
        }

        $this->attributes['extra_settings'] = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /** A plaintext or corrupt stored key is an invalid credential and fails closed. */
    public function getApiKeyAttribute($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        $raw = (string) $value;
        if (isset($this->memoizedScalarSecrets['api_key']) && $this->memoizedScalarSecrets['api_key']['raw'] === $raw) {
            return $this->memoizedScalarSecrets['api_key']['value'];
        }

        try {
            $decrypted = Crypt::decryptString($raw);
        } catch (\Throwable) {
            $decrypted = null;
        }

        $this->memoizedScalarSecrets['api_key'] = ['raw' => $raw, 'value' => $decrypted];

        return $decrypted;
    }

    /**
     * Safe mutator for API key (encrypts on save).
     */
    public function setApiKeyAttribute($value): void
    {
        $this->attributes['api_key'] = ! empty($value)
            ? \Illuminate\Support\Facades\Crypt::encryptString($value)
            : null;
    }

    /** A plaintext or corrupt stored secret is an invalid credential and fails closed. */
    public function getHmacSecretAttribute($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        $raw = (string) $value;
        if (isset($this->memoizedScalarSecrets['hmac_secret']) && $this->memoizedScalarSecrets['hmac_secret']['raw'] === $raw) {
            return $this->memoizedScalarSecrets['hmac_secret']['value'];
        }

        try {
            $decrypted = Crypt::decryptString($raw);
        } catch (\Throwable) {
            $decrypted = null;
        }

        $this->memoizedScalarSecrets['hmac_secret'] = ['raw' => $raw, 'value' => $decrypted];

        return $decrypted;
    }

    /**
     * Safe mutator for HMAC secret (encrypts on save).
     */
    public function setHmacSecretAttribute($value): void
    {
        $this->attributes['hmac_secret'] = ! empty($value)
            ? \Illuminate\Support\Facades\Crypt::encryptString($value)
            : null;
    }

    /**
     * Relationship: Gateway belongs to Clinic.
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: Gateway belongs to specific Clinic Staff (Doctor).
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(ClinicStaff::class, 'clinic_staff_id');
    }

    /**
     * Check if minimum required keys are provided.
     */
    public function isConfigured(): bool
    {
        if ($this->gateway_name !== 'paymob') {
            return false;
        }

        $extra = $this->extra_settings ?? [];
        $mode = strtolower(trim((string) ($extra['mode'] ?? $extra['environment'] ?? '')));

        if (in_array($mode, ['sandbox', 'test', 'sandbox_test'], true)) {
            return is_string($extra['sandbox_secret_key'] ?? null)
                && preg_match('/^egy_sk_test_[A-Za-z0-9]+$/', $extra['sandbox_secret_key']) === 1
                && is_string($extra['sandbox_public_key'] ?? null)
                && preg_match('/^egy_pk_test_[A-Za-z0-9]+$/', $extra['sandbox_public_key']) === 1
                && ! empty($extra['sandbox_api_key'])
                && (! empty($extra['sandbox_integration_id_card'])
                    || ! empty($extra['sandbox_integration_id_wallet'])
                    || ! empty($extra['sandbox_integration_id_cash']))
                && ! empty($extra['sandbox_hmac_secret']);
        }

        if (in_array($mode, ['live', 'production', 'production_live'], true)) {
            return ! empty($this->api_key)
                && (! empty($this->integration_id_card)
                    || ! empty($this->integration_id_wallet)
                    || ! empty($extra['production_integration_id_cash']))
                && ! empty($this->hmac_secret);
        }

        return false;
    }

    /** The Android release accepts only explicitly configured Paymob Sandbox accounts. */
    public function isSandboxConfigured(): bool
    {
        $extra = $this->extra_settings ?? [];
        $mode = strtolower(trim((string) ($extra['mode'] ?? $extra['environment'] ?? '')));

        return in_array($mode, ['sandbox', 'test', 'sandbox_test'], true) && $this->isConfigured();
    }

    /** The verified credential generation remains valid for refunding captured payments after deactivation. */
    public function hasVerifiedSandboxCredentials(): bool
    {
        $merchantFingerprint = (string) $this->verified_merchant_fingerprint;
        $verifiedFingerprint = (string) $this->verified_credential_fingerprint;
        $currentFingerprint = $this->currentCredentialFingerprint();

        return $this->isSandboxConfigured()
            && $this->test_verified_at !== null
            && preg_match('/^[a-f0-9]{64}$/', $merchantFingerprint) === 1
            && $currentFingerprint !== null
            && preg_match('/^[a-f0-9]{64}$/', $verifiedFingerprint) === 1
            && hash_equals($currentFingerprint, $verifiedFingerprint);
    }

    /** An active doctor account must carry proof for its exact encrypted credential generation. */
    public function isSandboxVerified(): bool
    {
        return (bool) $this->is_active && $this->hasVerifiedSandboxCredentials();
    }

    /**
     * The fingerprint a doctor checkout stores on its Payment (credential_generation)
     * for this channel. Refunds must match it, not currentCredentialFingerprint().
     */
    public function checkoutFingerprintFor(string $channel): ?string
    {
        $gateway = app(\Modules\Payment\Services\PaymentManager::class)->forDoctorConfiguration($this);

        return $gateway instanceof \Modules\Payment\Gateways\PaymobGateway
            ? $gateway->doctorCheckoutFingerprint($channel, false)
            : null;
    }

    /** Return a keyed, non-reversible fingerprint of the complete account generation. */
    public function currentCredentialFingerprint(): ?string
    {
        $applicationKey = (string) config('app.key');
        if ($applicationKey === '') {
            return null;
        }

        $settings = $this->extra_settings ?? [];
        $material = [
            'gateway' => $this->gateway_name,
            'mode' => $settings['mode'] ?? $settings['environment'] ?? null,
            'currency' => strtoupper((string) $this->currency),
            'api_key' => $settings['sandbox_api_key'] ?? $this->api_key,
            'secret_key' => $settings['sandbox_secret_key'] ?? null,
            'public_key' => $settings['sandbox_public_key'] ?? null,
            'card_integration' => $settings['sandbox_integration_id_card'] ?? $this->integration_id_card,
            'wallet_integration' => $settings['sandbox_integration_id_wallet'] ?? $this->integration_id_wallet,
            'cash_integration' => $settings['sandbox_integration_id_cash'] ?? $settings['production_integration_id_cash'] ?? null,
            'hmac' => $settings['sandbox_hmac_secret'] ?? $this->hmac_secret,
        ];

        return hash_hmac('sha256', json_encode($material, JSON_THROW_ON_ERROR), $applicationKey);
    }

    /** Get the explicitly enabled Paymob channels. */
    public function getEnabledMethodsAttribute(): array
    {
        return $this->extra_settings['enabled_methods'] ?? ['card', 'wallet'];
    }

    /**
     * Check if a specific payment method is enabled in this gateway.
     */
    public function isMethodEnabled(string $method): bool
    {
        return in_array($method, $this->enabled_methods, true);
    }

    /** A channel is usable only after its configured integration ID passed the provider probe. */
    public function isMethodVerified(string $method): bool
    {
        $method = $method === 'paymob_cash' ? 'cash' : $method;
        $verified = $this->extra_settings['verified_methods'] ?? [];

        return is_array($verified) && in_array($method, $verified, true);
    }

    /**
     * Get the dynamic Webhook URL for this clinic / doctor.
     */
    public function getWebhookUrlAttribute(): string
    {
        return url("/api/v1/payments/paymob/webhook/clinic/{$this->clinic_id}");
    }
}
