<?php

namespace App\Http\Resources\Api\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientResource extends JsonResource
{
    public static $wrap = null;
    /**
     * Transform the patient resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $birthDate = $this->birth_date ? $this->birth_date->format('Y-m-d') : ($this->globalProfile?->birth_date ? $this->globalProfile->birth_date->format('Y-m-d') : null);

        return [
            'id' => $this->id,
            'clinic_id' => $this->clinic_id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'birth_date' => $birthDate,
            'age' => $this->age ?? ($this->globalProfile?->age ?? null),
            'gender' => $this->gender ?? ($this->globalProfile?->gender ?? null),
            'notes' => $this->notes,
            'locale' => $this->locale ?? ($this->globalProfile?->locale ?? 'ar'),
            'theme_mode' => $this->theme_mode ?? ($this->globalProfile?->theme_mode ?? 'light'),
        ];
    }
}
