<?php

namespace App\Http\Requests\Api\Auth;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class PatientRegisterStep2Request extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new ValidPhoneNumber],
            'otp_code' => ['required', 'string', 'size:6'],
            'device_token' => ['nullable', 'string'],
            'platform' => ['nullable', 'in:android,ios'],
            'remember_me' => ['nullable', 'boolean'],
            'clinic_id' => ['nullable', 'integer', 'exists:clinics,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'رقم الهاتف مطلوب.',
            'phone.string' => 'رقم الهاتف يجب أن يكون نصاً.',
            'otp_code.required' => 'كود التحقق مطلوب.',
            'otp_code.size' => 'كود التحقق يجب أن يتكون من 6 أرقام.',
            'otp_code.string' => 'كود التحقق يجب أن يكون نصاً.',
            'platform.in' => 'نوع المنصة غير مدعوم.',
            'clinic_id.integer' => 'معرف العيادة يجب أن يكون رقماً صحيحاً.',
            'clinic_id.exists' => 'العيادة المحددة غير موجودة.',
            'remember_me.boolean' => 'قيمة تذكرني يجب أن تكون صواباً أو خطأ.',
        ];
    }

    public function attributes(): array
    {
        return [
            'phone' => 'رقم الهاتف',
            'otp_code' => 'كود التحقق',
            'platform' => 'نوع المنصة',
            'clinic_id' => 'معرف العيادة',
            'remember_me' => 'تذكرني',
        ];
    }
}
