<?php

declare(strict_types=1);

namespace Modules\Appointment\Services;

use App\Models\Clinic;
use Modules\Appointment\Enums\DepositType;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Modules\Clinic\Models\Branch;

class AppointmentSettingsService
{
    public function getSettingsPayload(int $clinicId): array
    {
        $setting = ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();

        return [
            'success' => true,
            'data' => $this->formatSetting($setting, $clinicId),
        ];
    }

    public function updateSettings(int $clinicId, array $data): array
    {
        $payload = [];
        foreach ([
            'is_time_slot_enabled' => static fn ($value) => (bool) $value,
            'booking_window_days' => static fn ($value) => $value !== null ? (int) $value : null,
            'requires_approval' => static fn ($value) => (bool) $value,
            'payment_timeout_hours' => static fn ($value) => (int) $value,
            'followup_window_days' => static fn ($value) => (int) $value,
            'followup_fee' => static fn ($value) => (float) $value,
            'deposit_amount' => static fn ($value) => (float) $value,
            'cancellation_refund_days' => static fn ($value) => (int) $value,
            'cancellation_refund_hours' => static fn ($value) => (int) $value,
        ] as $key => $cast) {
            if (array_key_exists($key, $data)) {
                $payload[$key] = $cast($data[$key]);
            }
        }

        if (array_key_exists('deposit_type', $data)) {
            $payload['deposit_type'] = is_string($data['deposit_type'])
                ? DepositType::tryFromOrDefault($data['deposit_type'])
                : $data['deposit_type'];
        }

        if (array_key_exists('preparation_instructions', $data)) {
            $instructions = $data['preparation_instructions'];
            if (is_string($instructions)) {
                $decoded = json_decode($instructions, true);
                $payload['preparation_instructions'] = json_last_error() === JSON_ERROR_NONE ? $decoded : $instructions;
            } else {
                $payload['preparation_instructions'] = $instructions;
            }
        }

        $setting = ClinicAppointmentSetting::updateOrCreate(['clinic_id' => $clinicId], $payload);

        return [
            'success' => true,
            'message' => 'تم حفظ إعدادات الحجز بنجاح.',
            'data' => $this->formatSetting($setting, $clinicId),
        ];
    }

    public function getPreparationInstructions(?int $actingClinicId, mixed $requestedClinicId, mixed $branchId): ?array
    {
        $clinic = $actingClinicId ? Clinic::find($actingClinicId) : null;
        if (! $clinic && $requestedClinicId) {
            $clinic = Clinic::find((int) $requestedClinicId);
        }
        if (! $clinic && $branchId) {
            $branch = Branch::find($branchId);
            $clinic = $branch?->clinic_id ? Clinic::find($branch->clinic_id) : null;
        }
        if (! $clinic) {
            return null;
        }

        $setting = ClinicAppointmentSetting::where('clinic_id', $clinic->id)->first();

        return [
            'success' => true,
            'clinic' => [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'slug' => $clinic->slug,
                'doctor_name' => $clinic->doctor_name,
            ],
            'data' => $setting?->preparation_instructions ?? ClinicAppointmentSetting::defaultPreparationInstructions(),
        ];
    }

    private function formatSetting(?ClinicAppointmentSetting $setting, int $clinicId): array
    {
        $isTimeSlotEnabled = $setting ? (bool) $setting->is_time_slot_enabled : true;
        $depositType = $setting?->deposit_type;

        return [
            'clinic_id' => $clinicId,
            'is_time_slot_enabled' => $isTimeSlotEnabled,
            'booking_mode' => $isTimeSlotEnabled ? 'time_slots' : 'capacity',
            'booking_window_days' => $setting ? $setting->booking_window_days : 7,
            'requires_approval' => (bool) ($setting?->requires_approval ?? false),
            'payment_timeout_hours' => (int) ($setting?->payment_timeout_hours ?? 10),
            'followup_window_days' => (int) ($setting?->followup_window_days ?? 14),
            'followup_fee' => (float) ($setting?->followup_fee ?? 0.00),
            'deposit_type' => $depositType instanceof DepositType ? $depositType->value : (string) ($depositType ?? 'none'),
            'deposit_amount' => (float) ($setting?->deposit_amount ?? 0.00),
            'cancellation_refund_days' => (int) ($setting?->cancellation_refund_days ?? 0),
            'cancellation_refund_hours' => (int) ($setting?->cancellation_refund_hours ?? 0),
            'preparation_instructions' => $setting?->preparation_instructions ?? ClinicAppointmentSetting::defaultPreparationInstructions(),
        ];
    }
}
