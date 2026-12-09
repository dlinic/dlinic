<?php

declare(strict_types=1);

namespace Modules\Clinic\Services;

use App\Models\Clinic;
use Modules\Appointment\Enums\DepositType;
use Modules\Appointment\Models\ClinicAppointmentSetting;

class ClinicAppointmentSettingsService
{
    private const DEFAULTS = [
        'is_time_slot_enabled' => true,
        'booking_window_days' => 7,
        'requires_approval' => false,
        'payment_timeout_hours' => 10,
        'followup_window_days' => 14,
        'followup_fee' => 0.00,
        'deposit_type' => DepositType::NONE,
        'deposit_amount' => 0.00,
        'cancellation_refund_days' => 0,
        'cancellation_refund_hours' => 0,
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
        $setting = ClinicAppointmentSetting::firstOrCreate(['clinic_id' => $clinicId], self::DEFAULTS);

        return [
            'success' => true,
            'message' => __('تم استرجاع إعدادات المواعيد للعيادة بنجاح.'),
            'data' => $this->format($setting),
        ];
    }

    public function update(int $clinicId, array $validated): array
    {
        $setting = ClinicAppointmentSetting::firstOrCreate(['clinic_id' => $clinicId], self::DEFAULTS);

        if (array_key_exists('auto_confirm_booking', $validated) && ! array_key_exists('requires_approval', $validated)) {
            $validated['requires_approval'] = ! (bool) $validated['auto_confirm_booking'];
        }
        unset($validated['auto_confirm_booking'], $validated['id'], $validated['clinic_id'], $validated['preparation_instructions']);

        if (isset($validated['deposit_type']) && is_string($validated['deposit_type'])) {
            $validated['deposit_type'] = DepositType::tryFromOrDefault($validated['deposit_type']);
        }

        $setting->update($validated);
        $setting->refresh();

        return [
            'success' => true,
            'message' => __('تم تحديث إعدادات المواعيد للعيادة بنجاح.'),
            'data' => $this->format($setting),
        ];
    }

    private function format(ClinicAppointmentSetting $setting): array
    {
        $depositType = $setting->deposit_type instanceof DepositType
            ? $setting->deposit_type
            : DepositType::tryFromOrDefault(is_string($setting->deposit_type) ? $setting->deposit_type : null);

        return [
            'id' => $setting->id,
            'clinic_id' => (int) $setting->clinic_id,
            'is_time_slot_enabled' => (bool) $setting->is_time_slot_enabled,
            'booking_window_days' => (int) $setting->booking_window_days,
            'requires_approval' => (bool) $setting->requires_approval,
            'auto_confirm_booking' => ! (bool) $setting->requires_approval,
            'payment_timeout_hours' => (int) $setting->payment_timeout_hours,
            'followup_window_days' => (int) $setting->followup_window_days,
            'followup_fee' => (float) $setting->followup_fee,
            'deposit_type' => $depositType->value,
            'deposit_type_label' => $depositType->label(),
            'deposit_amount' => (float) ($setting->deposit_amount ?? 0.00),
            'cancellation_refund_days' => (int) ($setting->cancellation_refund_days ?? 0),
            'cancellation_refund_hours' => (int) ($setting->cancellation_refund_hours ?? 0),
            'created_at' => $setting->created_at?->toISOString(),
            'updated_at' => $setting->updated_at?->toISOString(),
        ];
    }
}
