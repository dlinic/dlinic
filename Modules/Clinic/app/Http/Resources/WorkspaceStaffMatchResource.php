<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkspaceStaffMatchResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'clinic_id'   => $this->clinic_id,
            'clinic_name' => $this->clinic?->name,
            'clinic_logo' => $this->clinic?->logo ? asset('storage/' . $this->clinic->logo) : null,
            'staff_type'  => $this->staff_type,
        ];
    }
}
