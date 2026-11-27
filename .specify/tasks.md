# Tasks: Complete Bilingual Localization (AR/EN) for Mobile Patient Application

- **Feature Code:** `036-mobile-app-full-i18n-ar-en`

## Phase 1: Shared Chrome, Auth, Onboarding, Gateway, Home & System Screens
- [x] T001 Audit and complete `lang/ar/mobile.php` and `lang/en/mobile.php` keys + fix missing translations in `resources/views/mobile/auth/*`, `onboarding/*`, `gateway/*`, `workspace/*`, `errors/*`, `maintenance.blade.php`, `clinic-suspended.blade.php`, `feature-disabled.blade.php`, `foundation.blade.php`, `ui-kit.blade.php`, and `doctor-profile.blade.php`
- [x] T002 Translate remaining static Arabic strings and RTL/LTR drawer/header rules across `resources/views/mobile/home.blade.php` and shared navigation/modal components (`components/mobile/layout.blade.php`, `header.blade.php`, `inner-header.blade.php`, `preauth-header.blade.php`, `bottom-nav.blade.php`, `side-drawer.blade.php`, `app-update-modal.blade.php`, `app-version.blade.php`, `pulse-loader.blade.php`, `desktop-screens-sidebar.blade.php`, `language-switcher*`, `ui/*`, `auth/*`)

## Phase 2: Appointments, Booking, Services & Notifications
- [x] T003 Localize `resources/views/mobile/appointments/index.blade.php` and `resources/views/components/mobile/appointments/*` (tabs, empty state, upcoming/past/cancelled cards)
- [x] T004 Localize `resources/views/mobile/services/index.blade.php`, `notifications/index.blade.php`, and `components/mobile/services/*`
- [x] T005 Localize all Booking views (`resources/views/mobile/booking.blade.php` & `resources/views/mobile/booking/*.blade.php`) and all Booking components (`resources/views/components/mobile/booking/**`)

## Phase 3: Patient Profile & Medical Records
- [x] T006 Localize `resources/views/mobile/profile/index.blade.php`, `edit.blade.php`, `payment-methods.blade.php`, `referral.blade.php`, `family-members.blade.php`, and `blood-pressure.blade.php`
- [x] T007 Localize `resources/views/mobile/profile/diet-instructions.blade.php`, `lab-reports.blade.php`, `medical-history.blade.php`, `prescriptions.blade.php`, and `refill-request.blade.php`
- [x] T008 Localize all Profile Blade components under `resources/views/components/mobile/profile/**`

## Phase 4: Store & Telehealth (Chat, QA, Pre-Call, Audio & Video)
- [x] T009 Localize all Store views (`resources/views/mobile/store/*.blade.php`) and store components (if any)
- [x] T010 Localize all Telehealth views (`resources/views/mobile/telehealth/*.blade.php`)
- [x] T011 Localize all Telehealth components (`resources/views/components/mobile/telehealth/**`)

## Phase 5: Mobile JavaScript & Patient View-Model Services/Controllers
- [x] T012 Audit and localize all `resources/js/mobile/**` files (`services/*`, `pages/*`, `app.js`, `mocks/clinicMockData.js`) so every static UI string uses `t(...)`, every `t()` key exists in both `ar` & `en`, and locale-aware date/text formatting adapts to `getLocale()`
- [x] T013 Localize static UI labels (status labels, relative dates, default category/section/toast/error labels) in Patient services (`HomeService`, `BookingService`, `BookingFlowService`, `ClinicStoreService`, `PatientProfileService`, `PatientSubScreensService`, `TelehealthService`) and Patient Mobile controllers

## Phase 6: Automated Verification & Exhaustive Delivery Gate
- [x] T014 Create `tests/Feature/MobileFullLocalizationContractTest.php` testing AR/EN dictionary parity, zero stray hardcoded static Arabic UI text across Mobile Patient views/components/JS, and multi-screen English rendering
- [x] T015 Update all `.specify/tasks.md` checkboxes and run full i18n + Patient Mobile regression test suites via `php artisan test --compact`
