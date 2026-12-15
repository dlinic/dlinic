<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Clinic;
use Carbon\CarbonImmutable;

/**
 * Clinic time zone helpers. Booking rules still run on the app time zone;
 * these only label times so an app in another zone can show them correctly.
 */
final class ClinicTime
{
    /** @var array<int, string> */
    private static array $zones = [];

    public static function zoneFor(?int $clinicId): string
    {
        $fallback = (string) config('app.timezone', 'Africa/Cairo');
        if (! $clinicId) {
            return $fallback;
        }

        if (! isset(self::$zones[$clinicId]) || app()->runningUnitTests()) {
            $zone = null;
            try {
                $zone = Clinic::query()->whereKey($clinicId)->value('timezone');
            } catch (\Throwable) {
                // Column not there yet (deploy in progress): use the app zone.
            }
            self::$zones[$clinicId] = self::valid($zone) ? (string) $zone : $fallback;
        }

        return self::$zones[$clinicId];
    }

    /** "2026-12-20" + "14:00:00" in the clinic's zone, as ISO-8601 with offset. */
    public static function iso(?string $date, ?string $time, string $zone): ?string
    {
        if (! $date || ! $time) {
            return null;
        }

        try {
            return CarbonImmutable::parse(substr($date, 0, 10).' '.$time, $zone)->toIso8601String();
        } catch (\Throwable) {
            return null;
        }
    }

    public static function valid(?string $zone): bool
    {
        return is_string($zone) && $zone !== '' && in_array($zone, \DateTimeZone::listIdentifiers(), true);
    }
}
