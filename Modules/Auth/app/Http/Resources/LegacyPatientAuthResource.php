<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LegacyPatientAuthResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'clinic_id'         => $this->clinic_id,
            'name'              => $this->name,
            'phone'             => $this->phone,
            'phone_verified_at' => $this->phone_verified_at,
            'date_of_birth'     => $this->date_of_birth,
            'gender'            => $this->gender,
            'address'           => $this->address,
        ];
    }
}
