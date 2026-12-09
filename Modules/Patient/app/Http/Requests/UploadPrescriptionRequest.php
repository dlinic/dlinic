<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UploadPrescriptionRequest extends FormRequest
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
            'file'              => ['required', 'file', 'max:20480', 'mimes:pdf,jpg,jpeg,png,webp'],
            'title'             => ['required', 'string', 'max:255'],
            'prescription_date' => ['nullable', 'date'],
            'date'              => ['nullable', 'date'],
            'doctor_id'         => ['nullable', 'integer'],
            'patient_id'        => ['nullable', 'integer'],
            'notes'             => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Custom validation messages in Arabic.
     */
    public function messages(): array
    {
        return [
            'file.required'          => __('ملف الروشتة الطبية مطلوب.'),
            'file.file'              => __('الملف المرفوع غير صالح.'),
            'file.max'               => __('حجم الملف يجب ألا يتجاوز 20 ميجابايت.'),
            'file.mimes'             => __('صيغة الملف يجب أن تكون PDF أو صورة (jpg, jpeg, png, webp).'),
            'title.required'         => __('عنوان أو مسمى الروشتة مطلوب.'),
            'title.string'           => __('عنوان الروشتة يجب أن يكون نصاً صالحاً.'),
            'title.max'              => __('عنوان الروشتة يجب ألا يتجاوز 255 حرفاً.'),
            'prescription_date.date' => __('تاريخ الروشتة غير صالح.'),
            'date.date'              => __('تاريخ الروشتة غير صالح.'),
            'doctor_id.integer'      => __('معرف الطبيب غير صالح.'),
            'patient_id.integer'     => __('معرف المريض غير صالح.'),
            'notes.max'              => __('الملاحظات يجب ألا تتجاوز 1000 حرف.'),
        ];
    }

    /**
     * Handle a failed validation attempt for API requests.
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => __('بيانات الروشتة الطبية غير صالحة.'),
            'errors'  => $validator->errors(),
        ], 422));
    }
}
