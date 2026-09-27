<?php

namespace App\Http\Requests\Api\Auth;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class PatientLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new ValidPhoneNumber],
            'password' => ['required', 'string'],
            'clinic_id' => ['nullable', 'integer', 'exists:clinics,id'],
            'device_token' => ['nullable', 'string'],
            'platform' => ['nullable', 'string'],
            'remember_me' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'رقم الهاتف مطلوب.',
            'phone.string' => 'رقم الهاتف يجب أن يكون نصاً.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'password.string' => 'كلمة المرور يجب أن تكون نصاً.',
            'clinic_id.integer' => 'معرف العيادة يجب أن يكون رقماً صحيحاً.',
            'clinic_id.exists' => 'العيادة المحددة غير موجودة.',
            'remember_me.boolean' => 'قيمة تذكرني يجب أن تكون صواباً أو خطأ.',
        ];
    }

    public function attributes(): array
    {
        return [
            'phone' => 'رقم الهاتف',
            'password' => 'كلمة المرور',
            'clinic_id' => 'معرف العيادة',
            'remember_me' => 'تذكرني',
        ];
    }
}
