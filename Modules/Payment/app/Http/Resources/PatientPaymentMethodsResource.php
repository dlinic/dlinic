<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Resources;

use App\Models\Clinic;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientPaymentMethodsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Clinic $clinic */
        $clinic = $this->resource['clinic'];

        return [
            'success' => true,
            'clinic' => [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'slug' => $clinic->slug,
                'online_payments_enabled' => $clinic->hasOnlinePaymentsEnabled(),
            ],
            'requires_approval' => (bool) ($this->resource['requires_approval'] ?? false),
            'deposit_policy' => $this->resource['deposit_policy'],
            'followup_policy' => $this->resource['followup_policy'],
            'data' => $this->resource['data'],
            'estimation' => $this->resource['estimation'],
        ];
    }
}
