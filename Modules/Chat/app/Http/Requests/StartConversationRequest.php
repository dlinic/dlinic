<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Requests;

use Modules\Clinic\Models\ClinicStaff;
use Illuminate\Foundation\Http\FormRequest;

class StartConversationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // If the user is ClinicStaff, patient_id is required.
        if ($this->user() instanceof ClinicStaff) {
            return [
                // Only a patient of the staff member's own clinic.
                'patient_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('patients', 'id')
                    ->where('clinic_id', (int) $this->user()->clinic_id)],
            ];
        }

        return [
            'patient_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'patient_id.required' => __('معرف المريض مطلوب لبدء المحادثة من جانب الطاقم.'),
            'patient_id.exists'   => __('المريض المحدد غير موجود في النظام.'),
        ];
    }
}
