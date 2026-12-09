<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RevokeAllSessionsRequest extends FormRequest
{
    /**
     * Explicit whitelist of mobile morph classes allowed for remote session revocation.
     *
     * @var list<class-string>
     */
    public const ALLOWED_TOKENABLE_TYPES = [
        \Modules\Patient\Models\Patient::class,
        \App\Models\Patient::class,
        \Modules\Clinic\Models\ClinicStaff::class,
        \App\Models\ClinicStaff::class,
        \Modules\Auth\Models\PatientGlobalProfile::class,
        \App\Models\PatientGlobalProfile::class,
    ];

    public const GLOBAL_TOKENABLE_TYPES = [
        \Modules\Auth\Models\PatientGlobalProfile::class,
        \App\Models\PatientGlobalProfile::class,
    ];

    public function authorize(): bool
    {
        return \App\Support\AdminAccess::routeAllowed($this->user('web'), (string) $this->route()?->getName());
    }

    public function rules(): array
    {
        return [
            'tokenable_type' => ['required', 'string', Rule::in(self::ALLOWED_TOKENABLE_TYPES)],
            'tokenable_id' => ['required', 'integer', 'min:1'],
            'clinic_id' => [
                Rule::requiredIf(! in_array($this->input('tokenable_type'), self::GLOBAL_TOKENABLE_TYPES, true)),
                Rule::prohibitedIf(in_array($this->input('tokenable_type'), self::GLOBAL_TOKENABLE_TYPES, true)),
                'nullable', 'integer', 'min:1',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'tokenable_type.in' => __('نوع الحساب المحدد لإبطال الجلسات غير مصرح به.'),
        ];
    }
}
