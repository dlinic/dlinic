<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use App\Models\Clinic;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicProfileResource extends JsonResource
{
    public static $wrap = null;

    protected bool $canEdit = false;

    public function withCanEdit(bool $canEdit): static
    {
        $this->canEdit = $canEdit;
        return $this;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'clinic'       => $this->formatClinicData($this->resource),
            'subscription' => $this->formatSubscriptionData($this->resource),
            'features'     => $this->formatFeaturesData($this->resource),
            'permissions'  => [
                'can_edit' => $this->canEdit,
            ],
        ];
    }

    protected function formatClinicData(Clinic $clinic): array
    {
        return [
            'id'                 => $clinic->id,
            'name'               => $clinic->localized('name'),
            'name_en'            => $clinic->name_en,
            'slug'               => $clinic->slug,
            'doctor_name'        => $clinic->localized('doctor_name'),
            'doctor_name_en'     => $clinic->doctor_name_en,
            'doctor_phone'       => $clinic->doctor_phone,
            'doctor_email'       => $clinic->doctor_email,
            'description'        => $clinic->localized('description'),
            'description_en'     => $clinic->description_en,
            'logo'               => $clinic->logo,
            'logo_url'           => $clinic->logo_url ? (str_starts_with($clinic->logo_url, 'http') ? $clinic->logo_url : url($clinic->logo_url)) : null,
            'primary_color'      => $clinic->primary_color,
            'secondary_color'    => $clinic->secondary_color,
            'status'             => $clinic->status,
            'app_type'           => $clinic->app_type,
        ];
    }

    protected function formatSubscriptionData(Clinic $clinic): array
    {
        $activeSub = $clinic->activeSubscription;
        $package = $activeSub?->package;

        $startsAt = $clinic->starts_at ?? $activeSub?->starts_at;
        $endsAt = $clinic->ends_at ?? $activeSub?->ends_at;

        $daysRemaining = null;
        $statusKey = 'active';
        $statusLabel = __('نشط');

        if ($endsAt) {
            $endDate = Carbon::parse($endsAt)->endOfDay();
            $now = Carbon::now();
            $daysRemaining = (int) $now->diffInDays($endDate, false);

            if ($daysRemaining < 0) {
                $statusKey = 'expired';
                $statusLabel = __('منتهي');
                $daysRemaining = 0;
            } elseif ($daysRemaining <= 7) {
                $statusKey = 'expiring_soon';
                $statusLabel = __('ينتهي قريباً');
            } else {
                $statusKey = 'active';
                $statusLabel = __('نشط');
            }
        }

        return [
            'package_name'        => $package ? $package->name : __('الباقة الأساسية'),
            'package_id'          => $package?->id,
            'billing_cycle'       => $activeSub?->billing_cycle ?? 'monthly',
            'billing_cycle_label' => ($activeSub?->billing_cycle === 'yearly') ? __('سنوي') : __('شهري'),
            'amount'              => (float) ($activeSub?->net_amount ?: ($activeSub?->amount ?: ($package?->price ?? 0))),
            'starts_at'           => $startsAt ? Carbon::parse($startsAt)->format('Y-m-d') : null,
            'ends_at'             => $endsAt ? Carbon::parse($endsAt)->format('Y-m-d') : null,
            'days_remaining'      => $daysRemaining,
            'status'              => $statusKey,
            'status_label'        => $statusLabel,
            'can_renew'           => $statusKey !== 'active',
            'can_upgrade'         => true,
        ];
    }

    protected function formatFeaturesData(Clinic $clinic): array
    {
        $features = [];
        $clinicFeatures = $clinic->clinicFeatures ?? collect();

        foreach ($clinicFeatures as $cf) {
            $feature = $cf->feature;
            if (!$feature) {
                continue;
            }

            $features[] = [
                'id'             => $feature->id,
                'name'           => $feature->localized('name'),
                'name_en'        => $feature->name_en,
                'key'            => $feature->key,
                'is_enabled'     => (bool) $cf->is_enabled,
                'description'    => $feature->localized('description'),
                'description_en' => $feature->description_en,
            ];
        }

        return $features;
    }
}
