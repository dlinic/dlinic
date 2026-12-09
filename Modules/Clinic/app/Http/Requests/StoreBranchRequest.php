<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBranchRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Authorization is verified via Sanctum + ensure.clinic.token + staff.permission middleware.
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
            'name'            => ['required', 'string', 'max:255'],
            'name_en'         => ['nullable', 'string', 'max:255'],
            'phone'           => ['nullable', 'string', 'max:30'],
            'address'         => ['required', 'string', 'max:1000'],
            'address_en'      => ['nullable', 'string', 'max:1000'],
            'google_maps_url' => ['nullable', 'url:http,https', 'max:500'],
            'latitude'        => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'       => ['nullable', 'numeric', 'between:-180,180'],
            'status'          => ['nullable', 'in:active,inactive'],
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
            'name'            => __('اسم الفرع'),
            'phone'           => __('رقم هاتف الفرع'),
            'address'         => __('العنوان التفصيلي'),
            'google_maps_url' => __('رابط خرائط جوجل'),
            'latitude'        => __('خط العرض'),
            'longitude'       => __('خط الطول'),
            'status'          => __('حالة الفرع'),
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required'        => __('اسم الفرع مطلوب ولا يمكن تركه فارغاً.'),
            'name.max'             => __('يجب ألا يتجاوز اسم الفرع 255 حرفاً.'),
            'address.required'     => __('العنوان التفصيلي للفرع مطلوب.'),
            'google_maps_url.url'  => __('رابط خرائط جوجل يجب أن يكون رابطاً صالحاً يبدأ بـ http:// أو https://.'),
            'latitude.numeric'     => __('خط العرض يجب أن يكون قيمة رقمية.'),
            'latitude.between'     => __('قيمة خط العرض يجب أن تكون بين -90 و 90.'),
            'longitude.numeric'    => __('خط الطول يجب أن يكون قيمة رقمية.'),
            'longitude.between'    => __('قيمة خط الطول يجب أن تكون بين -180 و 180.'),
            'status.in'            => __('حالة الفرع يجب أن تكون إما active أو inactive.'),
        ];
    }
}
