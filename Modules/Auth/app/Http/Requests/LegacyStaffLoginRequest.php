<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LegacyStaffLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required'    => __('البريد الإلكتروني مطلوب.'),
            'email.email'       => __('البريد الإلكتروني يجب أن يكون صالحاً.'),
            'password.required' => __('كلمة المرور مطلوبة.'),
        ];
    }
}
