<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;

final class IndexableDate
{
    /** Return the exclusive next-day bound for a valid ISO date filter. */
    public static function nextDay(mixed $value): ?string
    {
        if (! is_string($value) || $value === '9999-12-31' || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $value)->addDay()->toDateString();
    }
}
