<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Booking;

use Illuminate\Foundation\Http\FormRequest;

class RescheduleAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
            'start_time.required' => 'وقت البدء الجديد مطلوب.',
            'start_time.date_format' => 'صيغة وقت البدء غير صالحة (يجب أن تكون HH:MM).',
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
