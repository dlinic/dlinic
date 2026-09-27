<?php

namespace App\Http\Requests\Api\Auth;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new ValidPhoneNumber],
            'clinic_id' => ['nullable', 'integer', 'exists:clinics,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'رقم الهاتف مطلوب.',
            'phone.string' => 'رقم الهاتف يجب أن يكون نصاً.',
            'clinic_id.integer' => 'معرف العيادة يجب أن يكون رقماً صحيحاً.',
            'clinic_id.exists' => 'العيادة المحددة غير موجودة.',
        ];
    }

    public function attributes(): array
    {
        return [
            'phone' => 'رقم الهاتف',
            'clinic_id' => 'معرف العيادة',
        ];
    }
}
