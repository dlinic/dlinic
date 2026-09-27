<?php

namespace App\Http\Requests\Api\Auth;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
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
            'password' => ['required', 'string', 'min:6', 'confirmed'],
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
            'password.required' => 'كلمة المرور الجديدة مطلوبة.',
            'password.min' => 'يجب ألا تقل كلمة المرور عن 6 أحرف.',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
            'clinic_id.integer' => 'معرف العيادة يجب أن يكون رقماً صحيحاً.',
            'clinic_id.exists' => 'العيادة المحددة غير موجودة.',
        ];
    }

    public function attributes(): array
    {
        return [
            'phone' => 'رقم الهاتف',
            'otp_code' => 'كود التحقق',
            'password' => 'كلمة المرور',
            'password_confirmation' => 'تأكيد كلمة المرور',
            'clinic_id' => 'معرف العيادة',
        ];
    }
}
