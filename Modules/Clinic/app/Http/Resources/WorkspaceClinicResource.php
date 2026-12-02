<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkspaceClinicResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'name'          => method_exists($this, 'localized') ? $this->localized('name') : $this->name,
            'doctor_name'   => method_exists($this, 'localized') ? $this->localized('doctor_name') : $this->doctor_name,
            'logo_url'      => $this->logo ? asset('storage/' . $this->logo) : null,
            'primary_color' => $this->primary_color,
        ];
    }
}
