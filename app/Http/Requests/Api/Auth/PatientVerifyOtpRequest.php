<?php

namespace App\Http\Requests\Api\Auth;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class PatientVerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new ValidPhoneNumber],
            'otp_code' => 'required|string|size:6',
            'clinic_id' => 'nullable|integer|exists:clinics,id',
            'device_token' => 'nullable|string',
            'platform' => 'nullable|in:android,ios',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'رقم الهاتف مطلوب.',
            'otp_code.required' => 'كود التحقق مطلوب.',
            'otp_code.size' => 'كود التحقق يجب أن يتكون من 6 أرقام.',
            'platform.in' => 'نوع منصة الجهاز غير صالح.',
        ];
    }
}
