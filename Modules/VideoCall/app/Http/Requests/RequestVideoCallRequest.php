<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RequestVideoCallRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'appointment_id' => ['required', 'integer', 'exists:appointments,id'],
            'clinic_id'       => ['nullable', 'integer'],
            'clinic_staff_id' => ['nullable', 'integer'],
            'call_date'       => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time'      => ['required', 'date_format:H:i'],
            'end_time'        => ['nullable', 'date_format:H:i', 'after:start_time'],
        ];
    }

    public function messages(): array
    {
        return [
            'call_date.required'           => 'تاريخ الموعد مطلوب.',
            'call_date.date_format'        => 'صيغة تاريخ الموعد غير صالحة (يجب أن تكون YYYY-MM-DD).',
            'call_date.after_or_equal'     => 'يجب أن يكون تاريخ الموعد اليوم أو تاريخاً مستقبلياً.',
            'start_time.required'          => 'وقت بدء المكالمة مطلوب.',
            'start_time.date_format'       => 'صيغة وقت البدء غير صالحة (يجب أن تكون HH:MM).',
            'end_time.date_format'         => 'صيغة وقت الانتهاء غير صالحة (يجب أن تكون HH:MM).',
            'end_time.after'               => 'وقت الانتهاء يجب أن يكون بعد وقت البدء.',
        ];
    }
}
