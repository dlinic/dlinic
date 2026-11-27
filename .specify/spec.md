# Specification: Complete Bilingual Localization (AR/EN) for Mobile Patient Application

- **Feature Code:** `036-mobile-app-full-i18n-ar-en`
- **Created:** 2026-11-27
- **Status:** Ready for Implementation

## 1. Problem Statement
While MyClinic already has an i18n foundation (`SetMobileLocale`, `LocaleController`, `resources/js/mobile/services/i18n.js`, `window.__translations = @json(__('mobile'))`, and partial translations in `lang/ar/mobile.php` & `lang/en/mobile.php`), roughly 200+ Patient Mobile Blade views/components, JavaScript modules under `resources/js/mobile/`, and Patient view-model services/controllers under `app/Services/Mobile/` and `app/Http/Controllers/Mobile/` still contain hardcoded Arabic static UI text, labels, placeholders, aria-labels, empty states, and status badges. When switching the mobile app to English (`?lang=en` / `/mobile/locale`), users encounter mixed Arabic and English interfaces.

## 2. Scope Boundaries
- **In Scope:**
  - All static UI strings (titles, headings, buttons, labels, hints, validation/toast copy, modals, empty states, tabs, static date/status labels, aria-labels, JS strings) across:
    1. All Patient & Shared Mobile Blade views under `resources/views/mobile/` (excluding `resources/views/mobile/doctor-admin/`, plus all Auth, Onboarding, Gateway, Home, Appointments, Booking, Store, Profile, Telehealth, Services, Notifications, Workspace, Error/Maintenance pages).
    2. All Mobile Blade components under `resources/views/components/mobile/`.
    3. All Mobile JavaScript files under `resources/js/mobile/`.
    4. Patient-facing static UI labels prepared in `app/Services/Mobile/` and `app/Http/Controllers/Mobile/` (excluding Doctor Admin Hub and excluding dynamic database entity fields).
    5. Complete, mirrored `lang/ar/mobile.php` and `lang/en/mobile.php` dictionaries.
- **Out of Scope:**
  - Database-stored content (clinic names, doctor names, patient names, service names/descriptions, branch names/addresses, FAQ questions/answers from DB, user notes, chat messages, stored prescriptions/lab report titles).
  - `resources/views/mobile/doctor-admin/` screens and `resources/views/admin/` Super Admin screens (separate phases/scopes).
  - Changing the default `CLINIC_MULTI_LANGUAGE_ENABLED=false` behavior tested by `MobileI18nTest`.

## 3. Functional Requirements
- **US-1 (Dictionary Parity):** `lang/ar/mobile.php` and `lang/en/mobile.php` MUST have identical nested key structures covering every static string across all Patient Mobile sections (`common`, `navigation`, `auth`, `onboarding`, `gateway`, `home`, `appointments`, `booking`, `services`, `notifications`, `profile`, `store`, `telehealth`, `workspace`, `errors`, `js`).
- **US-2 (Zero Hardcoded Static Arabic in Mobile Views & Components):** Every visible static label, heading, button, placeholder, tooltip, `aria-label`, and status text in Patient Mobile Blade views and components MUST be resolved through `__('mobile.*')` (or `@lang`), with zero leaked Arabic text when `app()->getLocale() === 'en'`.
- **US-3 (JS Localization Completeness):** Every `t('...', ...)` key used across `resources/js/mobile/` MUST exist in both `lang/ar/mobile.php` and `lang/en/mobile.php`, and any remaining hardcoded Arabic UI copy in `resources/js/mobile/` MUST resolve via `t(...)`.
- **US-4 (View-Model / Controller Static Labels):** Static labels built in `HomeService`, `BookingService`, `BookingFlowService`, `ClinicStoreService`, `PatientProfileService`, `PatientSubScreensService`, `TelehealthService`, and corresponding Mobile controllers MUST use `__('mobile.*')` instead of hardcoded Arabic strings.
- **US-5 (Bidirectional Layout Safety):** Views and components touched MUST preserve RTL (`dir="rtl"`) and LTR (`dir="ltr"`) cleanliness using logical classes (`text-start`, `ms-`, `me-`, `ps-`, `pe-`, `start-`, `end-`) and directional icon handling where appropriate.

## 4. Edge Cases & Acceptance Criteria
- Keeping exact existing Arabic phrasing in `lang/ar/mobile.php` where existing `tests/Feature/*` assert Arabic substrings (`assertSee(...)`) under default `'ar'` locale so zero existing tests regress.
- `lang/en/mobile.php` MUST contain zero accidental Arabic characters except explicit language switcher labels (`'arabic' => 'العربية'`).
- Dedicated `MobileFullLocalizationContractTest` MUST verify:
  1. Key-for-key structural parity between `lang/ar/mobile.php` and `lang/en/mobile.php`, plus zero untranslated Arabic values in `lang/en/mobile.php`.
  2. Automated static scan confirming zero hardcoded visible Arabic UI strings in `resources/views/mobile/` (excluding `doctor-admin`), `resources/views/components/mobile/`, and `resources/js/mobile/` outside HTML/JS comments and fallback arguments inside `t()`.
  3. Rendering key Patient Mobile routes under `en` (`clinicapps.multi_language_enabled = true`) outputs `lang="en" dir="ltr"` and zero stray static Arabic text, while `ar` preserves full Arabic UI.
  4. `MobileI18nTest` and existing Mobile Patient Feature tests pass 100%.
