<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Requests;

use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use App\Rules\UniqueAcrossStaffAndPatients;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdatePatientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $clinicId = $user instanceof ClinicStaff ? $user->clinic_id : (int) $this->input('clinic_id');
        $patientId = (int) ($this->route('patient') ?? $this->route('id'));

        $isPatch = $this->isMethod('PATCH');
        $sometimes = $isPatch ? 'sometimes|' : '';

        return [
            'name' => "{$sometimes}required|string|max:255",
            'phone' => [
                "{$sometimes}required",
                'string',
                'max:20',
                Rule::unique('patients', 'phone')->where('clinic_id', $clinicId)->ignore($patientId),
                new UniqueAcrossStaffAndPatients($clinicId, $patientId, Patient::class),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('patients', 'email')->where('clinic_id', $clinicId)->ignore($patientId),
                new UniqueAcrossStaffAndPatients($clinicId, $patientId, Patient::class),
            ],
            'notes' => 'nullable|string|max:1000',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('اسم المريض إجباري.'),
            'name.string' => __('اسم المريض يجب أن يكون نصاً صالحاً.'),
            'name.max' => __('يجب ألا يتجاوز اسم المريض 255 حرفاً.'),
            'phone.required' => __('رقم الجوال إجباري.'),
            'phone.string' => __('رقم الجوال يجب أن يكون نصاً صالحاً.'),
            'phone.max' => __('يجب ألا يتجاوز رقم الجوال 20 حرفاً.'),
            'phone.unique' => __('رقم الجوال مسجل بالفعل لمريض آخر في هذه العيادة.'),
            'email.email' => __('صيغة البريد الإلكتروني غير صالحة.'),
            'email.max' => __('يجب ألا يتجاوز البريد الإلكتروني 255 حرفاً.'),
            'email.unique' => __('البريد الإلكتروني مسجل بالفعل لمريض آخر في هذه العيادة.'),
            'notes.string' => __('الملاحظات يجب أن تكون نصاً.'),
            'notes.max' => __('يجب ألا تتجاوز الملاحظات 1000 حرف.'),
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('اسم المريض'),
            'phone' => __('رقم الجوال'),
            'email' => __('البريد الإلكتروني'),
            'notes' => __('الملاحظات التشغيلية'),
        ];
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => __('بيانات الطلب غير صالحة.'),
            'errors' => $validator->errors(),
        ], 422));
    }
}
