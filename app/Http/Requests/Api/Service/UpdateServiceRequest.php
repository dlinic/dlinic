<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Service;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'     => ['sometimes', 'required', 'string', 'max:255'],
            'price'     => ['sometimes', 'required', 'numeric', 'min:0'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'    => 'اسم الخدمة مطلوب.',
            'title.string'      => 'اسم الخدمة يجب أن يكون نصاً صالحاً.',
            'title.max'         => 'اسم الخدمة يجب ألا يتجاوز 255 حرفاً.',
            'price.required'    => 'سعر الخدمة مطلوب.',
            'price.numeric'     => 'سعر الخدمة يجب أن يكون قيمة عددية صالحة.',
            'price.min'         => 'سعر الخدمة لا يمكن أن يكون سالباً.',
            'branch_id.integer' => 'معرّف الفرع يجب أن يكون رقماً صحيحاً.',
            'branch_id.exists'  => 'الفرع المحدد غير موجود.',
            'is_active.boolean' => 'حالة الخدمة يجب أن تكون قيمة منطقية (true أو false).',
        ];
    }

    public function attributes(): array
    {
        return [
            'title'     => 'اسم الخدمة',
            'price'     => 'سعر الخدمة',
            'branch_id' => 'الفرع',
            'is_active' => 'حالة التفعيل',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'بيانات الخدمة غير صالحة.',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
