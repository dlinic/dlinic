<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientWorkspaceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $clinic = $this->clinic;

        return [
            'clinic_id'      => $this->clinic_id,
            'clinic_name'    => $clinic && method_exists($clinic, 'localized') ? $clinic->localized('name') : $clinic?->name,
            'doctor_name'    => $clinic && method_exists($clinic, 'localized') ? $clinic->localized('doctor_name') : $clinic?->doctor_name,
            'specialty'      => $clinic?->specialty
                ? (method_exists($clinic->specialty, 'localized') ? $clinic->specialty->localized('name') : $clinic->specialty->name)
                : null,
            'logo_url'       => $clinic?->logo ? asset('storage/' . $clinic->logo) : null,
            'primary_color'  => $clinic?->primary_color,
            'patient_id'     => $this->id,
            'file_number'    => (string) $this->id,
            'is_current'     => (bool) ($this->is_current ?? false),
            'branches_count' => $clinic && $clinic->relationLoaded('branches') ? $clinic->branches->count() : 0,
            'branches'       => $clinic && $clinic->relationLoaded('branches')
                ? $clinic->branches->map(fn($b) => [
                    'id'      => $b->id,
                    'name'    => method_exists($b, 'localized') ? $b->localized('name') : $b->name,
                    'address' => method_exists($b, 'localized') ? $b->localized('address') : $b->address,
                    'phone'   => $b->phone,
                ])
                : [],
        ];
    }
}
