<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DoctorBranchesResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $doctor = $this->resource['doctor'];
        $branches = $this->resource['branches'] ?? [];

        return [
            'doctor' => [
                'id'        => $doctor->id,
                'name'      => $doctor->name,
                'title'     => $doctor->title,
                'specialty' => $doctor->specialty,
                'avatar'    => $doctor->avatar_url ?? $doctor->avatar,
            ],
            'branches_count' => count($branches),
            'branches'       => $branches,
        ];
    }
}
