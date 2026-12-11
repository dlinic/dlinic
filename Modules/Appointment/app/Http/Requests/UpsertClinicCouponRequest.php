<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Schema;
use Modules\Appointment\Models\ClinicCoupon;

class UpsertClinicCouponRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $data = [];
        if ($this->exists('type') && ! $this->exists('discount_type')) {
            $data['discount_type'] = $this->input('type');
        }
        if ($this->exists('value') && ! $this->exists('discount_value')) {
            $data['discount_value'] = $this->input('value');
        }
        if ($this->exists('expires') && ! $this->exists('expires_at')) {
            $data['expires_at'] = $this->input('expires');
        }
        if ($data !== []) {
            $this->merge($data);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $partial = $this->route()->getActionMethod() === 'update';
        $coupon = new ClinicCoupon();
        $connection = $coupon->getConnectionName();
        $table = $connection ? $connection.'.clinic_coupons' : 'clinic_coupons';
        $clinicId = (int) $this->header('X-Clinic-ID');
        $schema = Schema::connection($connection);
        $codeRules = [$partial ? 'sometimes' : 'required', 'string', 'max:50'];
        if ($schema->hasTable('clinic_coupons')) {
            $codeRules[] = Rule::unique($table, 'code')->where('clinic_id', $clinicId)->ignore($this->route('id'));
        }

        return [
            'code' => $codeRules,
            'discount_type' => [$partial ? 'sometimes' : 'required', Rule::in(['fixed', 'percentage', 'percent'])],
            'discount_value' => [$partial ? 'sometimes' : 'required', 'numeric', 'gt:0'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'expires_at' => ['sometimes', 'nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
            'max_uses' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $start = $this->input('start_date');
            $expires = $this->input('expires_at', $this->input('expires'));
            if ($start && $expires && $expires < $start) {
                $validator->errors()->add('expires_at', __('تاريخ الانتهاء يجب أن يكون بعد تاريخ البداية أو في نفس اليوم.'));
            }
        });
    }

    public function normalizedData(): array
    {
        $data = $this->validated();
        if (isset($data['code'])) {
            $data['code'] = strtoupper(trim($data['code']));
        }
        if (($data['discount_type'] ?? null) === 'percent') {
            $data['discount_type'] = 'percentage';
        }

        return $data;
    }
}
