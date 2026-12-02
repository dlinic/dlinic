<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchResource extends JsonResource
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
            'id'              => $this->id,
            'clinic_id'       => $this->clinic_id,
            'name'            => $this->localized('name'),
            'name_en'         => $this->name_en,
            'phone'           => $this->phone,
            'address'         => $this->localized('address'),
            'address_en'      => $this->address_en,
            'google_maps_url' => $this->google_maps_url,
            'latitude'        => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude'       => $this->longitude !== null ? (float) $this->longitude : null,
            'status'          => $this->status,
        ];
    }
}
