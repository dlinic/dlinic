<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ClinicAppRequest extends FormRequest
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
            'clinic_id'            => ['required', 'exists:clinics,id'],
            'app_name'             => ['required', 'string', 'max:255'],
            'primary_color'        => ['required', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'secondary_color'      => ['nullable', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'android_package_name' => ['required', 'string', 'max:255'],
            'ios_bundle_id'        => ['required', 'string', 'max:255'],
            'version'              => ['required', 'string', 'max:50'],
            'build_number'         => ['nullable', 'integer', 'min:1'],
            'store_description'    => ['required', 'string', 'max:4000'],
            'store_keywords'       => ['nullable', 'string', 'max:1000'],
            'status'               => ['nullable', 'in:draft,building,ready,submitted,in_review,published,rejected'],
            'icon'                 => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'splash_screen'        => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
            'google_play_url'      => ['nullable', 'url', 'max:500'],
            'app_store_url'        => ['nullable', 'url', 'max:500'],
            'rejection_reason'     => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Custom error messages for validation.
     */
    public function messages(): array
    {
        return [
            'clinic_id.required'            => __('apps.clinic_required'),
            'clinic_id.exists'              => __('apps.clinic_exists'),
            'app_name.required'             => __('apps.app_name_required'),
            'primary_color.required'        => __('apps.primary_color_required'),
            'primary_color.regex'           => __('apps.primary_color_regex'),
            'secondary_color.regex'         => __('apps.secondary_color_regex'),
            'android_package_name.required' => __('apps.android_package_required'),
            'ios_bundle_id.required'        => __('apps.ios_bundle_required'),
            'version.required'              => __('apps.version_required'),
            'store_description.required'    => __('apps.store_description_required'),
            'icon.image'                    => __('apps.icon_image'),
            'splash_screen.image'           => __('apps.splash_image'),
            'google_play_url.url'           => __('apps.google_play_url_invalid'),
            'app_store_url.url'             => __('apps.app_store_url_invalid'),
        ];
    }
}
