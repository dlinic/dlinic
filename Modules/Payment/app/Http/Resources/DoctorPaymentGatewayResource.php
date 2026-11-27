<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DoctorPaymentGatewayResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'gateway_name' => $this->gateway_name,
            'is_active' => $this->is_active,
            'is_configured' => $this->isConfigured(),
            'currency' => $this->currency,
            'publishable_key' => $this->publishable_key,
            'enabled_methods' => $this->enabled_methods,
            'verified_methods' => $this->extra_settings['verified_methods'] ?? [],
            'webhook_url' => $this->webhook_url,
        ];
    }
}
