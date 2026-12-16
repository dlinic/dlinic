<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PlatformSetting;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Modules\Clinic\Models\ClinicPolicy;

/**
 * Texts the admin can change from the panel (admin → app content).
 *
 * Each text is stored per language in platform_settings as "app_content.<key>.<locale>".
 * An empty value means "use the built-in text", so nothing changes until the admin writes one.
 */
class AppContentService
{
    public const LOCALES = ['ar', 'en'];

    /**
     * Field catalogue: key => [group, input type, Arabic label, English label].
     * Input types: line (one line), text (a paragraph), lines (one entry per line).
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public const FIELDS = [
        'onboarding_slide1_title' => ['welcome', 'line', 'الشريحة 1 — العنوان', 'Slide 1 — title'],
        'onboarding_slide1_description' => ['welcome', 'text', 'الشريحة 1 — الوصف', 'Slide 1 — description'],
        'onboarding_slide2_title' => ['welcome', 'line', 'الشريحة 2 — العنوان', 'Slide 2 — title'],
        'onboarding_slide2_description' => ['welcome', 'text', 'الشريحة 2 — الوصف', 'Slide 2 — description'],
        'onboarding_slide3_title' => ['welcome', 'line', 'الشريحة 3 — العنوان', 'Slide 3 — title'],
        'onboarding_slide3_description' => ['welcome', 'text', 'الشريحة 3 — الوصف', 'Slide 3 — description'],
        'auth_welcome_title' => ['welcome', 'line', 'شاشة الدخول — العنوان', 'Sign-in screen — title'],
        'auth_welcome_subtitle' => ['welcome', 'text', 'شاشة الدخول — الوصف', 'Sign-in screen — description'],

        'clinic_default_terms' => ['clinic', 'text', 'الشروط والأحكام', 'Terms and conditions'],
        'clinic_default_privacy' => ['clinic', 'text', 'سياسة الخصوصية', 'Privacy policy'],
        'clinic_default_refund' => ['clinic', 'text', 'سياسة الإلغاء والاسترداد', 'Cancellation and refund policy'],
        'clinic_default_about' => ['clinic', 'text', 'من نحن', 'About the clinic'],
        'clinic_default_contact' => ['clinic', 'text', 'تواصل معنا', 'Contact us'],
        'clinic_default_vacation' => ['clinic', 'text', 'رسالة الإجازة', 'Vacation message'],
        'clinic_default_preparation' => ['clinic', 'lines', 'تعليمات التحضير للكشف (تعليمة في كل سطر)', 'Visit preparation (one instruction per line)'],

        // The platform's own pages, /privacy-policy, /terms and /refund-policy (store listings & landing footer link here).
        'platform_privacy' => ['platform', 'text', 'سياسة خصوصية المنصة', 'Platform privacy policy'],
        'platform_terms' => ['platform', 'text', 'شروط وأحكام المنصة', 'Platform terms and conditions'],
        'platform_refund' => ['platform', 'text', 'سياسة الاسترداد للمنصة', 'Platform refund policy'],
    ];

    /** The tabs of the admin screen. */
    public const GROUPS = ['welcome', 'clinic', 'platform'];

    /** Longest text a field takes: the platform's legal pages are longer than the rest. */
    public static function maxLength(string $key): int
    {
        return (self::FIELDS[$key][0] ?? null) === 'platform' ? 20000 : 5000;
    }

    /**
     * The platform page text for a language: the admin's text, else the built-in one,
     * with {email} filled in.
     */
    public static function platformText(string $key, string $locale, string $email): string
    {
        $bodyKey = match ($key) {
            'platform_terms' => 'terms_body',
            'platform_refund' => 'refund_body',
            default => 'privacy_body',
        };
        $text = self::text($key, $locale) ?? (string) __('legal.'.$bodyKey, [], $locale);

        return strtr($text, ['{email}' => $email]);
    }

    public static function storageKey(string $key, string $locale): string
    {
        return "app_content.{$key}.{$locale}";
    }

