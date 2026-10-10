<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StaffBookVideoCallRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'appointment_id' => ['required', 'integer', 'exists:appointments,id'],
            'clinic_staff_id' => ['nullable', 'integer'],
            'patient_id'      => ['nullable', 'integer'],
            'patient_name'    => ['required_without:patient_id', 'nullable', 'string', 'max:255'],
            'patient_phone'   => ['required_without:patient_id', 'nullable', 'string', 'max:30'],
            'call_date'       => ['required', 'date_format:Y-m-d'],
            'start_time'      => ['required', 'date_format:H:i'],
            'end_time'        => ['nullable', 'date_format:H:i', 'after:start_time'],
        ];
    }

    public function messages(): array
    {
        return [
            'patient_name.required_without' => 'اسم المريض مطلوب إذا لم يتم اختيار مريض مسجل مسبقاً.',
            'patient_phone.required_without' => 'رقم هاتف المريض مطلوب إذا لم يتم اختيار مريض مسجل مسبقاً.',
            'call_date.required'            => 'تاريخ الموعد مطلوب.',
            'call_date.date_format'         => 'صيغة تاريخ الموعد غير صالحة (يجب أن تكون YYYY-MM-DD).',
            'start_time.required'           => 'وقت بدء المكالمة مطلوب.',
            'start_time.date_format'        => 'صيغة وقت البدء غير صالحة (يجب أن تكون HH:MM).',
            'end_time.date_format'          => 'صيغة وقت الانتهاء غير صالحة (يجب أن تكون HH:MM).',
            'end_time.after'                => 'وقت الانتهاء يجب أن يكون بعد وقت البدء.',
        ];
    }
}
