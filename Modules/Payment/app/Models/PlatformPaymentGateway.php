<?php

declare(strict_types=1);

namespace Modules\Payment\Models;

use App\Traits\BelongsToCentral;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlatformPaymentGateway extends Model
{
    use BelongsToCentral, HasFactory;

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

    protected $casts = [
        'is_active' => 'boolean',
        'extra_settings' => 'array',
    ];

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
