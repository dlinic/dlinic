<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicPatientResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'clinic_id'          => $this->clinic_id,
            'name'               => $this->name,
            'phone'              => $this->phone,
            'email'              => $this->email,
            'notes'              => $this->notes,
            'appointments_count' => $this->whenCounted('appointments'),
            'last_visit'         => $this->last_visit ?? null,
            'created_at'         => $this->created_at?->toIso8601String(),
        ];
    }
}
