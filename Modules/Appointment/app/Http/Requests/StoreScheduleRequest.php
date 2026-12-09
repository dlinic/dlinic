<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id'                          => ['required', 'integer', 'exists:branches,id'],
            'clinic_staff_id'                    => ['nullable', 'integer', 'exists:clinic_staff,id'],
            'schedules'                          => ['required', 'array'],
            'schedules.*.day_of_week'            => [
                'required',
                function ($attribute, $value, $fail) {
                    if (is_numeric($value)) {
                        $val = (int) $value;
                        if ($val < 0 || $val > 7) {
                            $fail(__('رقم اليوم غير صالح (اختر من 1 إلى 7 أو 0 إلى 6).'));
                        }
                    } elseif (is_string($value)) {
                        $normalized = strtolower(trim($value));
                        $validDays = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
                        if (!in_array($normalized, $validDays, true)) {
                            $fail(__('اسم اليوم غير صالح (مثال: sunday, monday, tuesday, wednesday, thursday, friday, saturday).'));
                        }
                    } else {
                        $fail(__('حقل اليوم غير صالح.'));
                    }
                },
            ],
            'schedules.*.shifts'                 => ['required', 'array', 'min:1'],
            'schedules.*.shifts.*.start_time'    => ['required', 'date_format:H:i'],
            'schedules.*.shifts.*.end_time'      => ['required', 'date_format:H:i', 'after:schedules.*.shifts.*.start_time'],
            'schedules.*.shifts.*.slot_duration' => ['nullable', 'integer', 'min:1'],
            'schedules.*.shifts.*.capacity'      => ['nullable', 'integer', 'min:1'],
            'schedules.*.shifts.*.is_active'     => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required' => __('حقل الفرع مطلوب.'),
            'branch_id.exists'   => __('الفرع المحدد غير موجود.'),
            'schedules.required' => __('بيانات الجداول مطلوبة.'),
        ];
    }
}
