<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PromoteWaitlistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time'       => ['required', 'date_format:H:i'],
            'end_time'         => ['nullable', 'date_format:H:i', 'after:start_time'],
            'service_id'       => ['nullable', 'integer', 'exists:services,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'appointment_date.required'       => 'حقل تاريخ الموعد مطلوب.',
            'appointment_date.after_or_equal' => 'تاريخ الموعد يجب أن يكون اليوم أو في المستقبل.',
            'start_time.required'             => 'حقل وقت البداية مطلوب.',
        ];
    }
}
