<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClinicPolicyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Determine whether this request updates the Contact Us record.
     */
    public function isContactRequest(): bool
    {
        return $this->routeIs('*contact-us*') || $this->is('*contact-us*');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->isContactRequest()) {
            return [
                'title'           => ['nullable', 'string', 'max:255'],
                'content'         => ['nullable', 'string', 'max:5000'],
                'email'           => ['required', 'email', 'max:255'],
                'phone'           => ['required', 'string', 'max:30'],
                'address'         => ['required', 'string', 'max:500'],
                'whatsapp'        => ['nullable', 'string', 'max:30'],
                'working_hours'   => ['nullable', 'string', 'max:255'],
                'google_maps_url' => ['nullable', 'url:http,https', 'max:500'],
            ];
        }

        return [
            'title'   => ['nullable', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'content_en' => ['nullable', 'string'],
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
            'title'           => 'عنوان الوثيقة',
            'content'         => 'نص المحتوى',
            'email'           => 'البريد الإلكتروني',
            'phone'           => 'رقم الهاتف',
            'address'         => 'العنوان',
            'whatsapp'        => 'رقم الواتساب',
            'working_hours'   => 'ساعات العمل',
            'google_maps_url' => 'رابط الخريطة',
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
            'content.required'    => 'نص المحتوى مطلوب ولا يمكن تركه فارغاً.',
            'content.string'      => 'يجب أن يكون المحتوى نصياً صالحاً.',
            'title.max'           => 'يجب ألا يتجاوز العنوان 255 حرفاً.',
            'email.required'      => 'البريد الإلكتروني مطلوب.',
            'email.email'         => 'يرجى إدخال بريد إلكتروني صحيح.',
            'phone.required'      => 'رقم الهاتف مطلوب.',
            'phone.max'           => 'رقم الهاتف طويل جداً.',
            'address.required'    => 'عنوان العيادة مطلوب.',
            'address.max'         => 'يجب ألا يتجاوز العنوان 500 حرف.',
            'google_maps_url.url' => 'رابط خرائط جوجل يجب أن يكون رابطاً صحيحاً.',
        ];
    }
}
