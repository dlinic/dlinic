<?php

declare(strict_types=1);

namespace Modules\Payment\Models;

use App\Models\Clinic;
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
        'api_key'        => 'encrypted',
        'hmac_secret'    => 'encrypted',
        'extra_settings' => 'array',
    ];

    /**
     * Relationship: Gateway belongs to Clinic.
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Check if minimum required keys are provided.
     */
    public function isConfigured(): bool
    {
        return !empty($this->api_key) &&
            (!empty($this->integration_id_card) || !empty($this->integration_id_wallet));
    }

    /**
     * Get the dynamic Webhook URL for this clinic.
     */
    public function getWebhookUrlAttribute(): string
    {
        return url('/api/v1/payments/paymob/webhook/' . $this->clinic_id);
    }
}
