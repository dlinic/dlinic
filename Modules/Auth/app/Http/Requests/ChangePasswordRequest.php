<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Modules\Auth\Services\UnifiedAuthService;

class ChangePasswordRequest extends FormRequest
{
    private const BLOCKED_WEAK_PASSWORDS = [
        '123456789',
        '12345678',
        '1234567890',
        'password',
        'password123',
        'qwerty123',
        '00000000',
        '11111111',
    ];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $isEn = UnifiedAuthService::isEnglish();

        return [
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)->letters()->numbers(),
                function (string $attribute, mixed $value, \Closure $fail) use ($isEn): void {
                    if (is_string($value) && in_array(strtolower(trim($value)), self::BLOCKED_WEAK_PASSWORDS, true)) {
                        $fail($isEn
                            ? 'This password is too common and unsafe. Please choose a stronger password.'
                            : 'كلمة المرور المختارة شائعة وضعيفة جداً. يرجى اختيار كلمة مرور أقوى.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        $isEn = UnifiedAuthService::isEnglish();

        return [
            'current_password.required' => $isEn ? 'Current password is required.' : __('كلمة المرور الحالية مطلوبة.'),
            'password.required'         => $isEn ? 'New password is required.' : __('كلمة المرور الجديدة مطلوبة.'),
            'password.min'              => $isEn ? 'Password must be at least 8 characters.' : __('يجب ألا تقل كلمة المرور الجديدة عن 8 أحرف.'),
            'password.confirmed'        => $isEn ? 'Password confirmation does not match.' : __('تأكيد كلمة المرور الجديدة غير متطابق.'),
        ];
    }
}