    /**
     * The admin's text for the given language, or null when the built-in text applies.
     */
    public static function text(string $key, ?string $locale = null): ?string
    {
        if (! isset(self::FIELDS[$key])) {
            return null;
        }

        $locale = in_array($locale ?? app()->getLocale(), self::LOCALES, true) ? ($locale ?? app()->getLocale()) : 'ar';
        $value = PlatformSetting::get(self::storageKey($key, $locale));

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * A clinic text with {clinic} and {doctor} filled in.
     */
    public static function clinicText(string $key, ?string $locale, ?string $clinicName, ?string $doctorName): ?string
    {
        $text = self::text($key, $locale);
        if ($text === null) {
            return null;
        }

        return strtr($text, ['{clinic}' => (string) $clinicName, '{doctor}' => (string) $doctorName]);
    }

    /**
     * Preparation instructions in the shape the app already uses, or null for the built-in list.
     *
     * @return array{title: string, items: list<string>, notes: null}|null
     */
    public static function preparationInstructions(?string $locale = null): ?array
    {
        $text = self::text('clinic_default_preparation', $locale);
        if ($text === null) {
            return null;
        }

        $items = array_values(array_filter(array_map('trim', preg_split('/\R/u', $text) ?: [])));
        if ($items === []) {
            return null;
        }

        $isEnglish = ($locale ?? app()->getLocale()) === 'en';

        return [
            'title' => $isEnglish ? 'Visit preparation instructions' : ClinicAppointmentSetting::defaultPreparationInstructions(false)['title'],
            'items' => $items,
            'notes' => null,
        ];
    }

    /**
     * Current stored values for the admin form: [key => [locale => value]].
     *
     * @return array<string, array<string, string>>
     */
    public function values(): array
    {
        $values = [];
        foreach (array_keys(self::FIELDS) as $key) {
            foreach (self::LOCALES as $locale) {
                $values[$key][$locale] = (string) (PlatformSetting::get(self::storageKey($key, $locale)) ?? '');
            }
        }

        return $values;
    }

    /**
     * The built-in texts, shown in the form so the admin sees what applies when a field is empty.
     *
     * @return array<string, array<string, string>>
     */
    public function builtInTexts(): array
    {
        $texts = [];
        foreach (self::LOCALES as $locale) {
            for ($i = 1; $i <= 3; $i++) {
                $texts["onboarding_slide{$i}_title"][$locale] = (string) __("mobile.onboarding.slides.{$i}.title", [], $locale);
                $texts["onboarding_slide{$i}_description"][$locale] = (string) __("mobile.onboarding.slides.{$i}.description", [], $locale);
            }
            $texts['auth_welcome_title'][$locale] = (string) __('mobile.auth_welcome.default_hero_title', [], $locale);
            $texts['auth_welcome_subtitle'][$locale] = (string) __('mobile.auth_welcome.default_hero_subtitle', [], $locale);

            foreach (['terms', 'privacy', 'refund', 'about', 'contact'] as $type) {
                $texts["clinic_default_{$type}"][$locale] = ClinicPolicy::builtInContent($type, null, $locale);
            }
            $texts['platform_privacy'][$locale] = (string) __('legal.privacy_body', [], $locale);
            $texts['platform_terms'][$locale] = (string) __('legal.terms_body', [], $locale);
            $texts['platform_refund'][$locale] = (string) __('legal.refund_body', [], $locale);
            $texts['clinic_default_vacation'][$locale] = (string) __('العيادة في إجازة مؤقتة حالياً. للحالات الطارئة يرجى التوجه لأقرب مركز طبي معتمد.', [], $locale);
            $texts['clinic_default_preparation'][$locale] = $locale === 'ar'
                ? implode("\n", ClinicAppointmentSetting::defaultPreparationInstructions(false)['items'])
                : '';
        }

        return $texts;
    }

    /**
     * Save the submitted texts. Empty fields go back to the built-in text.
     *
     * @param  array<string, mixed>  $input  [key => [locale => text]]
     */
    public function update(array $input): void
    {
        foreach (array_keys(self::FIELDS) as $key) {
            foreach (self::LOCALES as $locale) {
                $value = $input[$key][$locale] ?? '';
                $value = is_string($value) ? trim(str_replace("\r\n", "\n", $value)) : '';
                PlatformSetting::set(self::storageKey($key, $locale), mb_substr(strip_tags($value), 0, self::maxLength($key)));
            }
        }

        PlatformSetting::forgetCache();
    }
}
