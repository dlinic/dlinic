<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'clinic_id'       => $this->clinic_id,
            'appointment_id'  => $this->appointment_id,
            'patient_id'      => $this->patient_id,
            'patient_name'    => $this->patient?->name,
            'patient_phone'   => $this->patient?->phone,
            'amount'          => (float) $this->amount,
            'currency'        => $this->currency,
            'status'          => $this->status,
            'paymob_order_id' => $this->paymob_order_id,
            'transaction_id'  => $this->transaction_id,
            'paid_at'         => $this->paid_at?->toIso8601String(),
            'created_at'      => $this->created_at?->toIso8601String(),
        ];
    }
}
