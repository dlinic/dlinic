<?php

declare(strict_types=1);

namespace Modules\Payment\Models;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicPaymentGateway extends Model
{
    use HasFactory, BelongsToTenant;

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
    ];

    protected $casts = [
        'is_active'      => 'boolean',
        'extra_settings' => 'array',
    ];

    /**
     * Safe accessor for API key (decrypts if encrypted, returns raw if plaintext).
     */
    public function getApiKeyAttribute($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($value);
        } catch (\Throwable) {
            return $value;
        }
    }

    /**
     * Safe mutator for API key (encrypts on save).
     */
    public function setApiKeyAttribute($value): void
    {
        $this->attributes['api_key'] = !empty($value)
            ? \Illuminate\Support\Facades\Crypt::encryptString($value)
            : null;
    }

    /**
     * Safe accessor for HMAC secret (decrypts if encrypted, returns raw if plaintext).
     */
    public function getHmacSecretAttribute($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($value);
        } catch (\Throwable) {
            return $value;
        }
    }

    /**
     * Safe mutator for HMAC secret (encrypts on save).
     */
    public function setHmacSecretAttribute($value): void
    {
        $this->attributes['hmac_secret'] = !empty($value)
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
        if ($this->gateway_name === 'moyasar') {
            return !empty($this->api_key);
        }

        return !empty($this->api_key) &&
            (!empty($this->integration_id_card) || !empty($this->integration_id_wallet));
    }

    /**
     * Get Moyasar Publishable Key from extra_settings.
     */
    public function getPublishableKeyAttribute(): ?string
    {
        return $this->extra_settings['publishable_key'] ?? null;
    }

    /**
     * Get enabled payment methods (e.g. for Moyasar: mada, creditcard, applepay, stcpay, sadad).
     */
    public function getEnabledMethodsAttribute(): array
    {
        if ($this->gateway_name === 'moyasar') {
            return $this->extra_settings['enabled_methods'] ?? ['mada', 'creditcard', 'applepay', 'stcpay'];
        }

        return $this->extra_settings['enabled_methods'] ?? ['card', 'wallet'];
    }

    /**
     * Check if a specific payment method is enabled in this gateway.
     */
    public function isMethodEnabled(string $method): bool
    {
        return in_array($method, $this->enabled_methods, true);
    }

    /**
     * Get the dynamic Webhook URL for this clinic / doctor.
     */
    public function getWebhookUrlAttribute(): string
    {
        $gateway = $this->gateway_name ?: 'paymob';
        $path = "/api/v1/payments/{$gateway}/webhook/{$this->clinic_id}";
        if ($this->clinic_staff_id) {
            $path .= "/{$this->clinic_staff_id}";
        }

        return url($path);
    }
}
