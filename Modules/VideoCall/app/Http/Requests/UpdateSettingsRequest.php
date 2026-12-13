<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'booking_mode'         => ['nullable', 'string', 'in:require_approval,auto_confirm'],
            'consultation_fee'     => ['nullable', 'numeric', 'min:0'],
            'duration_minutes'     => ['nullable', 'integer', 'min:5', 'max:180'],
            'payment_window_hours' => ['nullable', 'integer', 'min:1', 'max:48'],
            'change_window_days'   => ['nullable', 'integer', 'min:0', 'max:30'],
            'on_time_up'           => ['nullable', 'string', 'in:continue,end'],
            'extension_minutes'    => ['nullable', 'integer', 'min:1', 'max:30'],
            'is_enabled'           => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'booking_mode.in'             => __('نمط الحجز يجب أن يكون إما require_approval أو auto_confirm.'),
            'consultation_fee.min'        => __('سعر الاستشارة لا يمكن أن يكون سالباً.'),
            'duration_minutes.min'        => __('مدة المكالمة يجب أن تكون 5 دقائق على الأقل.'),
            'duration_minutes.max'        => __('مدة المكالمة لا تتجاوز 180 دقيقة.'),
            'payment_window_hours.min'    => __('مهلة السداد يجب أن تكون ساعة واحدة على الأقل.'),
        ];
    }
}
