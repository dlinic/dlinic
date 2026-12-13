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
            'change_window_days'   => ['nullable', 'integer', 'min:0', 'max:30'],
            'on_time_up'           => ['nullable', 'string', 'in:continue,end'],
            'extension_minutes'    => ['nullable', 'integer', 'min:1', 'max:30'],
        ];
    }

    /**
     * Custom Arabic validation error messages.
     */
    public function messages(): array
    {
        return [
            'is_enabled.boolean'           => __('حالة تفعيل مكالمات الفيديو يجب أن تكون true أو false.'),
            'booking_mode.in'              => __('نمط الحجز يجب أن يكون إما require_approval (يتطلب موافقة) أو auto_confirm (تأكيد فوري).'),
            'consultation_fee.numeric'     => __('سعر استشارة الفيديو يجب أن يكون رقماً صالحاً.'),
            'consultation_fee.min'         => __('سعر استشارة الفيديو لا يمكن أن يكون سالباً.'),
            'duration_minutes.integer'     => __('مدة مكالمة الفيديو بالدقائق يجب أن تكون رقماً صحيحاً.'),
            'duration_minutes.min'         => __('مدة مكالمة الفيديو يجب أن تكون 5 دقائق على الأقل.'),
            'duration_minutes.max'         => __('مدة مكالمة الفيديو لا يمكن أن تتجاوز 180 دقيقة.'),
            'payment_window_hours.integer' => __('مهلة السداد بالساعات يجب أن تكون رقماً صحيحاً.'),
            'payment_window_hours.min'     => __('أقل مهلة لسداد رسوم المكالمة هي ساعة واحدة.'),
            'payment_window_hours.max'     => __('أقصى مهلة لسداد رسوم المكالمة هي 72 ساعة.'),
        ];
    }
}
