<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RescheduleCallRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'new_date'       => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'new_start_time' => ['required', 'date_format:H:i'],
            'new_end_time'   => ['nullable', 'date_format:H:i', 'after:new_start_time'],
        ];
    }

    public function messages(): array
    {
        return [
            'new_date.required'           => __('التاريخ الجديد مطلوب.'),
            'new_date.date_format'        => __('صيغة التاريخ الجديد غير صالحة (YYYY-MM-DD).'),
            'new_date.after_or_equal'     => __('يجب أن يكون التاريخ الجديد اليوم أو في المستقبل.'),
            'new_start_time.required'     => __('وقت البدء الجديد مطلوب.'),
            'new_start_time.date_format'  => __('صيغة وقت البدء الجديد غير صالحة (HH:MM).'),
            'new_end_time.date_format'    => __('صيغة وقت الانتهاء غير صالحة (HH:MM).'),
            'new_end_time.after'          => __('وقت الانتهاء يجب أن يكون بعد وقت البدء.'),
        ];
    }
}
