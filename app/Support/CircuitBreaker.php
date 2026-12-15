<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * A simple circuit breaker for an outside service (Firebase, Cloudflare TURN): after
 * FAILURES failed calls in a row (unreachable / timed out / 5xx), calls are skipped for
 * OPEN_SECONDS, so a service that is down does not make every request wait for its
 * timeout. The first call after that tries the service again; one success closes it.
 *
 * Not used for payment gateways: a payment attempt must always really try, and say so when it fails.
 */
final class CircuitBreaker
{
    private const FAILURES = 5;

    private const OPEN_SECONDS = 60;

    public static function isOpen(string $service): bool
    {
        return Cache::has(self::openKey($service));
    }

    public static function recordFailure(string $service): void
    {
        $key = self::countKey($service);
        Cache::add($key, 0, self::OPEN_SECONDS * 5);
        $failures = (int) Cache::increment($key);
        if ($failures >= self::FAILURES && Cache::add(self::openKey($service), true, self::OPEN_SECONDS)) {
            Cache::forget($key);
            Log::warning('[circuit-breaker] '.$service.' failed '.$failures.' times in a row: calls paused for '.self::OPEN_SECONDS.'s');
        }
    }

    public static function recordSuccess(string $service): void
    {
        Cache::forget(self::countKey($service));
    }

    private static function countKey(string $service): string
    {
        return 'circuit-breaker:'.$service.':failures';
    }

    private static function openKey(string $service): string
    {
        return 'circuit-breaker:'.$service.':open';
    }
}
