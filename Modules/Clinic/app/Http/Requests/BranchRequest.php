<?php

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BranchRequest extends FormRequest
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
            // A branch's owning clinic is immutable after creation: on update the field is
            // excluded from validated data entirely (BranchService::update also strips it).
            'clinic_id'       => $this->isMethod('POST') ? ['required', 'exists:clinics,id'] : ['exclude'],
            'name'            => ['required', 'string', 'max:255'],
            'name_en'         => ['nullable', 'string', 'max:255'],
            'phone'           => ['nullable', 'string', 'max:50'],
            'address'         => ['required', 'string'],
            'address_en'      => ['nullable', 'string', 'max:1000'],
            'google_maps_url' => ['nullable', 'url:http,https', 'max:500'],
            'latitude'        => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude'       => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'status'          => ['required', 'in:active,inactive'],
        ];
    }

    /**
     * Custom error messages for validation.
     */
    public function messages(): array
    {
        return [
            'clinic_id.required'    => __('يرجى اختيار العيادة التي ينتمي إليها الفرع.'),
            'clinic_id.exists'      => __('العيادة المحددة غير موجودة بالنظام.'),
            'name.required'         => __('اسم الفرع إجباري.'),
            'address.required'      => __('العنوان التفصيلي للفرع إجباري.'),
            'google_maps_url.url'   => __('رابط خرائط جوجل يجب أن يكون رابطاً صحيحاً (URL).'),
            'latitude.required_with' => __('خط العرض مطلوب إذا تم إدخال خط الطول لتحديد الموقع بالإحداثيات.'),
            'latitude.between'      => __('خط العرض يجب أن يكون قيمة مابين -90 و 90.'),
            'longitude.required_with' => __('خط الطول مطلوب إذا تم إدخال خط العرض لتحديد الموقع بالإحداثيات.'),
            'longitude.between'     => __('خط الطول يجب أن يكون قيمة مابين -180 و 180.'),
            'status.required'       => __('حالة الفرع إجبارية.'),
            'status.in'             => __('حالة الفرع المحددة غير صالحة.'),
        ];
    }
}
