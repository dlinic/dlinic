<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The on/off switches a doctor sets on the "payment methods" screen
 * (saved by DoctorAdminHubService under the clinic_payment_methods key).
 * A method is on unless the clinic turned it off.
 */
final class ClinicPaymentToggles
{
    /** Payment method id (as PaymentManager lists it) => switch key. */
    public const SWITCH_FOR_METHOD = [
        'cash' => 'cash_on_arrival_enabled',
        'card' => 'card_enabled',
        'wallet' => 'vodafone_cash_enabled',
    ];

    /** @return array<string, mixed> */
    public static function for(int $clinicId): array
    {
        if ($clinicId < 1) {
            return [];
        }

        // Same cache key and table DoctorAdminHubService::getClinicState/setClinicState use.
        $cacheKey = 'doctor_hub_c'.$clinicId.'_clinic_payment_methods';
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            // The doctor saves the switches inside the clinic's own database: read them there,
            // also from a webhook or a command that runs outside that clinic.
            $raw = app(\App\Services\Tenancy\TenantManager::class)->runForRequiredClinicReadOnly($clinicId, function () use ($clinicId) {
                $connection = config('tenancy.tenant_connection', 'tenant');
                if (! \App\Support\TableCheck::exists('clinic_settings')) {
                    return null;
                }

                return DB::connection($connection)->table('clinic_settings')
                    ->where('clinic_id', $clinicId)
                    ->where('key', 'clinic_payment_methods')
                    ->value('value');
            });
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            $toggles = is_array($decoded) ? $decoded : [];
            // Kept like DoctorAdminHubService::setClinicState keeps it (that save replaces it).
            Cache::put($cacheKey, $toggles, now()->addDays(30));

            return $toggles;
        } catch (\Throwable) {
            // Not cached: a passing database error must not switch methods off or on for 30 days.
            return [];
        }
    }

    public static function allows(int $clinicId, string $methodId): bool
    {
        $switch = self::SWITCH_FOR_METHOD[$methodId] ?? null;
        if ($switch === null) {
            return true;
        }
        $toggles = self::for($clinicId);

        return ! array_key_exists($switch, $toggles) || (bool) $toggles[$switch];
    }
}
