<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BlockPhoneRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:30', function ($attribute, $value, $fail) {
                if (! is_string($value) || ! preg_match('/^[+\p{Nd}\s().-]+$/u', $value) || ! \App\Support\PhoneNormalizer::isValid($value)) {
                    $fail(__('يرجى إدخال رقم هاتف صحيح.'));
                }
            }],
            'reason' => ['required', 'string', 'max:255'],
            'expiry_days' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
