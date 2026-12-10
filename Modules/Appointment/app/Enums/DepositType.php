<?php

declare(strict_types=1);

namespace Modules\Appointment\Enums;

enum DepositType: string
{
    case NONE = 'none';
    case FIXED = 'fixed';
    case PERCENTAGE = 'percentage';

    /**
     * Get the user-facing label for each deposit type in the current language.
     */
    public function label(): string
    {
        return match ($this) {
            self::NONE => __('بدون عربون'),
            self::FIXED => __('مبلغ ثابت (ج.م)'),
            self::PERCENTAGE => __('نسبة مئوية (%)'),
        };
    }

    /**
     * Get an associative array of all values to labels for dropdowns.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::NONE->value => self::NONE->label(),
            self::FIXED->value => self::FIXED->label(),
            self::PERCENTAGE->value => self::PERCENTAGE->label(),
        ];
    }

    /**
     * Return all enum string values.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Try to parse a string value to DepositType or return default NONE.
     */
    public static function tryFromOrDefault(?string $value, self $default = self::NONE): self
    {
        if ($value === null) {
            return $default;
        }

        return self::tryFrom($value) ?? $default;
    }
}
