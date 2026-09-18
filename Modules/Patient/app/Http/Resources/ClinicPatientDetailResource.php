<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicPatientDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $patient = $this->resource['patient'] ?? $this->resource;

        return [
            'patient' => [
                'id'                 => $patient->id ?? $patient['id'],
                'clinic_id'          => $patient->clinic_id ?? $patient['clinic_id'],
                'name'               => $patient->name ?? $patient['name'],
                'phone'              => $patient->phone ?? $patient['phone'],
                'email'              => $patient->email ?? $patient['email'],
                'notes'              => $patient->notes ?? $patient['notes'],
                'phone_verified_at'  => isset($patient->phone_verified_at) ? $patient->phone_verified_at?->toIso8601String() : null,
                'created_at'         => isset($patient->created_at) ? $patient->created_at?->toIso8601String() : null,
            ],
            'statistics' => $this->resource['statistics'] ?? [],
            'appointments' => $this->resource['appointments'] ?? [],
        ];
    }
}
