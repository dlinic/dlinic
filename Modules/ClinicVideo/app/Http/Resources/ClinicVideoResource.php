<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicVideoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'clinic_id'        => $this->clinic_id,
            'branch_id'        => $this->branch_id,
            'branch_name'      => $this->branch?->name,
            'description'      => $this->description,
            'duration_seconds' => $this->duration_seconds,
            'video_url'        => $this->video_url,
            'is_expired'       => $this->is_expired,
            'uploaded_at'      => $this->uploaded_at?->toIso8601String(),
            'expires_at'       => $this->expires_at?->toIso8601String(),
            'created_at'       => $this->created_at?->toIso8601String(),
        ];
    }
}
