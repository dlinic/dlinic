<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Requests;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LegacyVerifyOtpRequest extends FormRequest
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
            'clinic_id' => [
                'required',
                'integer',
                Rule::exists('clinics', 'id')->where(fn ($query) => $query->where('status', 'active')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => __('رقم الهاتف مطلوب.'),
            'otp_code.required' => __('كود التحقق مطلوب.'),
            'otp_code.size' => __('كود التحقق يجب أن يتكون من 6 أرقام.'),
            'clinic_id.required' => __('رقم العيادة مطلوب.'),
            'clinic_id.exists' => __('العيادة المحددة غير موجودة أو معطلة حالياً.'),
        ];
    }
}
