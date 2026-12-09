<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Requests;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LegacyRequestOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new ValidPhoneNumber],
            'channel' => ['nullable', 'in:whatsapp,sms'],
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
            'channel.in' => __('قناة الاتصال غير صالحة.'),
            'clinic_id.required' => __('معرف العيادة مطلوب.'),
            'clinic_id.exists' => __('العيادة المحددة غير موجودة أو معطلة حالياً.'),
        ];
    }
}
