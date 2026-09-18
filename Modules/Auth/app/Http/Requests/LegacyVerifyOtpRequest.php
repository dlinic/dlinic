<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LegacyVerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone'     => ['required', 'string'],
            'otp_code'  => ['required', 'string', 'size:6'],
            'clinic_id' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required'     => 'رقم الهاتف مطلوب.',
            'otp_code.required'  => 'كود التحقق مطلوب.',
            'otp_code.size'      => 'كود التحقق يجب أن يتكون من 6 أرقام.',
            'clinic_id.required' => 'رقم العيادة مطلوب.',
        ];
    }
}
