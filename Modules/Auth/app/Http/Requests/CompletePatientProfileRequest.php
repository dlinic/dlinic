<?php

namespace Modules\Auth\Http\Requests;

use App\Rules\UniqueAcrossStaffAndPatients;
use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class CompletePatientProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $clinicId = $this->user()?->clinic_id;
        $patientId = $this->user()?->id;

        return [
            'name' => 'sometimes|nullable|string|max:255',
            'email' => [
                'nullable',
                'email',
                'max:255',
                new UniqueAcrossStaffAndPatients($clinicId, $patientId, \Modules\Patient\Models\Patient::class),
            ],
            'blood_type' => 'nullable|string|max:20',
            'chronic_conditions' => 'nullable|array|max:20',
            'chronic_conditions.*' => 'string|max:150',
            'allergies' => 'nullable',
            'emergency_contact' => 'nullable|array',
            'emergency_contact.relation' => 'nullable|string|max:100',
            'emergency_contact.phone' => ['nullable', 'string', new ValidPhoneNumber],
            'notes' => 'nullable|array|max:50',
            'notes.*' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'name.string' => __('الاسم يجب أن يكون نصاً صالحاً.'),
            'email.email' => __('البريد الإلكتروني يجب أن يكون صالحاً.'),
            'blood_type.string' => __('فصيلة الدم يجب أن تكون نصاً صالحاً.'),
            'chronic_conditions.array' => __('الأمراض المزمنة يجب أن تكون في صيغة قائمة.'),
            'emergency_contact.array' => __('بيانات الطوارئ يجب أن تكون بصيغة صحيحة.'),
            'emergency_contact.phone.phone_number' => __('رقم هاتف الطوارئ يجب أن يكون رقم هاتف مصري صحيح مكون من 11 رقماً ويبدأ بـ 01.'),
        ];
    }
}
