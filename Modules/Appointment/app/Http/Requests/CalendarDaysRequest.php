<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CalendarDaysRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'clinic_staff_id' => ['nullable', 'integer', 'exists:clinic_staff,id'],
            'days_count' => ['nullable', 'integer', 'min:1', 'max:90'],
            'consultation_type' => ['nullable', 'string', 'in:in_clinic,video_call,online,video'],
        ];
    }
}
