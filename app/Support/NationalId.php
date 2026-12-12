<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Egyptian national ID (14 digits) and passport helpers.
 *
 * Layout of an Egyptian national ID: C YYMMDD GG SSS X K
 *   C   century (2 = 1900s, 3 = 2000s)
 *   YYMMDD birth date, GG governorate code, SSS serial,
 *   X   gender digit (odd = male, even = female), K check digit.
 *
 * The number itself is stored encrypted; lookups use an HMAC of it (hash()).
 */
final class NationalId
{
    public const TYPE_NATIONAL_ID = 'national_id';
    public const TYPE_PASSPORT = 'passport';

    /** Governorate codes printed in national IDs (88 = born abroad). */
    private const GOVERNORATES = [
        '01', '02', '03', '04', '11', '12', '13', '14', '15', '16', '17', '18', '19',
        '21', '22', '23', '24', '25', '26', '27', '28', '29', '31', '32', '33', '34', '35', '88',
    ];

    /** Arabic/Persian digits to ASCII, spaces and dashes removed. */
    public static function normalize(?string $value): string
    {
        $value = strtr((string) $value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        return strtoupper((string) preg_replace('/[\s\-]+/u', '', $value));
    }

    /**
     * What an Egyptian national ID says, or null when it is not a valid one.
     *
     * @return array{birth_date: Carbon, gender: string, governorate: string}|null
     */
    public static function parse(?string $value): ?array
    {
        $id = self::normalize($value);
        if (! preg_match('/^([23])(\d{2})(\d{2})(\d{2})(\d{2})\d{3}(\d)\d$/', $id, $m)) {
            return null;
        }

        $year = ($m[1] === '2' ? 1900 : 2000) + (int) $m[2];
        if (! checkdate((int) $m[3], (int) $m[4], $year) || ! in_array($m[5], self::GOVERNORATES, true)) {
            return null;
        }

        $birthDate = Carbon::create($year, (int) $m[3], (int) $m[4])->startOfDay();
        if ($birthDate->isFuture()) {
            return null;
        }

        return [
            'birth_date' => $birthDate,
            'gender' => ((int) $m[6]) % 2 === 1 ? 'male' : 'female',
            'governorate' => $m[5],
        ];
    }

    public static function isValidPassport(?string $value): bool
    {
        return (bool) preg_match('/^[A-Z0-9]{6,20}$/', self::normalize($value));
    }

    public static function isValid(string $type, ?string $value): bool
    {
        return $type === self::TYPE_PASSPORT ? self::isValidPassport($value) : self::parse($value) !== null;
    }

    /** Lookup key: the same person gets the same hash in every table; the number is not recoverable. */
    public static function hash(string $type, string $value): string
    {
        $type = $type === self::TYPE_PASSPORT ? self::TYPE_PASSPORT : self::TYPE_NATIONAL_ID;

        return hash_hmac('sha256', $type.'|'.self::normalize($value), (string) config('app.key'));
    }

    /** Only the last 4 characters are shown anywhere in the app. */
    public static function mask(?string $value): string
    {
        $value = self::normalize($value);
        if ($value === '') {
            return '';
        }

        return str_repeat('•', max(0, strlen($value) - 4)).substr($value, -4);
    }

    /** Words in a name ("عبد الله" counts as two). */
    public static function nameWordCount(?string $name): int
    {
        return count(preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY));
    }

    /** Same first name, spelling variations of Arabic letters ignored ("أحمد" = "احمد", "عبد الله" = "عبدالله"). */
    public static function firstNamesMatch(?string $a, ?string $b): bool
    {
        $first = function (?string $name): string {
            $name = mb_strtolower(trim((string) $name));
            $name = (string) preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', $name); // tashkeel, tatweel
            $name = strtr($name, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي']);
            $words = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY);
            if (! $words) {
                return '';
            }
            $word = $words[0];
            // "عبد الله", "abd el rahman": the compound is the first name.
            if (in_array($word, ['عبد', 'abd', 'abdel', 'abdul'], true) && isset($words[1])) {
                $next = $words[1];
                if (in_array($next, ['ال', 'el', 'al'], true) && isset($words[2])) {
                    $next = $words[1].$words[2];
                }
                $word .= $next;
            }

            return str_replace(['عبدال', 'abdel', 'abdal', 'abdul'], ['عبدال', 'abdal', 'abdal', 'abdal'], $word);
        };

        $x = $first($a);

        return $x !== '' && $x === $first($b);
    }
}
