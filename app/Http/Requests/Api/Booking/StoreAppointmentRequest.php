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
                $clinicId = $this->input('clinic_id') ?: $this->header('X-Clinic-ID');
                $user = $this->user();
                if ($user instanceof \App\Models\Patient) {
                    $clinicId = $clinicId ?: $user->clinic_id;
                } elseif ($user instanceof \App\Models\ClinicStaff) {
                    $clinicId = $clinicId ?: $user->clinic_id;
                }

                if ($clinicId && preg_match('/^[1-9][0-9]*$/', (string) $clinicId)) {
                    $resolved = \App\Models\Service::where('clinic_id', (int) $clinicId)
                        ->where('is_active', true)
                        ->where('title', 'like', "%{$service}%")
                        ->value('id');
                    if ($resolved) {
                        $this->merge(['service_id' => (int) $resolved]);
                    }
                }
            }
        }

        if ($this->has('branch_id') && is_numeric($this->input('branch_id'))) {
            $this->merge(['branch_id' => (int) $this->input('branch_id')]);
        }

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

        if ($this->has('consultation_type') && in_array($this->input('consultation_type'), ['online', 'video'], true)) {
            $this->merge(['consultation_type' => 'video_call']);
        }
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'clinic_staff_id' => ['nullable', 'integer', 'exists:clinic_staff,id'],
            'patient_id' => ['nullable', 'integer', 'exists:patients,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'patient_name' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['nullable', 'string', 'in:cash,online_paymob,card,wallet,moyasar_mada,moyasar_applepay,moyasar_creditcard,moyasar_stcpay,moyasar_sadad'],
            'is_followup' => ['nullable', 'boolean'],
            'consultation_type' => ['nullable', 'in:in_clinic,video_call,online,video,home_visit'],
            'visit_address' => ['required_if:consultation_type,home_visit', 'nullable', 'string', 'max:1000'],
            'visit_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'visit_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'idempotency_key' => ['nullable', 'string', 'regex:/^[A-Za-z0-9._:-]{8,100}$/'],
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
            'start_time.required' => 'يرجى تحديد وقت بدء الموعد.',
            'start_time.date_format' => 'يرجى اختيار وقت بدء الموعد بصيغة صحيحة (ساعة:دقيقة).',
            'end_time.date_format' => 'صيغة وقت الانتهاء غير صالحة (يجب أن تكون HH:MM).',
            'end_time.after' => 'وقت الانتهاء يجب أن يكون بعد وقت البدء.',
            'notes.max' => 'الملاحظات يجب ألا تتجاوز 1000 حرف.',
        ];
    }

    public function attributes(): array
    {
        return [
            'branch_id' => 'فرع العيادة',
            'clinic_staff_id' => 'الطبيب المعالج',
            'patient_id' => 'المريض',
            'service_id' => 'الخدمة الطبية',
            'appointment_date' => 'تاريخ الموعد',
            'start_time' => 'وقت البدء',
            'end_time' => 'وقت الانتهاء',
            'notes' => 'الملاحظات',
            'patient_name' => 'اسم المريض',
            'patient_phone' => 'رقم هاتف المريض',
            'idempotency_key' => 'مفتاح منع تكرار الحجز',
        ];
    }
}
