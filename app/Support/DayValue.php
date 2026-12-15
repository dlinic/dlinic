<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * A plain "Y-m-d" day for comparing with a DATE column. `where('col', DayValue::of($d))`
 * gives the same rows as `whereDate('col', $d)` on a DATE column, but MySQL can use the
 * column's index (whereDate wraps the column in DATE(), which turns the index off).
 */
final class DayValue
{
    public static function of(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse($value)->toDateString();
            } catch (\Throwable) {
                return $value; // left as it was: the query decides, as before
            }
        }

        return $value;
    }
}
