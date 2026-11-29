<?php

declare(strict_types=1);

namespace Modules\Payment\Models;

use App\Traits\BelongsToCentral;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class PlatformPaymentGateway extends Model
{
    use BelongsToCentral, HasFactory;

    public const SECRET_EXTRA_FIELDS = [
        'api_key',
        'hmac_secret',
        'sandbox_api_key',
        'sandbox_secret_key',
        'sandbox_public_key',
        'sandbox_hmac_secret',
        'production_api_key',
        'production_secret_key',
        'production_public_key',
        'production_hmac_secret',
    ];

    protected $table = 'platform_payment_gateways';

    protected $fillable = [
        'gateway_name',
        'is_active',
        'mode',
        'api_key',
        'integration_id_card',
        'integration_id_wallet',
        'iframe_id',
        'hmac_secret',
        'currency',
        'extra_settings',
    ];

    /** Never serialize credentials or the settings bag that may contain them. */
    protected $hidden = [
        'api_key',
        'hmac_secret',
        'extra_settings',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /** Keep credential material in the JSON settings column authenticated and encrypted. */
    public function getExtraSettingsAttribute($value): array
    {
        $settings = is_array($value) ? $value : (json_decode((string) $value, true) ?: []);

        foreach (self::SECRET_EXTRA_FIELDS as $secretField) {
            if (empty($settings[$secretField]) || ! is_string($settings[$secretField])) {
                continue;
            }

            // Legacy plaintext and corrupt ciphertext fail closed.
            $settings[$secretField] = self::decryptSecret($settings[$secretField]);
        }

        return $settings;
    }

    /** Encrypt secret keys inside extra_settings before persisting JSON. */
    public function setExtraSettingsAttribute($value): void
    {
        $settings = is_array($value) ? $value : [];

        foreach (self::SECRET_EXTRA_FIELDS as $secretField) {
            if (empty($settings[$secretField]) || ! is_string($settings[$secretField])) {
                continue;
            }

            $settings[$secretField] = self::encryptSecret($settings[$secretField]);
        }

        $this->attributes['extra_settings'] = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /** A plaintext or corrupt stored API key is an invalid credential and fails closed. */
    public function getApiKeyAttribute($value): ?string
    {
        return self::decryptSecret(is_string($value) ? $value : null);
    }

    /** Encrypt API key before storing in database. */
    public function setApiKeyAttribute($value): void
    {
        $this->attributes['api_key'] = self::encryptSecret(is_string($value) ? $value : null);
    }

    /** A plaintext or corrupt stored HMAC secret is an invalid credential and fails closed. */
    public function getHmacSecretAttribute($value): ?string
    {
        return self::decryptSecret(is_string($value) ? $value : null);
    }

    /** Encrypt HMAC secret before storing in database. */
    public function setHmacSecretAttribute($value): void
    {
        $this->attributes['hmac_secret'] = self::encryptSecret(is_string($value) ? $value : null);
    }

    public function hasApiKey(): bool
    {
        return ! empty($this->api_key);
    }

    public function hasHmacSecret(): bool
    {
        return ! empty($this->hmac_secret);
    }

    public function maskedApiKey(): ?string
    {
        return self::maskSecret($this->api_key);
    }

    public function maskedHmacSecret(): ?string
    {
        return self::maskSecret($this->hmac_secret);
    }

    /**
     * Mask a secret for UI display, exposing at most the trailing 4 characters
     * only when the secret is long enough to avoid leaking substantial material.
     */
    public static function maskSecret(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (mb_strlen($value, 'UTF-8') <= 8) {
            return '••••••••';
        }

        return '••••••••' . mb_substr($value, -4, null, 'UTF-8');
    }

    /** Encrypt a non-empty secret unless it is already encrypted for this app key. */
    public static function encryptSecret(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            Crypt::decryptString($value);

            return $value;
        } catch (\Throwable) {
            return Crypt::encryptString($value);
        }
    }

    /** Decrypt a stored secret and fail closed on plaintext or corrupt payloads. */
    public static function decryptSecret(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Check if minimum required credentials are configured.
     */
    public function isConfigured(): bool
    {
        if ($this->gateway_name !== 'paymob') {
            return false;
        }

        return ! empty($this->api_key) && ! empty($this->integration_id_card);
    }
}
