<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class WorkspaceContextRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $rawHeaderClinicId = $this->header('X-Clinic-ID');

            $rawQueryClinicId = null;
            if ($queryString = $this->getQueryString()) {
                parse_str($queryString, $rawQueryParams);
                if (isset($rawQueryParams['clinic_id'])) {
                    $rawQueryClinicId = $rawQueryParams['clinic_id'];
                }
            }
            if ($rawQueryClinicId === null) {
                $rawQueryClinicId = $this->query('clinic_id');
            }

            foreach (['X-Clinic-ID' => $rawHeaderClinicId, 'clinic_id' => $rawQueryClinicId] as $source => $rawValue) {
                if ($rawValue !== null && $rawValue !== '') {
                    if (! is_scalar($rawValue) || ! preg_match('/^[1-9][0-9]*$/', (string) $rawValue)) {
                        $validator->errors()->add('clinic_id', 'معرف العيادة (clinic_id) يجب أن يكون رقماً صحيحاً موجباً.');
                        break;
                    }
                }
            }
        });
    }

    public function getValidatedClinicId(): ?int
    {
        $rawHeaderClinicId = $this->header('X-Clinic-ID');

        $rawQueryClinicId = null;
        if ($queryString = $this->getQueryString()) {
            parse_str($queryString, $rawQueryParams);
            if (isset($rawQueryParams['clinic_id'])) {
                $rawQueryClinicId = $rawQueryParams['clinic_id'];
            }
        }
        if ($rawQueryClinicId === null) {
            $rawQueryClinicId = $this->query('clinic_id');
        }

        $rawClinicId = ($rawHeaderClinicId !== null && $rawHeaderClinicId !== '') ? $rawHeaderClinicId : $rawQueryClinicId;

        return ($rawClinicId !== null && $rawClinicId !== '' && is_scalar($rawClinicId) && preg_match('/^[1-9][0-9]*$/', (string) $rawClinicId))
            ? (int) $rawClinicId
            : null;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => __('معرف العيادة (clinic_id) يجب أن يكون رقماً صحيحاً موجباً.'),
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
