<?php

namespace Modules\Clinic\Http\Requests;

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
            'android_package_name' => ['required', 'string', 'max:255', 'regex:/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/i'],
            'ios_bundle_id'        => ['required', 'string', 'max:255', 'regex:/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/i'],
            'version'              => ['required', 'string', 'max:50'],
            // ملحوظة: لا يوجد build_number هنا عمدًا. هذا الحقل يُدار حصريًا من
            // السيرفر عبر ClinicAppService::triggerBuild()، ولا يُقبل أبدًا من أي
            // Request خارجي (Create/Update) — راجع 1.6، قاعدة "Build Number Read-only".
            'store_description'    => ['required', 'string', 'max:4000'],
            'store_keywords'       => ['nullable', 'string', 'max:1000'],
            'status'               => ['nullable', 'in:draft,building,ready,submitted,in_review,published,rejected'],
            // الأيقونة والـ Splash إجباريان فقط عند الإنشاء الأول (POST). عند التعديل
            // (PUT) يظلان اختياريين لأن العيادة غالبًا لديها ملفات مرفوعة بالفعل،
            // ورفع ملف جديد يستبدل القديم فقط عند اختياره صراحة.
            // Store/launcher icon must be at least 512x512 (Google Play listing
            // requirement) and the splash must be a usable landscape panel.
            'icon'                 => [$this->isMethod('POST') ? 'required' : 'nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048', 'dimensions:min_width=512,min_height=512'],
            'splash_screen'        => [$this->isMethod('POST') ? 'required' : 'nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096', 'dimensions:min_width=640,min_height=640'],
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
            'android_package_name.regex'    => __('apps.android_package_regex'),
            'ios_bundle_id.required'        => __('apps.ios_bundle_required'),
            'ios_bundle_id.regex'           => __('apps.ios_bundle_regex'),
            'version.required'              => __('apps.version_required'),
            'store_description.required'    => __('apps.store_description_required'),
            'icon.required'                 => __('apps.icon_required'),
            'icon.image'                    => __('apps.icon_image'),
            'splash_screen.required'        => __('apps.splash_required'),
            'splash_screen.image'           => __('apps.splash_image'),
            'google_play_url.url'           => __('apps.google_play_url_invalid'),
            'app_store_url.url'             => __('apps.app_store_url_invalid'),
        ];
    }
}