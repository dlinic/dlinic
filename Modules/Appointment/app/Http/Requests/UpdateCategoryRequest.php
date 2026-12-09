<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('اسم التصنيف مطلوب.'),
            'name.string'   => __('اسم التصنيف يجب أن يكون نصاً صالحاً.'),
            'name.max'      => __('اسم التصنيف يجب ألا يتجاوز 255 حرفاً.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('اسم التصنيف'),
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => __('بيانات التصنيف غير صالحة.'),
            'errors'  => $validator->errors(),
        ], 422));
    }
}
