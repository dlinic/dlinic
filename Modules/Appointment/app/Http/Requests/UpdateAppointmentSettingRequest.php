<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAppointmentSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_time_slot_enabled' => ['sometimes', 'required', 'boolean'],
            'booking_window_days'  => ['nullable', 'integer', 'min:1', 'max:365'],
        ];
    }

    public function messages(): array
    {
        return [
            'is_time_slot_enabled.required' => 'حقل نوع الحجز مطلوب.',
            'is_time_slot_enabled.boolean'  => 'قيمة نوع الحجز يجب أن تكون صحيحة أو خاطئة (true/false).',
            'booking_window_days.integer'   => 'عدد أيام نافذة الحجز يجب أن يكون رقماً صحيحاً.',
            'booking_window_days.min'       => 'عدد أيام نافذة الحجز يجب أن يكون يوماً واحداً على الأقل.',
            'booking_window_days.max'       => 'أقصى عدد لأيام نافذة الحجز هو 365 يوماً.',
        ];
    }
}
