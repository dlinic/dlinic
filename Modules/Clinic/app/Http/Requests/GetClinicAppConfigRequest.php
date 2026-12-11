<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class GetClinicAppConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'clinic_id' => ['nullable'],
            'slug' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $rawQueryClinicId = null;
            if ($queryString = $this->getQueryString()) {
                parse_str($queryString, $rawQueryParams);
                if (isset($rawQueryParams['clinic_id'])) {
                    $rawQueryClinicId = $rawQueryParams['clinic_id'];
                }
            }
            if ($rawQueryClinicId === null) {
                $rawQueryClinicId = $this->query('clinic_id') ?? $this->input('clinic_id');
            }

            $rawSlug = $this->input('slug');

            $hasClinicId = $rawQueryClinicId !== null && $rawQueryClinicId !== '';
            $hasSlug = $rawSlug !== null && $rawSlug !== '';

            if (! $hasClinicId && ! $hasSlug) {
                $validator->errors()->add('clinic_id', __('يرجى تحديد معرف العيادة أو الرابط المخصص.'));
                return;
            }

            if ($hasClinicId) {
                if (! is_scalar($rawQueryClinicId) || ! preg_match('/^[1-9][0-9]*$/', (string) $rawQueryClinicId)) {
                    $validator->errors()->add('clinic_id', __('معرف العيادة (clinic_id) يجب أن يكون رقماً صحيحاً موجباً.'));
                }
            }
        });
    }

    public function getClinicId(): ?int
    {
        $rawQueryClinicId = null;
        if ($queryString = $this->getQueryString()) {
            parse_str($queryString, $rawQueryParams);
            if (isset($rawQueryParams['clinic_id'])) {
                $rawQueryClinicId = $rawQueryParams['clinic_id'];
            }
        }
        if ($rawQueryClinicId === null) {
            $rawQueryClinicId = $this->query('clinic_id') ?? $this->input('clinic_id');
        }

        return ($rawQueryClinicId !== null && is_scalar($rawQueryClinicId) && preg_match('/^[1-9][0-9]*$/', (string) $rawQueryClinicId))
            ? (int) $rawQueryClinicId
            : null;
    }

    public function getSlug(): ?string
    {
        $slug = $this->input('slug');

        return ($slug !== null && is_string($slug)) ? trim($slug) : null;
    }

    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors();
        $message = $errors->first();

        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => $message,
                'errors' => $errors,
            ], 422)
        );
    }
}
