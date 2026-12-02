<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Normalizes optional English localization input before persistence.
 */
final class LocalizationSanitizer
{
    /**
     * Convert empty or whitespace-only strings to null so runtime fallback
     * can reliably use the canonical Arabic value.
     */
    public static function nullableString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * Remove blank items from an optional localized list.
     *
     * @param  array<int|string, mixed>|null  $items
     * @return array<int|string, mixed>|null
     */
    public static function nullableArray(?array $items): ?array
    {
        if ($items === null) {
            return null;
        }

        $filtered = [];
        $preserveKeys = ! array_is_list($items);

        foreach ($items as $key => $item) {
            if (is_string($item)) {
                $trimmed = trim($item);
                if ($trimmed === '') {
                    continue;
                }

                $filtered[$key] = $trimmed;
                continue;
            }

            if (is_array($item)) {
                $nested = self::nullableArray($item);
                if ($nested === null) {
                    continue;
                }

                $filtered[$key] = $nested;
                continue;
            }

            if ($item === null) {
                continue;
            }

            $filtered[$key] = $item;
        }

        if ($filtered === []) {
            return null;
        }

        return $preserveKeys ? $filtered : array_values($filtered);
    }
}
