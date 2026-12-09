<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UploadLabReportRequest extends FormRequest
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
            'file'        => ['required', 'file', 'max:20480', 'mimes:pdf,jpg,jpeg,png,webp'],
            'title'       => ['required', 'string', 'max:255'],
            'lab_name'    => ['nullable', 'string', 'max:255'],
            'report_date' => ['nullable', 'date'],
            'doctor_id'   => ['nullable', 'integer'],
            'patient_id'  => ['nullable', 'integer'],
            'status'      => ['nullable', 'string', 'max:50'],
            'notes'       => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Custom validation messages in Arabic.
     */
    public function messages(): array
    {
        return [
            'file.required'     => __('ملف التقرير أو التحليل الطبي مطلوب.'),
            'file.file'         => __('الملف المرفوع غير صالح.'),
            'file.max'          => __('حجم الملف يجب ألا يتجاوز 20 ميجابايت.'),
            'file.mimes'        => __('صيغة الملف يجب أن تكون PDF أو صورة (jpg, jpeg, png, webp).'),
            'title.required'    => __('عنوان أو مسمى التحليل مطلوب.'),
            'title.string'      => __('عنوان التحليل يجب أن يكون نصاً صالحاً.'),
            'title.max'         => __('عنوان التحليل يجب ألا يتجاوز 255 حرفاً.'),
            'report_date.date'  => __('تاريخ إجراء التقرير غير صالح.'),
            'doctor_id.integer' => __('معرف الطبيب غير صالح.'),
            'patient_id.integer'=> __('معرف المريض غير صالح.'),
            'notes.max'         => __('الملاحظات يجب ألا تتجاوز 1000 حرف.'),
        ];
    }

    /**
     * Handle a failed validation attempt for API requests.
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => __('بيانات التقرير الطبي غير صالحة.'),
            'errors'  => $validator->errors(),
        ], 422));
    }
}
