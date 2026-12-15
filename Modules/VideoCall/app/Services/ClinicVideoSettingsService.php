<?php

declare(strict_types=1);

namespace Modules\VideoCall\Services;

use App\Models\Clinic;
use Modules\VideoCall\Models\ClinicVideoSetting;

class ClinicVideoSettingsService
{
    private const DEFAULTS = [
        'is_enabled' => true,
        'booking_mode' => 'require_approval',
        'consultation_fee' => 300.00,
        'duration_minutes' => 30,
        'payment_window_hours' => 3,
        'change_window_days' => 1,
        'on_time_up' => 'continue',
        'extension_minutes' => 10,
    ];

    public function findClinic(mixed $requestedClinicId, mixed $userClinicId, mixed $sessionClinicId): ?Clinic
    {
        if ($requestedClinicId) {
            return Clinic::find($requestedClinicId);
        }
        if ($userClinicId) {
            return Clinic::find($userClinicId);
        }
        if ($sessionClinicId) {
            return Clinic::find($sessionClinicId);
        }

        return Clinic::first();
    }

    public function show(int $clinicId): array
    {
        $setting = $this->getSettings($clinicId);

        return [
            'success' => true,
            'message' => __('تم جلب إعدادات استشارات الفيديو للعيادة بنجاح.'),
            'data' => $this->format($setting),
        ];
    }

    public function update(int $clinicId, array $data): array
    {
        $setting = $this->updateSettings($clinicId, $data);

        return [
            'success' => true,
            'message' => __('تم تحديث إعدادات استشارات الفيديو بنجاح.'),
            'data' => $this->format($setting),
        ];
    }

    public function updateSettings(int $clinicId, array $data): ClinicVideoSetting
    {
        $setting = $this->getSettings($clinicId);
        $fields = [];

        foreach (['is_enabled', 'booking_mode', 'consultation_fee', 'duration_minutes', 'payment_window_hours', 'change_window_days', 'on_time_up', 'extension_minutes'] as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }
            if ($key === 'booking_mode' && empty($data[$key])) {
                continue;
            }
            $fields[$key] = match ($key) {
                'is_enabled' => (bool) $data[$key],
                'booking_mode' => (string) $data[$key],
                'on_time_up' => $data[$key] === 'end' ? 'end' : 'continue',
                'consultation_fee' => (float) $data[$key],
                'duration_minutes', 'payment_window_hours', 'change_window_days' => (int) $data[$key],
                'extension_minutes' => max(1, min(30, (int) $data[$key])),
            };
        }

        if ($fields !== []) {
            $setting->update($fields);
            $setting->refresh();
        }

        return $setting;
    }

    /** Online calls are on only when the clinic turned them on AND its plan includes them. */
    public function isFeatureEnabled(int $clinicId): bool
    {
        if (! (bool) $this->getSettings($clinicId)->is_enabled) {
            return false;
        }

        // Read inside the clinic's own context, so the answer is right from anywhere (jobs included).
        return (bool) app(\App\Services\Tenancy\TenantManager::class)->runForRequiredClinicReadOnly(
            $clinicId,
            fn () => (bool) \App\Models\Clinic::find($clinicId)?->hasFeature('video-consultations')
        );
    }

    public function getSettings(int $clinicId): ClinicVideoSetting
    {
        return ClinicVideoSetting::firstOrCreate(['clinic_id' => $clinicId], self::DEFAULTS);
    }

    private function format(ClinicVideoSetting $setting): array
    {
        return [
            'id' => $setting->id,
            'clinic_id' => (int) $setting->clinic_id,
            'is_enabled' => (bool) $setting->is_enabled,
            'booking_mode' => (string) $setting->booking_mode,
            'booking_mode_label' => $setting->booking_mode === 'auto_confirm' ? __('تأكيد فوري بعد الدفع') : __('تتطلب موافقة العيادة أولاً'),
            'consultation_fee' => (float) $setting->consultation_fee,
            'duration_minutes' => (int) $setting->duration_minutes,
            'payment_window_hours' => (int) $setting->payment_window_hours,
            'change_window_days' => (int) ($setting->change_window_days ?? 1),
            'on_time_up' => (string) ($setting->on_time_up ?? 'continue'),
            'extension_minutes' => (int) ($setting->extension_minutes ?? 10),
            'created_at' => $setting->created_at?->toISOString(),
            'updated_at' => $setting->updated_at?->toISOString(),
        ];
    }
}
