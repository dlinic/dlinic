<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Booking;

use Illuminate\Foundation\Http\FormRequest;

class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('service_id')) {
            $service = $this->input('service_id');
            if (is_numeric($service)) {
                $this->merge(['service_id' => (int) $service]);
            } elseif (is_string($service)) {
                $map = [
                    'clinical-checkup'     => 1,
                    'cardiac-consultation' => 2,
                    'ecg'                  => 3,
                    'stress-test'          => 4,
                    'telehealth'           => 1,
                ];

                if (isset($map[$service])) {
                    $this->merge(['service_id' => (int) $map[$service]]);
                } else {
                    $resolved = \App\Models\Service::where('title', 'like', "%{$service}%")->value('id');
                    if ($resolved) {
                        $this->merge(['service_id' => (int) $resolved]);
                    }
                }
            }
        }

        if ($this->has('branch_id') && is_numeric($this->input('branch_id'))) {
            $this->merge(['branch_id' => (int) $this->input('branch_id')]);
        }
    }

    public function rules(): array
    {
        return [
            'branch_id'        => ['required', 'integer', 'exists:branches,id'],
            'clinic_staff_id'  => ['nullable', 'integer', 'exists:clinic_staff,id'],
            'patient_id'       => ['nullable', 'integer', 'exists:patients,id'],
            'service_id'       => ['nullable', 'integer', 'exists:services,id'],
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time'       => ['required', 'date_format:H:i'],
            'end_time'         => ['nullable', 'date_format:H:i', 'after:start_time'],
            'notes'            => ['nullable', 'string', 'max:1000'],
            'patient_name'     => ['nullable', 'string', 'max:255'],
            'payment_method'   => ['nullable', 'string', 'in:cash,online_paymob,card,wallet'],
            'is_followup'      => ['nullable', 'boolean'],
            'consultation_type' => ['nullable', 'in:in_clinic,video_call'],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required' => 'يرجى اختيار فرع العيادة.',
            'branch_id.exists' => 'الفرع المحدد غير موجود.',
            'clinic_staff_id.exists' => 'الطبيب المعالج المحدد غير موجود.',
            'patient_id.exists' => 'المريض المحدد غير مسجل لدينا.',
            'appointment_date.required' => 'تاريخ الموعد مطلوب.',
            'appointment_date.date_format' => 'صيغة تاريخ الموعد غير صالحة (يجب أن تكون YYYY-MM-DD).',
            'start_time.required' => 'وقت بدء الموعد مطلوب.',
            'start_time.date_format' => 'صيغة وقت البدء غير صالحة (يجب أن تكون HH:MM).',
            'end_time.date_format' => 'صيغة وقت الانتهاء غير صالحة (يجب أن تكون HH:MM).',
            'end_time.after' => 'وقت الانتهاء يجب أن يكون بعد وقت البدء.',
            'notes.max' => 'الملاحظات يجب ألا تتجاوز 1000 حرف.',
        ];
    }

    public function attributes(): array
    {
        return [
            'branch_id'        => 'فرع العيادة',
            'clinic_staff_id'  => 'الطبيب المعالج',
            'patient_id'       => 'المريض',
            'service_id'       => 'الخدمة الطبية',
            'appointment_date' => 'تاريخ الموعد',
            'start_time'       => 'وقت البدء',
            'end_time'         => 'وقت الانتهاء',
            'notes'            => 'الملاحظات',
            'patient_name'     => 'اسم المريض',
            'patient_phone'    => 'رقم هاتف المريض',
        ];
    }
}
