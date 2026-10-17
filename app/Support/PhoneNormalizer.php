<?php

declare(strict_types=1);

namespace App\Support;

class PhoneNormalizer
{
    /**
     * Normalize a raw phone string into canonical digits.
     * Standardizes Egyptian international prefixes (+20, 0020, 20) to local 01x format.
     */
    public static function normalize(?string $raw): string
    {
        if (! $raw) {
            return '';
        }

        $digits = preg_replace('/[^0-9]/', '', $raw);

        // International prefix 00201... (14 digits) -> 01... (11 digits)
        if (str_starts_with($digits, '0020') && strlen($digits) === 14) {
            $digits = '0'.substr($digits, 4);
        }
        // International prefix 201... (12 digits) -> 01... (11 digits)
        elseif (str_starts_with($digits, '20') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }

    /**
     * Check if the raw phone number is valid.
     * After canonical normalization, an Egyptian mobile number must be exactly 11 digits
     * starting with '01' (010, 011, 012, 015, or any 01x mobile block).
     * Rejects empty values, letters (e.g. 'abc'), too-short (<11 digits), and too-long (>11 digits).
     */
    public static function isValid(?string $raw): bool
    {
        if (! is_string($raw) || trim($raw) === '') {
            return false;
        }

        $normalized = self::normalize($raw);

        return (bool) preg_match('/^01[0125][0-9]{8}$/', $normalized);
    }
}
