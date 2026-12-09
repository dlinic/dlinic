<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Requests;

use App\Rules\ValidPhoneNumber;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateMedicalHistoryRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'blood_type'                  => ['nullable', 'string', 'max:20'],
            'chronic_conditions'          => ['nullable', 'array'],
            'chronic_conditions.*'        => ['string', 'max:150'],
            'allergies'                   => ['nullable'],
            'emergency_contact'           => ['nullable', 'array'],
            'emergency_contact.relation'  => ['nullable', 'string', 'max:100'],
            'emergency_contact.phone'     => ['nullable', 'string', new ValidPhoneNumber],
        ];
    }

    /**
     * Custom validation messages in Arabic.
     */
    public function messages(): array
    {
        return [
            'blood_type.string'                    => __('فصيلة الدم يجب أن تكون نصاً صالحاً.'),
            'chronic_conditions.array'             => __('الأمراض المزمنة يجب أن تكون في صيغة قائمة.'),
            'emergency_contact.array'              => __('بيانات الطوارئ يجب أن تكون بصيغة صحيحة.'),
            'emergency_contact.phone.phone_number' => __('رقم هاتف الطوارئ يجب أن يكون رقم هاتف مصري صحيح مكون من 11 رقماً ويبدأ بـ 01.'),
        ];
    }

    /**
     * Handle a failed validation attempt for API requests.
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => __('بيانات السجل الطبي غير صالحة.'),
            'errors'  => $validator->errors(),
        ], 422));
    }
}
