<?php

namespace App\Http\Requests\Api\Doctor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Must be authenticated and of staff type 'doctor'
        $user = $this->user();
        return $user && $user->staff_type === 'doctor';
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $clinicId = $this->user()->clinic_id;
        $enabledFeatureIds = \App\Models\ClinicFeature::where('clinic_id', $clinicId)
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
            'name.required' => 'اسم الدور إجباري.',
            'permissions.required' => 'يجب اختيار صلاحية واحدة على الأقل لهذا الدور.',
            'permissions.array' => 'الصلاحيات المرسلة غير صالحة.',
            'permissions.min' => 'يجب اختيار صلاحية واحدة على الأقل للـ Role.',
            'permissions.*.exists' => 'بعض الصلاحيات المحددة غير صالحة أو تتبع ميزات غير مفعلة لباقة عيادتك.',
        ];
    }
}
