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
            'clinic_id' => [$this->route('type') === 'qa' ? 'nullable' : 'required', 'integer', 'min:1'],
            'moderation_source' => ['nullable', 'string', 'max:1024'],
        ];
    }
}
