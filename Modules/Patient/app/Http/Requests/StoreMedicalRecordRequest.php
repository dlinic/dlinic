<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreMedicalRecordRequest extends FormRequest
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
            'type' => ['required', 'string', 'in:chronic_conditions,chronic,allergies,allergy'],
            'name' => ['required', 'string', 'min:2', 'max:200'],
        ];
    }

    /**
     * Custom validation messages in Arabic.
     */
    public function messages(): array
    {
        return [
            'type.required' => __('نوع السجل الطبي مطلوب (chronic_conditions أو allergies).'),
            'type.in'       => __('نوع السجل الطبي يجب أن يكون إما chronic_conditions أو allergies.'),
            'name.required' => __('اسم المرض أو الحساسية مطلوب.'),
            'name.string'   => __('اسم السجل يجب أن يكون نصاً صالحاً.'),
            'name.min'      => __('اسم السجل يجب ألا يقل عن حرفين.'),
            'name.max'      => __('اسم السجل يجب ألا يتجاوز 200 حرف.'),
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
