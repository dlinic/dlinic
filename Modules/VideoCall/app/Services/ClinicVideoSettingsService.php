<?php

declare(strict_types=1);

namespace Modules\VideoCall\Services;

use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;
use Modules\VideoCall\Models\ClinicVideoSetting;

class ClinicVideoSettingsService
{
    public const FEATURE_KEY = 'video-consultations';

    /**
     * Check if video consultations feature is active for this clinic.
     */
    public function isFeatureEnabled(int $clinicId): bool
    {
        $feature = Feature::where('key', self::FEATURE_KEY)->first();
        if (!$feature) {
            return false;
        }

        $query = ClinicFeature::where('clinic_id', $clinicId)
            ->where('feature_id', $feature->id)
            ->where('is_enabled', true);

        if (\Illuminate\Support\Facades\Schema::hasColumn('clinic_features', 'is_active')) {
            $query->where('is_active', true);
        }

        return $query->exists();
    }

    /**
     * Get or create clinic video settings.
     */
    public function getSettings(int $clinicId): ClinicVideoSetting
    {
        return ClinicVideoSetting::firstOrCreate(
            ['clinic_id' => $clinicId],
            [
                'booking_mode'         => 'require_approval',
                'consultation_fee'     => 300.00,
                'duration_minutes'     => 30,
                'payment_window_hours' => 3,
                'is_enabled'           => true,
            ]
        );
    }

    /**
     * Update settings for clinic.
     */
    public function updateSettings(int $clinicId, array $data): ClinicVideoSetting
    {
        $settings = $this->getSettings($clinicId);

        $settings->update([
            'booking_mode'         => $data['booking_mode'] ?? $settings->booking_mode,
            'consultation_fee'     => isset($data['consultation_fee']) ? (float)$data['consultation_fee'] : $settings->consultation_fee,
            'duration_minutes'     => isset($data['duration_minutes']) ? (int)$data['duration_minutes'] : $settings->duration_minutes,
            'payment_window_hours' => isset($data['payment_window_hours']) ? (int)$data['payment_window_hours'] : $settings->payment_window_hours,
            'is_enabled'           => isset($data['is_enabled']) ? (bool)$data['is_enabled'] : $settings->is_enabled,
        ]);

        return $settings;
    }
}
