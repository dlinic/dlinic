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
            'replace_week'              => ['nullable', 'boolean'],
            // Replacing the whole week may close every day (an empty list).
            'schedules'                 => $this->boolean('replace_week') ? ['present', 'array'] : ['required', 'array', 'min:1'],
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
            'schedules.required'                 => __('يجب تقديم قائمة المواعيد والجدول الأسبوعي.'),
            'schedules.min'                      => __('يجب تقديم موعد واحد على الأقل.'),
            'schedules.*.day_of_week.required'   => __('يوم الأسبوع مطلوب لكل موعد.'),
            'schedules.*.day_of_week.in'         => __('يوم الأسبوع غير صالح.'),
            'schedules.*.start_time.required'    => __('وقت البدء مطلوب.'),
            'schedules.*.start_time.date_format' => __('صيغة وقت البدء غير صالحة (HH:MM).'),
            'schedules.*.end_time.required'      => __('وقت الانتهاء مطلوب.'),
            'schedules.*.end_time.date_format'   => __('صيغة وقت الانتهاء غير صالحة (HH:MM).'),
            'schedules.*.end_time.after'         => __('وقت الانتهاء يجب أن يكون بعد وقت البدء.'),
        ];
    }
}
