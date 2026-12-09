<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClinicShortCodeRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('workspace_short_code'))) {
            $this->merge(['workspace_short_code' => mb_strtoupper($this->input('workspace_short_code'))]);
        }
    }
    public function rules(): array
    {
        $clinic = $this->route('clinic');
        $clinicId = is_object($clinic) ? $clinic->getKey() : $clinic;

        return [
            'workspace_short_code' => [
                'required', 'string', 'max:50', 'regex:/^[\p{L}\p{N}\s#\-]+$/u',
                'unique:clinics,workspace_short_code,'.$clinicId,
                function ($attribute, $value, $fail) use ($clinicId): void {
                    if (is_string($value) && \App\Models\Clinic::matchingWorkspaceCode($value)
                        ->when($clinicId, fn ($query) => $query->whereKeyNot($clinicId))->exists()) {
                        $fail(__('هذا الكود المختصر مستخدم بالفعل.'));
                    }
                },
            ],
        ];
    }
    public function messages(): array
    {
        return ['workspace_short_code.regex' => __('clinics.invalid_short_code_chars')];
    }
}
