<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicAppConfigResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $clinic = $this->resource['clinic'] ?? $this->resource;
        $appConfig = $clinic->app ?? null;

        return [
            'clinic' => [
                'id' => $clinic->id,
                'name' => method_exists($clinic, 'localized') ? $clinic->localized('name') : $clinic->name,
                'slug' => $clinic->slug,
                'doctor_name' => method_exists($clinic, 'localized') ? $clinic->localized('doctor_name') : $clinic->doctor_name,
                'description' => method_exists($clinic, 'localized') ? $clinic->localized('description') : $clinic->description,
                'logo_url' => $clinic->logo_url ? (str_starts_with($clinic->logo_url, 'http') ? $clinic->logo_url : url($clinic->logo_url)) : null,
                'primary_color' => $clinic->primary_color,
                'secondary_color' => $clinic->secondary_color,
                'app_type' => $clinic->app_type,
            ],
            'app_config' => $appConfig ? [
                'app_name' => method_exists($appConfig, 'localized') ? $appConfig->localized('app_name') : $appConfig->app_name,
                'primary_color' => $appConfig->primary_color,
                'secondary_color' => $appConfig->secondary_color,
                'android_package_name' => $appConfig->android_package_name,
                'ios_bundle_id' => $appConfig->ios_bundle_id,
                'version' => $appConfig->version,
                'build_number' => $appConfig->build_number,
                'status' => $appConfig->status,
                'google_play_url' => $appConfig->google_play_url,
                'app_store_url' => $appConfig->app_store_url,
            ] : null,
            'features' => $this->resource['features'] ?? [],
            // Documented null: No database table or column exists for dynamic onboarding slides; client falls back cleanly to local icon-based slides
            'onboarding_slides' => null,
        ];
    }
}
