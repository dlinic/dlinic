<?php

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user) {
            return false;
        }

        if ($user->staff_type === 'doctor') {
            return true;
        }

        return (bool) ($user->role && $user->role->permissions()
            ->whereIn('key', ['manage_staff', 'manage_clinic_settings'])
            ->where('is_active', true)
            ->exists());
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $clinicId = $this->user()->clinic_id;
        $enabledFeatureIds = \Modules\Clinic\Models\ClinicFeature::where('clinic_id', $clinicId)
            ->where('is_enabled', true)
            ->pluck('feature_id')
            ->toArray();

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')
                    ->where('clinic_id', $clinicId)
                    ->ignore($this->route('id')),
            ],
            'name_en' => ['nullable', 'string', 'max:255'],
            'permissions' => 'required|array|min:1',
            'permissions.*' => [
                'required',
                'string',
                Rule::exists('permissions', 'key')
                    ->where('is_active', true)
                    ->where(function ($query) use ($enabledFeatureIds) {
                        $query->whereNull('feature_id')
                              ->orWhereIn('feature_id', $enabledFeatureIds);
                    }),
            ],
        ];
    }

    /**
     * Get custom error messages.
     */
    public function messages(): array
    {
        return [
            'name.required' => __('اسم الدور إجباري.'),
            'permissions.required' => __('يجب اختيار صلاحية واحدة على الأقل لهذا الدور.'),
            'permissions.array' => __('الصلاحيات المرسلة غير صالحة.'),
            'permissions.min' => __('يجب اختيار صلاحية واحدة على الأقل للـ Role.'),
            'permissions.*.exists' => __('بعض الصلاحيات المحددة غير صالحة أو تتبع ميزات غير مفعلة لباقة عيادتك.'),
        ];
    }
}
