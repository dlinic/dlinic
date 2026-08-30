<?php

namespace App\Http\Resources\Api\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicStaffResource extends JsonResource
{
    public static $wrap = null;
    /**
     * Transform the staff resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $permissions = [];
        if ($this->role) {
            $enabledFeatureIds = \App\Models\ClinicFeature::where('clinic_id', $this->clinic_id)
                ->where('is_enabled', true)
                ->pluck('feature_id')
                ->toArray();

            $permCollection = ($this->relationLoaded('role') && $this->role->relationLoaded('permissions'))
                ? $this->role->permissions
                : $this->role->permissions()->get();

            $permissions = $permCollection
                ->where('is_active', true)
                ->filter(function ($perm) use ($enabledFeatureIds) {
                    return is_null($perm->feature_id) || in_array($perm->feature_id, $enabledFeatureIds);
                })
                ->pluck('key')
                ->values()
                ->toArray();
        }

        $branches = [];
        if ($this->relationLoaded('branches') && $this->branches) {
            $branches = $this->branches->map(function ($branch) {
                return [
                    'id' => $branch->id,
                    'name' => $branch->name,
                ];
            })->values()->toArray();
        }

        $typeLabels = [
            'doctor' => 'طبيب',
            'secretary' => 'سكرتيرة',
            'nurse' => 'تمريض',
        ];

        return [
            'id' => $this->id,
            'clinic_id' => $this->clinic_id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'staff_type' => $this->staff_type,
            'staff_type_label' => $typeLabels[$this->staff_type] ?? $this->staff_type,
            'role_id' => $this->role_id,
            'role_name' => $this->role ? $this->role->name : null,
            'permissions' => $permissions,
            'is_active' => (bool) $this->is_active,
            'branches' => $branches,
            'last_login_at' => $this->last_login_at ? $this->last_login_at->toDateTimeString() : null,
            'created_at' => $this->created_at ? $this->created_at->toDateTimeString() : null,
        ];
    }
}
