<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use App\Http\Requests\Admin\ClinicRecordRequest;

class RejectDoctorKycRequest extends ClinicRecordRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return parent::rules() + ['reason' => ['required', 'string', 'max:1000']]; }
}
