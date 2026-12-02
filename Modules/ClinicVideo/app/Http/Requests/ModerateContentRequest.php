<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ModerateContentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:approve,ban,delete'],
            'reason' => ['nullable', 'string', 'max:500'],
            'clinic_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
