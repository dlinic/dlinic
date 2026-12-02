<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientDoctorResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $doctor = $this->resource['doctor'] ?? $this->resource;
        $availability = $this->resource['availability'] ?? [];
        $certificates = $this->resource['certificates'] ?? ($doctor->relationLoaded('certificates') ? $doctor->certificates : collect());

        return [
            'id'                   => $doctor->id,
            'name'                 => $doctor->localized('name'),
            'avatar'               => $doctor->avatar_url,
            'title'                => $doctor->localized('title'),
            'specialty'            => $doctor->localized('specialty'),
            'experience_years'     => $doctor->experience_years,
            'featured_certificate' => $doctor->localized('featured_certificate'),
            'is_verified'          => $doctor->kyc_status === 'approved',
            'verification_status'  => $doctor->kyc_status ?? 'pending',
            'bio'                  => $doctor->localized('bio'),
            'is_available_now'     => (bool) ($availability['is_available_now'] ?? false),
            'availability_status'  => $availability['availability_status'] ?? 'unknown',
            'availability_label'   => $availability['status_label'] ?? '',
            'today_schedule'       => [
                'is_working_today' => (bool) ($availability['working_today'] ?? false),
                'shifts'           => $availability['shifts'] ?? [],
                'reason'           => $availability['reason'] ?? null,
            ],
            'certificates'         => collect($certificates)->map(function ($cert) {
                return [
                    'id'          => $cert->id,
                    'name'        => method_exists($cert, 'localized') ? $cert->localized('name') : $cert->name,
                    'institution' => method_exists($cert, 'localized') ? $cert->localized('institution') : $cert->institution,
                    'year'        => (int) $cert->year,
                ];
            })->values()->all(),
        ];
    }
}
