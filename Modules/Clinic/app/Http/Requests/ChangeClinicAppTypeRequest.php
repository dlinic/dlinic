<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangeClinicAppTypeRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['confirm_app_type_change' => ['required', 'accepted']]; }
}
