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
            'name'            => 'اسم الفرع',
            'phone'           => 'رقم هاتف الفرع',
            'address'         => 'العنوان التفصيلي',
            'google_maps_url' => 'رابط خرائط جوجل',
            'latitude'        => 'خط العرض',
            'longitude'       => 'خط الطول',
            'status'          => 'حالة الفرع',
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
            'name.required'        => 'اسم الفرع مطلوب ولا يمكن تركه فارغاً.',
            'name.max'             => 'يجب ألا يتجاوز اسم الفرع 255 حرفاً.',
            'address.required'     => 'العنوان التفصيلي للفرع مطلوب.',
            'google_maps_url.url'  => 'رابط خرائط جوجل يجب أن يكون رابطاً صالحاً يبدأ بـ http:// أو https://.',
            'latitude.numeric'     => 'خط العرض يجب أن يكون قيمة رقمية.',
            'latitude.between'     => 'قيمة خط العرض يجب أن تكون بين -90 و 90.',
            'longitude.numeric'    => 'خط الطول يجب أن يكون قيمة رقمية.',
            'longitude.between'    => 'قيمة خط الطول يجب أن تكون بين -180 و 180.',
            'status.in'            => 'حالة الفرع يجب أن تكون إما active أو inactive.',
        ];
    }
}
