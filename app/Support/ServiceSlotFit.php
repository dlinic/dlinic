<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Validation\ValidationException;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Modules\Appointment\Models\Schedule;
use Modules\Appointment\Models\Service;
use Modules\Clinic\Models\Branch;

/**
 * In fixed-slot booking every service must fit inside one slot; otherwise a long
 * service runs into the next patient's appointment. Capacity (first-come) clinics
 * have no slots, so the rule does not apply to them.
 */
final class ServiceSlotFit
{
    public const DEFAULT_SLOT_MINUTES = 30;

    /** Minutes in a service's free-text duration ("40", "40 دقيقة", "ساعة", "نصف ساعة"), or null if none can be read. */
    public static function minutes(string|int|float|null $text): ?int
    {
        $text = trim((string) $text);
        if ($text === '') {
            return null;
        }
        $text = strtr($text, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        $lower = mb_strtolower($text);
        $mentionsHour = str_contains($lower, 'ساع') || str_contains($lower, 'hour') || str_contains($lower, 'hr');
        $mentionsMinute = str_contains($lower, 'دقي') || str_contains($lower, 'min');

        if (preg_match('/\d+(?:[.,]\d+)?/', $text, $m)) {
            $number = (float) str_replace(',', '.', $m[0]);

            return (int) round($mentionsHour && ! $mentionsMinute ? $number * 60 : $number);
        }
        if (str_contains($lower, 'نصف ساع') || str_contains($lower, 'half')) {
            return 30;
        }
        if (str_contains($lower, 'ربع ساع') || str_contains($lower, 'quarter')) {
            return 15;
        }
        if ($mentionsHour) {
            return 60;
        }

        return null;
    }

    public static function usesSlots(int $clinicId): bool
    {
        $setting = ClinicAppointmentSetting::withoutGlobalScopes()->where('clinic_id', $clinicId)->first();

        return ! $setting || (bool) $setting->is_time_slot_enabled;
    }

    /** Shortest active slot in the clinic (or in one branch). */
    public static function shortestSlot(int $clinicId, ?int $branchId = null): ?int
    {
        $durations = Schedule::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('is_active', true)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->pluck('slot_duration')
            ->map(fn ($d) => (int) ($d ?: self::DEFAULT_SLOT_MINUTES));

        return $durations->isEmpty() ? null : (int) $durations->min();
    }

    /** The longest active service offered in a branch (services with no branch count for every branch). */
    public static function longestService(int $clinicId, ?int $branchId = null): ?array
    {
        $longest = null;
        $services = Service::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('is_active', true)
            ->when($branchId, fn ($q) => $q->where(fn ($w) => $w->whereNull('branch_id')->orWhere('branch_id', $branchId)))
            ->get(['id', 'title', 'estimated_duration']);
        foreach ($services as $service) {
            $minutes = self::minutes($service->estimated_duration);
            if ($minutes !== null && ($longest === null || $minutes > $longest['minutes'])) {
                $longest = ['title' => (string) $service->title, 'minutes' => $minutes];
            }
        }

        return $longest;
    }

    public static function guardService(Service $service): void
    {
        if (! $service->is_active || ! $service->clinic_id || ! self::usesSlots((int) $service->clinic_id)) {
            return;
        }
        $minutes = self::minutes($service->estimated_duration);
        $slot = self::shortestSlot((int) $service->clinic_id, $service->branch_id ? (int) $service->branch_id : null);
        if ($minutes !== null && $slot !== null && $minutes > $slot) {
            throw ValidationException::withMessages([
                'estimated_duration' => __('booking_rules.service_longer_than_slot', ['minutes' => $minutes, 'slot' => $slot]),
            ]);
        }
    }

    public static function guardSchedule(Schedule $schedule): void
    {
        if (! $schedule->is_active) {
            return;
        }
        $clinicId = (int) ($schedule->clinic_id ?: Branch::withoutGlobalScopes()->whereKey($schedule->branch_id)->value('clinic_id'));
        if ($clinicId < 1 || ! self::usesSlots($clinicId)) {
            return;
        }
        $slot = (int) ($schedule->slot_duration ?: self::DEFAULT_SLOT_MINUTES);
        $longest = self::longestService($clinicId, $schedule->branch_id ? (int) $schedule->branch_id : null);
        if ($longest && $longest['minutes'] > $slot) {
            throw ValidationException::withMessages([
                'slot_duration' => __('booking_rules.slot_shorter_than_service', ['slot' => $slot, 'service' => $longest['title'], 'minutes' => $longest['minutes']]),
            ]);
        }
    }

    public static function guardSwitchToSlots(ClinicAppointmentSetting $setting): void
    {
        $clinicId = (int) $setting->clinic_id;
        foreach (Schedule::withoutGlobalScopes()->where('clinic_id', $clinicId)->where('is_active', true)->get() as $schedule) {
            $slot = (int) ($schedule->slot_duration ?: self::DEFAULT_SLOT_MINUTES);
            $longest = self::longestService($clinicId, $schedule->branch_id ? (int) $schedule->branch_id : null);
            if ($longest && $longest['minutes'] > $slot) {
                throw ValidationException::withMessages([
                    'is_time_slot_enabled' => __('booking_rules.slot_shorter_than_service', ['slot' => $slot, 'service' => $longest['title'], 'minutes' => $longest['minutes']]),
                ]);
            }
        }
    }
}
