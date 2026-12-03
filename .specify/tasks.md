# Tasks: Complete Bilingual Database Content Localization (AR / Nullable EN) & Doctor Settings Toggle

- **Feature Code:** `037-bilingual-database-content`
- **Corresponding Spec:** [spec.md](file:///home/mosaber/laravel_projects/my_clinic/.specify/spec.md)
- **Corresponding Plan:** [plan.md](file:///home/mosaber/laravel_projects/my_clinic/.specify/plan.md)
- **Status:** Implemented & Verified

---

## Phase 1: Database Schema Migrations (Central & Multi-Database Tenant)

- [x] **T1.1** Create Central catalog migration `database/migrations/2026_12_03_000001_add_english_columns_to_central_catalog_tables.php` adding idempotent nullable `*_en` columns to `clinics` (`name_en`, `doctor_name_en`, `description_en`), `specialties` (`name_en`, `description_en`), `features` (`name_en`, `description_en`), `packages` (`name_en`, `description_en`), `app_versions` (`update_title_en`, `update_message_en`), and central `permissions` (`name_en`, `description_en`) if present.
- [x] **T1.2** Create Central clinic policy migration `Modules/Clinic/database/migrations/2026_12_03_000001_add_english_columns_to_central_clinic_policies_table.php` adding idempotent nullable `title_en` and `content_en` to central `clinic_policies`.
- [x] **T1.3** Create Central notification migration `Modules/Notification/database/migrations/2026_12_03_000001_add_english_columns_to_central_notification_tables.php` adding idempotent nullable `*_en` columns to `in_app_banners` (`title_en`, `subtitle_en`, `badge_text_en`), `push_notification_templates` (`name_en`, `title_template_en`, `body_template_en`), `platform_broadcasts` (`title_en`, `message_en`), and central `mobile_patient_notifications` (`title_en`, `message_en`, `action_label_en`).
- [x] **T1.4** Create Tenant clinic migration `Modules/Clinic/database/migrations/tenant/2026_12_03_000001_add_english_columns_to_tenant_clinic_tables.php` adding idempotent nullable `*_en` columns to `clinic_apps`, `branches`, `roles`, `permissions`, `clinic_staff`, `doctor_certificates`, `doctor_awards`, `clinic_policies`, `clinic_store_products`, and `clinic_store_order_items`.
- [x] **T1.5** Create Tenant appointment migration `Modules/Appointment/database/migrations/tenant/2026_12_03_000001_add_english_columns_to_appointment_catalog_tables.php` adding idempotent nullable `*_en` columns to `categories`, `services`, `clinic_appointment_settings` (`vacation_message_en`, `preparation_instructions_en`), and `schedule_exceptions` (`reason_en`).
- [x] **T1.6** Create Tenant video, Q&A, and notification migrations under `Modules/ClinicVideo/database/migrations/tenant/`, `Modules/Patient/database/migrations/tenant/`, and `Modules/Notification/database/migrations/tenant/` adding idempotent nullable `*_en` columns to `video_categories`, `clinic_videos`, `stories`, `qa_categories`, `qa_questions`, and tenant `mobile_patient_notifications`.
- [x] **T1.7** Audit `app/Console/Commands/PrepareNativeAndroidEnvironment.php` to ensure all active module tenant migration paths (`Appointment`, `ClinicVideo`, `Auth`, `Payment`, etc.) match `TenantManager::getTenantMigrationPaths()`.

---

## Phase 2: Core Localization Infrastructure, Middleware & Feature Toggle

- [x] **T2.1** Create `app/Support/LocalizationSanitizer.php` to normalize blank/whitespace strings to `null` (`nullableString`) and filter empty array items cleanly (`nullableArray`).
- [x] **T2.2** Create `app/Traits/HasLocalizedAttributes.php` implementing `localized()`, `localizeForEdit()`, `localizableAttributes()`, `localizedColumns()`, `scopeSelectLocalized()`, and `scopeSearchLocalized()` with automatic `'en' -> '*_en' ?? base_ar` fallback.
- [x] **T2.3** Create `app/Http/Middleware/SetApiLocale.php` to resolve request locale (`?lang=`/`?locale=` -> `Accept-Language` -> user `locale` -> `'ar'`) bounded by `ClinicFeatureService::isMultiLanguageEnabled()`, and register it on `/api` routes in `bootstrap/app.php`.
- [x] **T2.4** Extend `Modules/Clinic/app/Services/ClinicFeatureService.php` with `SETTING_BILINGUAL_CONTENT = 'bilingual_content_enabled'`, `isBilingualContentEnabled(?Clinic $clinic = null): bool` (per-clinic cached lookup in `clinic_settings`), and cache invalidation inside `forgetClinicCaches()`.
- [x] **T2.5** Wire `$bilingualContentEnabled` view sharing / View Composer for `mobile.doctor-admin.*` views cleanly from the active clinic's `ClinicFeatureService::isBilingualContentEnabled()`.

---

## Phase 3: Models & Explicit Query Select Alignment

- [x] **T3.1** Apply `HasLocalizedAttributes`, `$localizable`, `$fillable`, and array `$casts` to Central catalog models (`App\Models\Clinic`, `Specialty`, `Feature`, `Package`, `AppVersion`, `InAppBanner`, `PushNotificationTemplate`, `PlatformBroadcast`, `MobilePatientNotification`).
- [x] **T3.2** Apply `HasLocalizedAttributes`, `$localizable`, `$fillable`, and array `$casts` to Tenant clinic & video models (`ClinicApp`, `Branch`, `Role`, `Permission`, `ClinicStaff`, `DoctorCertificate`, `DoctorAward`, `ClinicPolicy`, `StoreProduct`, `StoreOrderItem`, `VideoCategory`, `ClinicVideo`, `Story`).
- [x] **T3.3** Apply `HasLocalizedAttributes`, `$localizable`, `$fillable`, and `$casts` to Tenant appointment & Q&A models (`Category`, `Service`, `ClinicAppointmentSetting`, `ScheduleException`, `QaCategory`, `QaQuestion`).
- [x] **T3.4** Audit explicit `->select([...])` calls across Services and Controllers for all touched models so every display query includes the corresponding `*_en` columns via `selectLocalized()` / explicit column lists.

---

## Phase 4: Doctor Settings Toggle & Reusable Bilingual Input Components

- [x] **T4.1** Update `DoctorAdminHubService::getSettingsData()` and `updateSettings()` to read/persist `bilingual_content_enabled` (bool, default `false`), `vacation_message_en`, and `auto_reply_text_en` cleanly via `clinic_settings`, `ClinicAppointmentSetting`, and `ClinicFeatureService::forgetClinicCaches()`.
- [x] **T4.2** Add the Bilingual Content card & toggle switch to `resources/views/mobile/doctor-admin/settings.blade.php` (including hidden `value="0"` uncheck guard + informational notice when `multi_language_enabled` is off) plus conditional `vacation_message_en` input.
- [x] **T4.3** Update `Modules/Clinic/app/Http/Controllers/DoctorSettingsController.php` (`getSettings` & settings resource) to expose `bilingual_content_enabled`, `vacation_message_en`, and `auto_reply_text_en`.
- [x] **T4.4** Create `resources/views/components/mobile/localized-input.blade.php` supporting `text`, `textarea`, RTL Arabic base input, conditional nullable LTR English input (`name_en`), and localized optional English hint badge.

---

## Phase 5: Doctor Admin Web & Module Write Surfaces (Conditional UI + Non-Destructive Backend)

- [x] **T5.1** Update Clinic Profile & Branding (`DoctorAdminHubController::updateClinicProfile`, `DoctorAdminHubService::updateClinicProfileData`, `saveBranding`, `clinic-profile.blade.php`, `branding.blade.php`, plus `Modules/Clinic/.../ClinicProfileController` & `ClinicPolicyController`) to validate, display conditionally when `$bilingualContentEnabled` is true, and persist `*_en` non-destructively (clinic & main branch `name_en`, `doctor_name_en`, `description_en`, `address_en`, app `app_name_en`/`store_*_en`, terms/privacy `title_en`/`content_en`).
- [x] **T5.2** Update Staff, Credentials & Branches (`DoctorAdminHubService`, `DoctorAdminHubController`, `staff.blade.php`, `roles.blade.php`, `doctor-certificates.blade.php`, `schedules.blade.php`, `Modules/Clinic/.../BranchController`, `DoctorStaffManagementController`, `ScheduleController`) for `clinic_staff`, `roles`, `doctor_certificates`, `doctor_awards`, `branches`, and `schedule_exceptions` `*_en` fields.
- [x] **T5.3** Update Services & Categories (`DoctorAdminHubController`, `DoctorAdminHubService`, `services-pricing.blade.php`, `service-categories.blade.php`, `Modules/Appointment/.../ServiceController`, `CategoryController`) to manage nullable `title_en`, `estimated_duration_en`, `description_en`, `instructions_en`, and `name_en` inside create/edit modals when bilingual toggle is enabled.
- [x] **T5.4** Update Store, Media, Q&A & Diet Instructions (`store-products.blade.php`, `qa-management.blade.php`, `video-categories.blade.php`, `videos-upload.blade.php`, `stories.blade.php`, `diet-instructions.blade.php`, plus corresponding Controllers/FormRequests in `Modules/ClinicVideo` and `Modules/Patient`) to capture optional `*_en` inputs without overwriting stored translations when disabled.
- [x] **T5.5** Update Super Admin catalog forms & controllers (`resources/views/admin/` & `app/Http/Controllers/Admin/` for `Specialty`, `Feature`, `Package`, `Permission`, `Clinic`, `Branch`, `InAppBanner`, `PushTemplate`, `PlatformBroadcast`, `AppVersion`) to support optional `*_en` inputs.

---

## Phase 6: Patient Read Layer & API Resources Localization

- [x] **T6.1** Update Consumer API Resources (`ClinicProfileResource`, `ClinicAppConfigResource`, `PatientDoctorResource`, `BranchResource`, `PatientBranchResource`, `DoctorBranchesResource`, `RoleResource`, `ServiceResource`, `CategoryResource`, `ScheduleExceptionResource`, `AppointmentResource`, `VideoCategoryResource`, `ClinicVideoResource`, `StoryResource`, `QaQuestionResource`, `MobileBannerResource`, `WorkspaceClinicResource`, `PatientWorkspaceResource`, `AppVersionCheckResource`) to return localized display attributes (`->localized(...)`) and include `*_en` fields on Doctor/Management payloads where applicable.
- [x] **T6.2** Update Patient Mobile View Services (`HomeService`, `BookingService`, `BookingFlowService`, `ClinicStoreService`, `PatientProfileService`, `PatientSubScreensService`, `TelehealthService`, `AppointmentsService`) to resolve all rendered catalog/profile/FAQ/product/policy/care-instruction attributes via `->localized(...)`, search both AR & EN columns via `searchLocalized()`, and snapshot `product_name_en` on store checkout (`clinic_store_order_items`).
- [x] **T6.3** Audit Patient Mobile Blade views under `resources/views/mobile/` (home, doctor-profile, booking, services, store, telehealth, notifications, appointments, profile, plus shared mobile header) so zero raw DB attribute access bypasses localized output.

---

## Phase 7: Automated Tests & Final Verification Gate

- [x] **T7.1** Create `tests/Unit/HasLocalizedAttributesTest.php` covering `'en'` populated, `'en'` null fallback, whitespace-only fallback, `'ar'` strict override, JSON array localization (`features_en`, `hashtags_en`, `preparation_instructions_en`), `selectLocalized()`, and `searchLocalized()`.
- [x] **T7.2** Create `tests/Feature/BilingualContentToggleTest.php` verifying default `false` state, toggling in Doctor Settings, conditional rendering of `*_en` inputs only when ON, non-destructive preservation when toggling OFF and updating AR fields, cross-clinic isolation, unauthorized staff `403`, and write-freeze `503` rejection.
- [x] **T7.3** Create `tests/Feature/BilingualApiLocalizationTest.php`, `tests/Feature/BilingualPatientViewsTest.php`, `tests/Feature/BilingualDoctorWriteFormsTest.php`, `tests/Feature/BilingualDoctorMediaQaStoreTest.php`, and `tests/Feature/BilingualSuperAdminCatalogTest.php` verifying `SetApiLocale`, API Resources, Patient Mobile routes under `ar`/`en` with fallback, Store order snapshot localization, and non-destructive writes.
- [x] **T7.4** Run full verification & regression suites and confirm 100% green pass without modifying unrelated files.
