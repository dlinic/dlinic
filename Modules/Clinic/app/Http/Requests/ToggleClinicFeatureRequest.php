<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ToggleClinicFeatureRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['is_enabled' => ['required', 'boolean']]; }
}
