<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class InAppBannerRequest extends FormRequest
{
    private const DANGEROUS_URI_SCHEMES = ['javascript', 'data', 'vbscript', 'file'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('is_active')) {
            $this->merge(['is_active' => false]);
        }
    }

    public function rules(): array
    {
        return [
            'clinic_id' => ['nullable', 'exists:clinics,id'],
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'badge_text' => ['nullable', 'string', 'max:50'],
            'image' => ['nullable', 'image', 'max:4096'],
            'image_path' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $this->validateImagePath($value, $fail);
                },
            ],
            'link_type' => ['required', 'in:none,route,url,doctor,service'],
            'link_action' => [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $this->validateLinkAction($value, $fail);
                },
            ],
            'background_color' => ['nullable', 'string', 'max:30'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    private function validateLinkAction(mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $trimmed = trim($value);
        if ($this->hasControlCharactersOrDangerousScheme($trimmed)) {
            $fail('رابط الإجراء يحتوي على بروتوكول غير آمن.');

            return;
        }

        $linkType = (string) $this->input('link_type', 'none');
        if ($linkType === 'url') {
            if (! $this->isValidHttpUrl($trimmed)) {
                $fail('يجب أن يكون رابط الإجراء رابط ويب صالح يبدأ بـ http:// أو https://.');
            }

            return;
        }

        if (str_contains($trimmed, ':') || str_starts_with($trimmed, '//')) {
            $fail('قيمة رابط الإجراء غير صالحة لنوع الوجهة المحدد.');
        }
    }

    private function validateImagePath(mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $trimmed = trim($value);
        if ($this->hasControlCharactersOrDangerousScheme($trimmed)
            || str_contains($trimmed, '..')
            || str_contains($trimmed, '\\')
            || str_starts_with($trimmed, '//')) {
            $fail('مسار أو رابط الصورة غير آمن.');

            return;
        }

        if (str_contains($trimmed, ':')) {
            if (! $this->isValidHttpUrl($trimmed)) {
                $fail('يجب أن يكون رابط الصورة الخارجي بصيغة http:// أو https:// صالحة.');
            }

            return;
        }

        if (preg_match('/^[A-Za-z0-9_\-\/\.]+$/', $trimmed) !== 1) {
            $fail('مسار الصورة يحتوي على أحرف غير مسموح بها.');
        }
    }

    private function hasControlCharactersOrDangerousScheme(string $value): bool
    {
        if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            return true;
        }

        $normalized = strtolower(preg_replace('/[\s\x00-\x1F]+/', '', $value) ?? '');
        foreach (self::DANGEROUS_URI_SCHEMES as $scheme) {
            if (str_starts_with($normalized, $scheme.':')) {
                return true;
            }
        }

        return false;
    }

    private function isValidHttpUrl(string $value): bool
    {
        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }
}
