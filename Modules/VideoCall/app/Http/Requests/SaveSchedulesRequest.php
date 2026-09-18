<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveSchedulesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'clinic_staff_id'           => ['nullable', 'integer'],
            'schedules'                 => ['required', 'array', 'min:1'],
            'schedules.*.day_of_week'   => ['required', 'string', 'in:sunday,monday,tuesday,wednesday,thursday,friday,saturday'],
            'schedules.*.start_time'    => ['required', 'date_format:H:i'],
            'schedules.*.end_time'      => ['required', 'date_format:H:i', 'after:schedules.*.start_time'],
            'schedules.*.slot_duration' => ['nullable', 'integer', 'min:5', 'max:180'],
            'schedules.*.is_active'     => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'schedules.required'                 => 'يجب تقديم قائمة المواعيد والجدول الأسبوعي.',
            'schedules.min'                      => 'يجب تقديم موعد واحد على الأقل.',
            'schedules.*.day_of_week.required'   => 'يوم الأسبوع مطلوب لكل موعد.',
            'schedules.*.day_of_week.in'         => 'يوم الأسبوع غير صالح.',
            'schedules.*.start_time.required'    => 'وقت البدء مطلوب.',
            'schedules.*.start_time.date_format' => 'صيغة وقت البدء غير صالحة (HH:MM).',
            'schedules.*.end_time.required'      => 'وقت الانتهاء مطلوب.',
            'schedules.*.end_time.date_format'   => 'صيغة وقت الانتهاء غير صالحة (HH:MM).',
            'schedules.*.end_time.after'         => 'وقت الانتهاء يجب أن يكون بعد وقت البدء.',
        ];
    }
}
