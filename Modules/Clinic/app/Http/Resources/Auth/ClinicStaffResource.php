<?php

namespace Modules\Clinic\Http\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicStaffResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Pre-resolved enabled feature IDs for this clinic.
     * Set via withEnabledFeatureIds() to avoid an N+1 DB query per staff record
     * when rendering a list of staff members.
     */
    private ?array $enabledFeatureIds = null;

    /**
     * Inject the enabled feature IDs so the resource does not need to query
     * the database itself (prevents N+1 in list endpoints).
     */
    public function withEnabledFeatureIds(array $ids): static
    {
        $this->enabledFeatureIds = $ids;

        return $this;
    }

    /**
     * Transform the staff resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'clinic_id'        => $this->clinic_id,
            'name'             => $this->localized('name'),
            'name_en'          => $this->name_en,
            'title'            => $this->localized('title'),
            'title_en'         => $this->title_en,
            'specialty'        => $this->localized('specialty'),
            'specialty_en'     => $this->specialty_en,
            'bio'              => $this->localized('bio'),
            'bio_en'           => $this->bio_en,
            'phone'            => $this->phone,
            'email'            => $this->email,
            'staff_type'       => $this->staff_type,
            'staff_type_label' => $this->staffTypeLabel(),
            'role_id'          => $this->role_id,
            'role_name'        => $this->role && method_exists($this->role, 'localized') ? $this->role->localized('name') : $this->role?->name,
            'permissions'          => $this->resolvePermissions(),
            'is_active'            => (bool) $this->is_active,
            'must_change_password' => (bool) $this->must_change_password,
            'branches'             => $this->resolveBranches(),
            'created_at'       => $this->created_at?->toDateTimeString(),
            'locale'           => $this->locale ?? 'ar',
            'theme_mode'       => $this->theme_mode ?? 'light',
            'avatar'           => $this->avatar_url,
            'shift'            => $this->formatWorkingShift(),
            'status'           => $this->is_active ? __('نشط') : __('موقوف'),
        ];
    }

    // -------------------------------------------------------------------------
    // PRIVATE HELPERS
    // -------------------------------------------------------------------------

    /**
     * Return the human-readable label for the staff type.
     */
    private function staffTypeLabel(): string
    {
        return match ($this->staff_type) {
            'doctor'    => __('طبيب'),
            'secretary' => __('سكرتيرة'),
            'nurse'     => __('تمريض'),
            default     => $this->staff_type,
        };
    }

    /**
     * Return the list of active permission keys for this staff member,
     * filtered by the clinic's currently enabled features.
     *
     * If $enabledFeatureIds was injected via withEnabledFeatureIds(), we use it
     * directly (no DB query). Otherwise we fall back to querying it on the spot
     * (single-record endpoints where N+1 is not a concern).
     */
    private function resolvePermissions(): array
    {
        if (! $this->role) {
            return [];
        }

        $enabledFeatureIds = $this->enabledFeatureIds
            ?? \Modules\Clinic\Models\ClinicFeature::where('clinic_id', $this->clinic_id)
                ->where('is_enabled', true)
                ->pluck('feature_id')
                ->toArray();

        $permissions = $this->relationLoaded('role') && $this->role->relationLoaded('permissions')
            ? $this->role->permissions
            : $this->role->permissions()->get();

        return $permissions
            ->where('is_active', true)
            ->filter(fn ($p) => is_null($p->feature_id) || in_array($p->feature_id, $enabledFeatureIds))
            ->pluck('key')
            ->values()
            ->toArray();
    }

    /**
     * Return branch id/name pairs if the relation is loaded.
     */
    private function resolveBranches(): array
    {
        if (! $this->relationLoaded('branches') || ! $this->branches) {
            return [];
        }

        return $this->branches
            ->map(fn ($b) => [
                'id'      => $b->id,
                'name'    => method_exists($b, 'localized') ? $b->localized('name') : $b->name,
                'name_en' => $b->name_en ?? null,
            ])
            ->values()
            ->toArray();
    }
}
