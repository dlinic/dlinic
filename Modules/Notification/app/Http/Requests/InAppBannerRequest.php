<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class InAppBannerRequest extends FormRequest
{
    private const DANGEROUS_URI_SCHEMES = ['javascript', 'data', 'vbscript', 'file', 'blob', 'about'];

    public function authorize(): bool
    {
        return \App\Support\AdminAccess::routeAllowed($this->user('web'), (string) $this->route()?->getName());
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
            'title_en' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'subtitle_en' => ['nullable', 'string', 'max:500'],
            'badge_text' => ['nullable', 'string', 'max:50'],
            'badge_text_en' => ['nullable', 'string', 'max:50'],
            'image' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,webp',
                'max:4096',
                'dimensions:min_width=200,min_height=100,max_width=4000,max_height=4000',
            ],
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
            // Rendered inside inline style attributes: only strict hex colours are accepted.
            'background_color' => ['nullable', 'string', 'max:30', 'regex:/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/'],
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
        if ($this->hasControlCharactersOrDangerousPayload($trimmed)) {
            $fail(__('رابط الإجراء يحتوي على بروتوكول أو محارف غير آمنة.'));

            return;
        }

        $linkType = (string) $this->input('link_type', 'none');
        if ($linkType === 'url') {
            if (! $this->isValidHttpUrl($trimmed)) {
                $fail(__('يجب أن يكون رابط الإجراء رابط ويب صالح يبدأ بـ http:// أو https://.'));
            }

            return;
        }

        if ($linkType === 'route') {
            if (str_contains($trimmed, ':')
                || str_contains($trimmed, '..')
                || str_starts_with($trimmed, '//')
                || preg_match('/^[A-Za-z0-9._\-\/]+$/', $trimmed) !== 1) {
                $fail(__('قيمة المسار الداخلي غير صالحة.'));
            }

            return;
        }

        if (in_array($linkType, ['doctor', 'service'], true)) {
            if (preg_match('/^[A-Za-z0-9_\-]+$/', $trimmed) !== 1) {
                $fail(__('معرف الوجهة المحدد غير صالح.'));
            }

            return;
        }

        if (str_contains($trimmed, ':') || str_starts_with($trimmed, '//')) {
            $fail(__('قيمة رابط الإجراء غير صالحة لنوع الوجهة المحدد.'));
        }
    }

    private function validateImagePath(mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $trimmed = trim($value);
        if ($this->hasControlCharactersOrDangerousPayload($trimmed)
            || str_contains($trimmed, '..')
            || str_contains($trimmed, '\\')
            || str_starts_with($trimmed, '//')) {
            $fail(__('مسار أو رابط الصورة غير آمن.'));

            return;
        }

        if (str_contains($trimmed, ':')) {
            if (! $this->isValidHttpUrl($trimmed)) {
                $fail(__('يجب أن يكون رابط الصورة الخارجي بصيغة http:// أو https:// صالحة.'));
            }

            return;
        }

        if (preg_match('/^[A-Za-z0-9_\-\/\.]+$/', $trimmed) !== 1) {
            $fail(__('مسار الصورة يحتوي على أحرف غير مسموح بها.'));
        }
    }

    private function hasControlCharactersOrDangerousPayload(string $value): bool
    {
        if (preg_match('/[\x00-\x1F\x7F\'"<>`]/', $value) === 1) {
            return true;
        }

        $candidates = [
            $value,
            rawurldecode($value),
            html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            rawurldecode(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')),
        ];

        foreach ($candidates as $candidate) {
            $normalized = strtolower(preg_replace('/[\s\x00-\x1F]+/', '', $candidate) ?? '');
            foreach (self::DANGEROUS_URI_SCHEMES as $scheme) {
                if (str_starts_with($normalized, $scheme . ':')) {
                    return true;
                }
            }
        }

        return false;
    }

    private function isValidHttpUrl(string $value): bool
    {
        if (preg_match('/[\s\'"<>`]/', $value) === 1) {
            return false;
        }

        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($value);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        return true;
    }

    public function messages(): array
    {
        return [
            'image.image' => __('ملف البنر المرفوع يجب أن يكون صورة صالحة.'),
            'image.mimes' => __('صيغ صور البنر المسموح بها هي: JPEG, PNG, JPG, WebP فقط.'),
            'image.max' => __('حجم صورة البنر يجب ألا يتجاوز 4 ميجابايت.'),
            'image.dimensions' => __('أبعاد صورة البنر يجب أن تكون بين 200×100 و 4000×4000 بكسل.'),
        ];
    }
}
