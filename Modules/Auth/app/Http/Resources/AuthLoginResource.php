<?php

namespace Modules\Auth\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Clinic\Http\Resources\Auth\ClinicStaffResource;

class AuthLoginResource extends JsonResource
{
    public static $wrap = null;
    /**
     * Transform auth login resource into standardized response.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $userResource = null;
        if ($this->resource['guard'] === 'staff') {
            $userResource = new ClinicStaffResource($this->resource['user']);
            if (! empty($this->resource['enabled_feature_ids']) && is_array($this->resource['enabled_feature_ids'])) {
                $userResource->withEnabledFeatureIds($this->resource['enabled_feature_ids']);
            }
        } else {
            $userResource = new PatientResource($this->resource['user']);
        }

        $role = $this->resource['guard'] === 'staff'
            ? ($this->resource['user']?->staff_type ?? 'doctor')
            : 'patient';

        $mustChangePassword = (bool) ($this->resource['must_change_password']
            ?? ($this->resource['guard'] === 'staff' ? ($this->resource['user']?->must_change_password ?? false) : false));

        return [
            'success' => true,
            'message' => $this->resource['message'],
            'guard' => $this->resource['guard'],
            'role' => $role,
            'clinic_id' => $this->resource['clinic_id'] ?? $this->resource['user']?->clinic_id,
            'token' => $this->resource['token'],
            'must_change_password' => $mustChangePassword,
            'is_new_patient' => $this->resource['is_new_patient'] ?? false,
            'user' => $userResource,
        ];
    }
}
