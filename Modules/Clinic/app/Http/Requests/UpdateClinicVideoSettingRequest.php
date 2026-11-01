<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClinicVideoSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'is_enabled'           => ['nullable', 'boolean'],
            'booking_mode'         => ['nullable', 'string', 'in:require_approval,auto_confirm'],
            'consultation_fee'     => ['nullable', 'numeric', 'min:0'],
            'duration_minutes'     => ['nullable', 'integer', 'min:5', 'max:180'],
            'payment_window_hours' => ['nullable', 'integer', 'min:1', 'max:72'],
        ];
    }

    /**
     * Custom Arabic validation error messages.
     */
    public function messages(): array
    {
        return [
            'is_enabled.boolean'           => 'حالة تفعيل مكالمات الفيديو يجب أن تكون true أو false.',
            'booking_mode.in'              => 'نمط الحجز يجب أن يكون إما require_approval (يتطلب موافقة) أو auto_confirm (تأكيد فوري).',
            'consultation_fee.numeric'     => 'سعر استشارة الفيديو يجب أن يكون رقماً صالحاً.',
            'consultation_fee.min'         => 'سعر استشارة الفيديو لا يمكن أن يكون سالباً.',
            'duration_minutes.integer'     => 'مدة مكالمة الفيديو بالدقائق يجب أن تكون رقماً صحيحاً.',
            'duration_minutes.min'         => 'مدة مكالمة الفيديو يجب أن تكون 5 دقائق على الأقل.',
            'duration_minutes.max'         => 'مدة مكالمة الفيديو لا يمكن أن تتجاوز 180 دقيقة.',
            'payment_window_hours.integer' => 'مهلة السداد بالساعات يجب أن تكون رقماً صحيحاً.',
            'payment_window_hours.min'     => 'أقل مهلة لسداد رسوم المكالمة هي ساعة واحدة.',
            'payment_window_hours.max'     => 'أقصى مهلة لسداد رسوم المكالمة هي 72 ساعة.',
        ];
    }
}
