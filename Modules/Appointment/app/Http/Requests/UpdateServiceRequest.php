<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $clinicId = $this->header('X-Clinic-ID')
            ?? $this->input('clinic_id')
            ?? optional($this->user())->clinic_id;

        if ($clinicId) {
            $clinic = \App\Models\Clinic::find((int) $clinicId);
            if ($clinic) {
                try {
                    app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
                } catch (\Throwable $e) {}
            }
        }
    }

    public function rules(): array
    {
        return [
            'title'              => ['sometimes', 'required', 'string', 'max:255'],
            'title_en'           => ['nullable', 'string', 'max:255'],
            'price'              => ['sometimes', 'required', 'numeric', 'min:0'],
            'branch_id'          => ['nullable', 'integer', \Illuminate\Validation\Rule::exists(\Modules\Clinic\Models\Branch::class, 'id')],
            'category_id'        => ['nullable', 'integer', \Illuminate\Validation\Rule::exists(\Modules\Appointment\Models\Category::class, 'id')],
            'estimated_duration' => ['nullable', 'string', 'max:100'],
            'estimated_duration_en' => ['nullable', 'string', 'max:100'],
            'description'        => ['nullable', 'string'],
            'description_en'     => ['nullable', 'string'],
            'instructions'       => ['nullable', 'string'],
            'instructions_en'    => ['nullable', 'string'],
            'is_active'          => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'             => __('اسم الخدمة مطلوب.'),
            'title.string'               => __('اسم الخدمة يجب أن يكون نصاً صالحاً.'),
            'title.max'                  => __('اسم الخدمة يجب ألا يتجاوز 255 حرفاً.'),
            'price.required'             => __('سعر الخدمة مطلوب.'),
            'price.numeric'              => __('سعر الخدمة يجب أن يكون قيمة عددية صالحة.'),
            'price.min'                  => __('سعر الخدمة لا يمكن أن يكون سالباً.'),
            'branch_id.integer'          => __('معرّف الفرع يجب أن يكون رقماً صحيحاً.'),
            'branch_id.exists'           => __('الفرع المحدد غير موجود.'),
            'category_id.integer'        => __('معرّف التصنيف يجب أن يكون رقماً صحيحاً.'),
            'category_id.exists'         => __('التصنيف المحدد غير موجود.'),
            'estimated_duration.string'  => __('المدة التقديرية للفحص يجب أن تكون نصاً صالحاً.'),
            'estimated_duration.max'     => __('المدة التقديرية يجب ألا تتجاوز 100 حرف.'),
            'description.string'         => __('وصف الفحص يجب أن يكون نصاً صالحاً.'),
            'instructions.string'        => __('تعليمات الفحص يجب أن تكون نصاً صالحاً.'),
            'is_active.boolean'          => __('حالة الخدمة يجب أن تكون قيمة منطقية (true أو false).'),
        ];
    }

    public function attributes(): array
    {
        return [
            'title'              => __('اسم الخدمة'),
            'price'              => __('سعر الخدمة'),
            'branch_id'          => __('الفرع'),
            'category_id'        => __('التصنيف'),
            'estimated_duration' => __('المدة التقديرية للفحص'),
            'description'        => __('وصف الفحص'),
            'instructions'       => __('تعليمات الفحص'),
            'is_active'          => __('حالة التفعيل'),
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => __('بيانات الخدمة غير صالحة.'),
            'errors'  => $validator->errors(),
        ], 422));
    }
}
