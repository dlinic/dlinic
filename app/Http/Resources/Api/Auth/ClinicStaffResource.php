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
        if ($this->relationLoaded('role') && $this->role) {
            $permissions = $this->role->permissions()
                ->where('is_active', true)
                ->pluck('key')
                ->toArray();
        } elseif ($this->role) {
            $permissions = $this->role->permissions()
                ->where('is_active', true)
                ->pluck('key')
                ->toArray();
        }

        return [
            'id' => $this->id,
            'clinic_id' => $this->clinic_id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'staff_type' => $this->staff_type,
            'role_id' => $this->role_id,
            'role_name' => $this->role ? $this->role->name : null,
            'permissions' => $permissions,
            'last_login_at' => $this->last_login_at ? $this->last_login_at->toDateTimeString() : null,
        ];
    }
}
