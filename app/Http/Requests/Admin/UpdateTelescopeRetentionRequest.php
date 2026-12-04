<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Services\Admin\TelescopeRetentionService;
use App\Support\AdminAccess;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTelescopeRetentionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return AdminAccess::isRoot($this->user('web'));
    }

    public function rules(): array
    {
        return [
            'telescope_retention_enabled' => ['required', 'boolean'],
            'telescope_retention_days' => ['required', 'integer', 'min:1', 'max:'.TelescopeRetentionService::MAX_DAYS],
            'telescope_retention_revision' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
        ];
    }
}
