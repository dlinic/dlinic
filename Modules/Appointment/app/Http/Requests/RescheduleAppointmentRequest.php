<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RescheduleAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('start_time') && $this->input('start_time')) {
            $rawTime = trim((string) $this->input('start_time'));
            if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $rawTime, $m)) {
                $this->merge(['start_time' => sprintf('%02d:%02d', (int) $m[1], (int) $m[2])]);
            }
        }

        if ($this->has('end_time') && $this->input('end_time')) {
            $rawEndTime = trim((string) $this->input('end_time'));
            if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $rawEndTime, $m)) {
                $this->merge(['end_time' => sprintf('%02d:%02d', (int) $m[1], (int) $m[2])]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'clinic_staff_id' => ['nullable', 'integer', 'exists:clinic_staff,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'payment_method' => ['nullable', 'string', 'in:cash,online_paymob,card,wallet'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'appointment_date.required' => 'تاريخ الموعد الجديد مطلوب.',
            'appointment_date.date_format' => 'صيغة تاريخ الموعد غير صالحة (يجب أن تكون YYYY-MM-DD).',
            'start_time.required' => 'يرجى تحديد وقت البدء الجديد.',
            'start_time.date_format' => 'يرجى اختيار وقت البدء الجديد بصيغة صحيحة (ساعة:دقيقة).',
            'end_time.date_format' => 'صيغة وقت الانتهاء غير صالحة (يجب أن تكون HH:MM).',
            'end_time.after' => 'وقت الانتهاء يجب أن يكون بعد وقت البدء.',
            'branch_id.exists' => 'فرع العيادة المحدد غير موجود.',
            'clinic_staff_id.exists' => 'الطبيب المعالج المحدد غير موجود.',
            'service_id.exists' => 'الخدمة الطبية المحددة غير موجودة.',
            'payment_method.in' => 'طريقة الدفع المختارة غير صالحة.',
            'notes.max' => 'الملاحظات يجب ألا تتجاوز 1000 حرف.',
        ];
    }

    public function attributes(): array
    {
        return [
            'appointment_date' => 'تاريخ الموعد الجديد',
            'start_time' => 'وقت البدء الجديد',
            'end_time' => 'وقت الانتهاء الجديد',
            'branch_id' => 'فرع العيادة',
            'clinic_staff_id' => 'الطبيب المعالج',
            'service_id' => 'الخدمة الطبية',
            'payment_method' => 'طريقة الدفع',
            'notes' => 'الملاحظات',
        ];
    }
}
