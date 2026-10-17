<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\PhoneNormalizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPhoneNumber implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! PhoneNormalizer::isValid($value)) {
            $isEn = \App\Services\Auth\UnifiedAuthService::isEnglish();
            $fail($isEn
                ? 'Invalid phone number. Must be 11 digits starting with 01 (010, 011, 012, 015).'
                : 'رقم الهاتف غير صالح. يجب أن يتكون من 11 رقماً ويبدأ بـ 01 (010، 011، 012، 015).');
        }
    }
}
