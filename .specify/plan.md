# Implementation Plan: Complete Bilingual Localization (AR/EN) for Mobile Patient Application

- **Feature Code:** `036-mobile-app-full-i18n-ar-en`
- **Constitution Alignment:** Principles I, VI, VII honored (logical RTL/LTR Tailwind classes, English code comments, decoupled local PHPUnit verification, exhaustive delivery gate).

## Architecture & Strategy
1. **Single Authoritative Dictionary (`lang/ar/mobile.php` & `lang/en/mobile.php`):**
   - Preserve all existing keys under `lang/*/mobile.php` (never breaking existing references or `MobileI18nTest` / `UnifiedAuthLocalizationTest`).
   - Add domain-grouped namespaces for all remaining Mobile Patient modules:
     - `nav` / `drawer` / `header` / `modals` (layout, side-drawer, bottom nav, desktop sidebar, shared error/update modals)
     - `login` / `register` / `auth_extra` (missing role toggle, subtitles, `complete-profile`, terms modal, medical-profile pickers)
     - `onboarding_extra` / `gateway` / `workspace`
     - `home` (expand existing section with greeting, vitals labels, quick actions, health cockpit, banners)
     - `appointments` (tabs, status labels, empty states, upcoming/past/cancelled cards)
     - `booking` (wizard steps, branch/date/slot selectors, patient form, confirmation modal, payment, coupon, Paymob iframe modal, success, reschedule/cancel, appointment-details, queue-tracker, waitlist, certificates, stories, guidelines, doctor-mini-hero)
     - `services` & `notifications` & `doctor_profile` & `errors` / `maintenance` / `clinic_suspended` / `feature_disabled`
     - `profile` (index, edit, blood-pressure, diet-instructions, family-members, lab-reports, medical-history, payment-methods, prescriptions, referral, refill-request, medical record components)
     - `store` (catalog, cart, product-details, orders-history, order-tracking, wishlist-reviews)
     - `telehealth` (chat, qa, pre-call-check, video-call, audio-call + components)
     - `js` / `mock` (missing keys referenced by `t(...)` in `resources/js/mobile/` + replacing non-`t()` hardcoded Arabic UI text)
2. **Blade & Component Transformation Rules:**
   - Replace every visible Arabic text node, `title="..."`, `placeholder="..."`, `aria-label="..."`, `alt="..."`, and Alpine/JS inline string inside `<script>` blocks with `{{ __('mobile.section.key') }}`, `:prop="__('mobile.section.key')"`, or `@js(__('mobile.section.key'))` (safe JSON encoding inside inline `<script>` / Alpine `x-data`).
   - Keep dynamic model values untouched (`$clinic->name`, `$doctor->name`, `$service->title`, `$branch->address`, `$patient->name`, etc.) while translating only static fallback strings (`$clinic?->name ?? __('mobile.common.clinic')`).
   - Convert Blade/HTML comments containing Arabic into concise English where touched, or leave only pure HTML comments out of rendered output (never leaking to rendered HTML).
3. **PHP Patient Service / Controller Label Rules:**
   - Update `HomeService`, `BookingService`, `BookingFlowService`, `ClinicStoreService`, `PatientProfileService`, `PatientSubScreensService`, `TelehealthService`, and `app/Http/Controllers/Mobile/` (Patient controllers) so status labels (`مؤكد`/`Confirmed`), relative date labels (`اليوم`/`Today`, `غداً`/`Tomorrow`), static tab/category/step names, and API/flash UI messages resolve via `__('mobile.*')` using the active request locale.
4. **JavaScript (`resources/js/mobile/`) Rules:**
   - Verify every `t('...')` key resolves in BOTH `lang/ar/mobile.php` and `lang/en/mobile.php` (`window.__translations`).
   - Wrap any raw hardcoded Arabic UI strings outside `t()` (e.g., `toast`, DOM text, error messages, dynamic badges, default placeholders) in `t('mobile....', 'Arabic fallback')` and define both `ar` and `en` dictionary entries.
   - Replace hardcoded Arabic dates/locale strings like `'ar-EG'` inside UI formatters with dynamic locale helper (`getLocale() === 'ar' ? 'ar-EG' : 'en-US'`).

## Consistency Check (Stage 4 Analyze)
- Checked `tests/Feature/MobileI18nTest.php` and `tests/Feature/UnifiedAuthLocalizationTest.php`:
  - `MobileI18nTest` expects `clinicapps.multi_language_enabled` default `false` -> MUST keep `config/clinicapps.php` default `false`.
  - When `en` is enabled, `<html lang="en" dir="ltr">` and `window.__translations = @json(__('mobile'))` automatically ship all new English keys to `i18n.js`!
  - Existing Arabic `assertSee(...)` tests run under default locale `ar`: preserving exact Arabic wording for existing labels guarantees zero test breakage.
- Checked Tailwind directionality: replace `text-right` / `text-left` / `left-*` / `right-*` on touched navigation/drawers/inputs with `text-start` / `text-end` / `rtl:*` / `ltr:*` where visual flipping matters (`side-drawer.blade.php` sliding drawer `end-0` vs `right-0` or directional check).

## Testing & Delivery Gate (Stage 7)
- Write `tests/Feature/MobileFullLocalizationContractTest.php` checking:
  1. 100% key parity between `lang/ar/mobile.php` and `lang/en/mobile.php`, and zero stray Arabic in `lang/en/mobile.php` (except intentional `'arabic' => 'العربية'`).
  2. Static AST/regex scan across all non-doctor-admin Blade files under `resources/views/mobile/`, all files in `resources/views/components/mobile/`, and `resources/js/mobile/` verifying zero hardcoded unlocalized Arabic UI strings remain outside comments / `t()` fallback arguments.
  3. Live HTTP rendering tests (`lang=en`, `multi_language_enabled=true`) across representative screens (`/mobile/login`, `/mobile/register`, `/mobile/home`, `/mobile/booking`, `/mobile/appointments`, `/mobile/services`, `/mobile/profile`, `/mobile/store`, `/mobile/telehealth/qa`, `/mobile/errors/404` or 404/fallback) verifying `<html lang="en" dir="ltr"` and zero raw `mobile.*` keys or Arabic UI leaks.
- Run `MobileI18nTest`, `UnifiedAuthLocalizationTest`, `MobileFullLocalizationContractTest`, and core Patient mobile regression tests.
