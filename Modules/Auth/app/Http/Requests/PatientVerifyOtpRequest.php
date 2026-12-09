<?php

namespace Modules\Auth\Http\Requests;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Auth\Http\Requests\Concerns\HasClinicIdRule;

class PatientVerifyOtpRequest extends FormRequest
{
    use HasClinicIdRule;
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new ValidPhoneNumber],
            'otp_code' => 'required|string|size:6',
            'clinic_id' => $this->clinicIdRule(),
            'device_token' => 'nullable|string',
            'platform' => 'nullable|in:android,ios',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => __('رقم الهاتف مطلوب.'),
            'otp_code.required' => __('كود التحقق مطلوب.'),
            'otp_code.size' => __('كود التحقق يجب أن يتكون من 6 أرقام.'),
            'platform.in' => __('نوع منصة الجهاز غير صالح.'),
        ];
    }
}
