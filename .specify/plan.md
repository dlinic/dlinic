# Technical Architecture Plan: Complete Bilingual Database Content Localization (AR / Nullable EN) & Doctor Settings Toggle

- **Feature Code:** `037-bilingual-database-content`
- **Corresponding Spec:** [spec.md](file:///home/mosaber/laravel_projects/my_clinic/.specify/spec.md)
- **Date:** 2026-12-02

---

## 1. Architecture Decision Records (ADRs)

### ADR-1: Schema Pattern — Nullable `*_en` Sibling Columns vs. JSON / Translation Table
We evaluated three database localization architectures against MyClinic's runtime constraints (MySQL multi-database tenancy in production, `:memory:` SQLite in PHPUnit, NativePHP/Android offline-friendly low-memory footprint, and strict column `->select([...])` optimizations):

| Criterion | **Option A: Nullable `*_en` Sibling Columns (CHOSEN)** | Option B: Single JSON Column (`spatie/laravel-translatable`) | Option C: Polymorphic `translations` Pivot Table |
| :--- | :--- | :--- | :--- |
| Backward Compatibility | **100% Zero-Breakage** — Existing AR columns (`name`, `title`, etc.) stay scalar strings; zero existing data migration needed | High Risk — Converting scalar `string` columns to `json` breaks existing raw queries, tests, `LIKE` searches, and factories | Medium — Scalar base intact, but adds extra JOIN/eager-load on every model query |
| Nullable EN Requirement | **Native** — `*_en` columns default to `NULL`; AR-only clinics store zero extra payload | Stores `{"ar": "..."}` JSON wrapper on every row even for AR-only clinics | Needs sparse rows + eager loading |
| Multi-DB & SQLite Parity | Identical DDL/SQL (`VARCHAR`/`TEXT NULL`) across MySQL & SQLite (`phpunit.xml`) | MySQL `JSON_EXTRACT` vs SQLite JSON behavior diverges in search/sorting | Extra cross-table joins inside per-clinic SQLite/MySQL DBs |
| Memory / `select()` Impact | Zero extra queries or joins; fits existing `->select(['id', 'name', 'name_en'])` optimization | Deserializes full JSON array on every row hydration | Increases N+1 risk & RAM usage across list endpoints |
| Order Snapshots | Clean scalar column `clinic_store_order_items.product_name_en` | Requires nested JSON snapshot keys | Breaks immutability if catalog row deleted |

**Decision:** Adopt **Option A — Nullable `*_en` Sibling Columns** across relational tables, and sibling `_en` keys inside existing schema-flexible JSON structures (`clinic_settings`, `clinic_appointment_settings.preparation_instructions_en`, `clinic_store_products.features_en`, `clinic_videos.hashtags_en`, `qa_questions.tags_en`, and `patients.notes['care_instructions']`).

---

### ADR-2: Two-Layer Feature Governance & Non-Destructive Toggle Behavior
1. **Layer 1 — Platform Language Switch (`CLINIC_MULTI_LANGUAGE_ENABLED`):**
   - Controlled via `config('clinicapps.multi_language_enabled')` / `ClinicFeatureService::isMultiLanguageEnabled()`.
   - Governs whether **end users (patients & guests)** can switch UI locale (`SetMobileLocale`, `SetApiLocale`, `LocaleController`).
2. **Layer 2 — Clinic Bilingual Content Toggle (`bilingual_content_enabled`):**
   - Stored per clinic in `clinic_settings` (`key = 'bilingual_content_enabled'` AND hydrated into `DoctorAdminHubService::getSettingsData()` + `DoctorSettingsController::getSettings()`).
   - Default value: `false` (Arabic-only form experience).
   - Governs whether **Doctor Admin & Clinic Management UIs** display extra nullable English (`*_en`) inputs.
   - **Non-Destructive Toggle Rule:** Disabling `bilingual_content_enabled` hides the `*_en` UI inputs and omits unrendered inputs from HTML POST payloads. Backend update handlers MUST update `*_en` fields **only if present in the validated payload AND (`array_key_exists('..._en', $validated)` when bilingual is enabled or explicitly sent via JSON API)**, preventing accidental clearing (`NULL` overwrite) of previously translated records during routine Arabic edits.

---

### ADR-3: API Locale Resolution & Backward-Compatible Serialization
Remember `SetMobileLocale` in `bootstrap/app.php` is currently attached ONLY to `routes/mobile.php` and `routes/dlinic.php`—not to `/api/*` routes.
- **Add `App\Http\Middleware\SetApiLocale`:** Runs on stateful/stateless API route groups (registered in `bootstrap/app.php` API middleware stack).
  - Precedence when `ClinicFeatureService::isMultiLanguageEnabled()` is `true`:
    1. Explicit query parameter (`?lang=en|ar` or `?locale=en|ar`)
    2. `Accept-Language` HTTP header (normalized primary subtag `'ar'` or `'en'`)
    3. Authenticated user's persisted `locale` (`Patient` / `ClinicStaff` / `User`)
    4. Default `'ar'`
  - When `isMultiLanguageEnabled()` is `false`: strictly sets `App::setLocale('ar')`.
- **Two Output Shapes for API Resources:**
  1. **Patient / Consumer APIs** (`ServiceResource`, `CategoryResource`, `BranchResource`, `PatientBranchResource`, `PatientDoctorResource`, `ClinicAppConfigResource`, `ClinicVideoResource`, `StoryResource`, `VideoCategoryResource`, `QaQuestionResource`, `MobileBannerResource`, `RoleResource`, `AppointmentResource`): Resolve standard keys (`title`, `name`, `description`, `address`, `instructions`, `bio`, `answer`, etc.) via `$this->localized('attribute')` so existing Flutter/native clients display translated content automatically without schema breaking changes.
  2. **Doctor Management / Editing APIs** (`DoctorSettingsController`, `ClinicProfileResource`, `ServiceController`, `CategoryController`, `BranchController`, `ClinicPolicyController`, `StaffQaController`, `DoctorAdminHubController`): Return localized primary display attributes **plus** explicit `*_en` editing keys (e.g., `'title' => $this->localized('title')`, `'title_ar' => $this->title`, `'title_en' => $this->title_en`) whenever bilingual management is enabled or explicitly requested for edit forms.

---

## 2. Database Migration & Multi-Tenancy Rollout Design

### 2.1 Central Database Migrations
Place idempotent migrations (`Schema::hasTable(...) && ! Schema::hasColumn(...)`) in:
1. `database/migrations/2026_12_xx_000001_add_english_columns_to_central_catalog_tables.php`
   - `clinics`: `name_en` (`string(255)` nullable after `name`), `doctor_name_en` (`string(255)` nullable after `doctor_name`), `description_en` (`text` nullable after `description`)
   - `specialties`: `name_en` (`string(255)` nullable), `description_en` (`text` nullable)
   - `features`: `name_en` (`string(255)` nullable), `description_en` (`text` nullable)
   - `packages`: `name_en` (`string(255)` nullable), `description_en` (`text` nullable)
   - `permissions`: `name_en` (`string(255)` nullable), `description_en` (`text` nullable) — if present in central DB
   - `app_versions`: `update_title_en` (`string(255)` nullable), `update_message_en` (`text` nullable)
2. `Modules/Clinic/database/migrations/2026_12_xx_000001_add_english_columns_to_central_clinic_policies_table.php`
   - `clinic_policies` (Central fallback copy): `title_en` (`string(255)` nullable), `content_en` (`longText` nullable)
3. `Modules/Notification/database/migrations/2026_12_xx_000001_add_english_columns_to_central_notification_tables.php`
   - `in_app_banners`: `title_en` (`string(255)` nullable), `subtitle_en` (`string(255)` nullable), `badge_text_en` (`string(255)` nullable)
   - `push_notification_templates`: `name_en` (`string(255)` nullable), `title_template_en` (`string(255)` nullable), `body_template_en` (`text` nullable)
   - `platform_broadcasts`: `title_en` (`string(255)` nullable), `message_en` (`text` nullable)
   - `mobile_patient_notifications` (central shared DB): `title_en` (`string(180)` nullable), `message_en` (`text` nullable), `action_label_en` (`string(80)` nullable)

### 2.2 Tenant Database Migrations (Picked Up Automatically by `TenantManager::getTenantMigrationPaths()`)
Place idempotent migrations under each owning module's `database/migrations/tenant/`:
1. `Modules/Clinic/database/migrations/tenant/2026_12_xx_000001_add_english_columns_to_tenant_clinic_tables.php`
   - `clinic_apps`: `app_name_en` (`string` nullable), `store_description_en` (`text` nullable), `store_keywords_en` (`text` nullable)
   - `branches`: `name_en` (`string` nullable), `address_en` (`text` nullable)
   - `roles`: `name_en` (`string` nullable)
   - `permissions`: `name_en` (`string` nullable), `description_en` (`text` nullable)
   - `clinic_staff`: `name_en` (`string` nullable), `title_en` (`string` nullable), `specialty_en` (`string` nullable), `featured_certificate_en` (`string` nullable), `memberships_en` (`text` nullable), `bio_en` (`text` nullable)
   - `doctor_certificates`: `name_en` (`string` nullable), `institution_en` (`string` nullable)
   - `doctor_awards`: `title_en` (`string` nullable), `organization_en` (`string` nullable)
   - `clinic_policies`: `title_en` (`string` nullable), `content_en` (`longText` nullable)
   - `clinic_store_products`: `name_en` (`string(160)` nullable), `category_en` (`string(100)` nullable), `description_en` (`text` nullable), `features_en` (`json` nullable)
   - `clinic_store_order_items`: `product_name_en` (`string(160)` nullable)
2. `Modules/Appointment/database/migrations/tenant/2026_12_xx_000001_add_english_columns_to_appointment_catalog_tables.php`
   - `categories`: `name_en` (`string` nullable)
   - `services`: `title_en` (`string` nullable), `estimated_duration_en` (`string` nullable), `description_en` (`text` nullable), `instructions_en` (`text` nullable)
   - `clinic_appointment_settings`: `vacation_message_en` (`text` nullable), `preparation_instructions_en` (`json` nullable)
   - `schedule_exceptions`: `reason_en` (`string` nullable)
3. `Modules/ClinicVideo/database/migrations/tenant/2026_12_xx_000001_add_english_columns_to_clinic_video_tables.php`
   - `video_categories`: `name_en` (`string` nullable)
   - `clinic_videos`: `title_en` (`string` nullable), `description_en` (`text` nullable), `hashtags_en` (`json` nullable)
   - `stories`: `title_en` (`string` nullable)
4. `Modules/Patient/database/migrations/tenant/2026_12_xx_000001_add_english_columns_to_qa_tables.php`
   - `qa_categories`: `name_en` (`string` nullable)
   - `qa_questions`: `question_en` (`string` nullable), `details_en` (`text` nullable), `answer_en` (`text` nullable), `doctor_note_en` (`text` nullable), `tags_en` (`json` nullable)
5. `Modules/Notification/database/migrations/tenant/2026_12_xx_000001_add_english_columns_to_tenant_notifications_table.php`
   - `mobile_patient_notifications`: `title_en` (`string(180)` nullable), `message_en` (`text` nullable), `action_label_en` (`string(80)` nullable)

### 2.3 Tenancy Rollout Verification
- Verified against `App\Console\Commands\TenantsMigrateCommand` and `App\Services\Tenancy\TenantManager::getTenantMigrationPaths()`: all `Modules/*/database/migrations/tenant/` paths execute cleanly across every clinic DB during `php artisan tenants:migrate`.
- Verified `App\Services\Tenancy\TenantDatabaseMigrationService`: no new tables are added, and column-for-column promotion (`copyTableRows`) copies nullable `*_en` columns dynamically when schemas match on source and target DBs.
- Also verify `app/Console/Commands/PrepareNativeAndroidEnvironment.php` includes all active module tenant migration paths (`Modules/Appointment/database/migrations/tenant`, `Modules/ClinicVideo/database/migrations/tenant` — gap check during implementation).

---

## 3. Core Localization Infrastructure Design

### 3.1 `App\Traits\HasLocalizedAttributes`
Location: `app/Traits/HasLocalizedAttributes.php`
Capabilities:
1. **`localized(string $attribute, ?string $locale = null, mixed $fallback = null): mixed`**
   - Normalizes `$locale = $locale ?? app()->getLocale()` (`'en'` vs `'ar'`).
   - When `$locale === 'en'`:
     - Reads `$enValue = $this->getAttribute("{$attribute}_en")`.
     - If `is_string($enValue)`: returns `trim($enValue)` when `trim($enValue) !== ''`.
     - If `is_array($enValue)`: returns `$enValue` when non-empty.
   - Falls back cleanly to `$this->getAttribute($attribute) ?? $fallback`.
2. **`localizeForEdit(string $attribute): array`**
   - Returns `['ar' => $this->getAttribute($attribute), 'en' => $this->getAttribute("{$attribute}_en")]`.
3. **`localizedColumns(array $columns): array` / `scopeSelectLocalized(Builder $query, array $columns): Builder`**
   - Automatically expands localizable columns declared via `$model->localizableAttributes()` (e.g. `['title', 'description']` -> appends `'title_en'`, `'description_en'` ONLY when present in `$columns`), preserving the project's strict explicit-`select([...])` RAM optimization rule!
4. **`scopeSearchLocalized(Builder $query, string $term, array $columns): Builder`**
   - Searches both `{$col} LIKE ?` AND `{$col}_en LIKE ?` so searching in Arabic OR English returns matching rows regardless of current UI language.
5. **Input Sanitization Helper (`App\Support\LocalizationSanitizer::nullableString(?string $value): ?string` & `nullableArray(?array $items): ?array`):**
   - Converts blank/whitespace-only English inputs (`"   "`, `""`) to `null` before persistence.

### 3.2 Shared Trait Adoption & Model Updates
Add `use HasLocalizedAttributes;` + explicit `$localizable = [...]` property + update `$fillable` & `$casts` on every Tier A & Tier B model (`App\Models\*` aliases inherit automatically):
- `Clinic`, `ClinicApp`, `Branch`, `ClinicStaff`, `DoctorCertificate`, `DoctorAward`, `ClinicPolicy`, `Role`, `Permission`, `StoreProduct`, `StoreOrderItem`
- `Category`, `Service`, `ClinicAppointmentSetting`, `ScheduleException`
- `VideoCategory`, `ClinicVideo`, `Story`
- `QaCategory`, `QaQuestion`
- `Specialty`, `Feature`, `Package`, `InAppBanner`, `PushNotificationTemplate`, `PlatformBroadcast`, `AppVersion`, `MobilePatientNotification`

### 3.3 `clinic_settings` Key & Service Resolution
In `Modules\Clinic\Services\ClinicFeatureService` (aliased by `App\Services\Admin\ClinicFeatureService`) and `App\Services\Mobile\DoctorAdminHubService`:
- Constant key: `public const SETTING_BILINGUAL_CONTENT = 'bilingual_content_enabled';`
- **Method `ClinicFeatureService::isBilingualContentEnabled(?Clinic $clinic = null): bool`:**
  - Resolves clinic (explicit `$clinic`, active tenant scope, or `false`).
  - Reads `clinic_settings` key `bilingual_content_enabled` (cached per clinic: `"clinic_{$clinicId}_bilingual_content_enabled"`, defaulting to `false`).
  - Falls back to `doctor_settings['bilingual_content_enabled']` if stored via `DoctorAdminHubService::setClinicState`.
  - Invalidated inside `ClinicFeatureService::forgetClinicCaches(...)` whenever Doctor Settings updates.
- **`DoctorAdminHubService::getSettingsData()`:**
  - Includes `'bilingual_content_enabled' => false` in `$defaultSettings`, reads persisted boolean cleanly, also hydrates `'vacation_message_en'` and `'auto_reply_text_en'` (default `null`), and exposes `'multi_language_enabled' => app(ClinicFeatureService::class)->isMultiLanguageEnabled()`.
- **`DoctorAdminHubService::updateSettings(array $input)`:**
  - Adds `'bilingual_content_enabled' => ['type' => 'bool']`, `'vacation_message_en' => ['type' => 'nullable_string', 'max' => 500]`, `'auto_reply_text_en' => ['type' => 'nullable_string', 'max' => 500]` to `$allowlist`.
  - When updating `ClinicAppointmentSetting`, persists `vacation_message_en` only if key exists in `$input` (`array_key_exists('vacation_message_en', $input)`), preserving existing DB value otherwise.
  - Updates standalone `clinic_settings` row `key = 'bilingual_content_enabled'` alongside `doctor_settings` JSON and calls `ClinicFeatureService::forgetClinicCaches($clinic->id, $clinic->slug)`.

---

## 4. UI / UX Architecture (Doctor Admin, Patient Views, Super Admin)

### 4.1 Doctor Settings Card (`resources/views/mobile/doctor-admin/settings.blade.php`)
Add a dedicated high-clarity settings card in `settings.blade.php`:
- **Title:** دعم المحتوى باللغتين (عربي / إنجليزي) (`translate` Material icon)
- **Subtitle:** تفعيل حقول إدخال اختيارية باللغة الإنجليزية لجميع بيانات العيادة والخدمات والمحتوى (يظل الإنجليزي اختيارياً، وعند تركه فارغاً يظهر النص العربي تلقائياً)
- **Toggle Switch:** `name="bilingual_content_enabled"` (`value="1"`), unchecked by default unless enabled.
- **Hidden Checkbox Uncheck Guard:** Since unchecked HTML checkboxes do not appear in standard form POST unless handled cleanly (like existing checkboxes in `settings.blade.php` — remember `updateSettings` should handle checkbox presence on form save or include `<input type="hidden" name="bilingual_content_enabled" value="0">` before checkbox!). Explicitly using hidden `0` + checkbox `1` prevents stale `"true"` state when the doctor unchecks the switch!
- **Status Notice Banner:**
  - When `bilingual_content_enabled` is ON AND platform `CLINIC_MULTI_LANGUAGE_ENABLED` is `false`, show an informative amber pill: *"وضع الإدخال ثنائي اللغة مُفعل — يمكنك إدخال الترجمة الإنجليزية وحفظها الآن، وسيظهر للمرضى فور تفعيل تعدد اللغات على مستوى المنصة."*

### 4.2 Reusable Bilingual Input Component (`resources/views/components/mobile/localized-input.blade.php`)
A single shared Blade component matching MyClinic's Tailwind + RTL theme design (`clinic-bg-subtle`, `clinic-border`, `clinic-text`, `clinic-primary`):
- **Props:** `name`, `label`, `type` (`text` | `textarea`), `valueAr`, `valueEn`, `required` (`bool`), `placeholderAr`, `placeholderEn`, `bilingual` (`bool`, defaults to shared view variable `$bilingualContentEnabled`), `maxlength`, `rows`, `id`.
- **When `$bilingual === false`:** Renders ONLY the clean Arabic input `<input name="{{ $name }}" ...>` (exact visual parity with current Arabic-only forms).
- **When `$bilingual === true`:** Renders:
  1. Primary Arabic `<input name="{{ $name }}" ...>` labeled with `(AR)` pill badge (`dir="rtl"`).
  2. Secondary optional English `<input name="{{ $name }}_en" dir="ltr" text-start ...>` labeled `{{ $label }} (English - اختياري)` with muted hint `"يُترك فارغاً لاستخدام النص العربي تلقائياً"`.
- For Alpine/JS dynamic modals (create/edit modals in `services-pricing`, `service-categories`, `qa-management`, `store-products`, `doctor-certificates`, `video-categories`, `videos-upload`, `stories-upload`, `roles`, `schedules`), inject:
  ```blade
  @php $bilingual = $bilingualContentEnabled ?? false; @endphp
  ```
  and wrap modal `*_en` inputs cleanly in `@if($bilingual)` containers populated inside JS edit handlers (`document.getElementById('edit_title_en').value = item.title_en ?? ''`).

### 4.3 Doctor & Admin Editing Surfaces to Wire
- **Mobile Doctor Admin (`resources/views/mobile/doctor-admin/` & `DoctorAdminHubController` + `DoctorAdminHubService`):**
  1. `settings.blade.php`: Master toggle + `vacation_message_en` + `auto_reply_text_en` + `preparation_instructions_en` (if managed via API/settings).
  2. `clinic-profile.blade.php`: Clinic `name_en`, `doctor_name_en`, `description_en`, main branch `address_en`, and inline multi-branch edit fields (`name_en`, `address_en`) + `DoctorAdminHubController::updateClinicProfile` validation & non-destructive save.
  3. `branding.blade.php`: `clinic_apps.app_name_en`, `store_description_en`, `store_keywords_en`.
  4. `doctor-certificates.blade.php`: Doctor credentials (`title_en`, `specialty_en`, `featured_certificate_en`, `memberships_en`, `bio_en`), `doctor_certificates` (`name_en`, `institution_en`), `doctor_awards` (`title_en`, `organization_en`).
  5. `services-pricing.blade.php` & `service-categories.blade.php`: `services` (`title_en`, `estimated_duration_en`, `description_en`, `instructions_en`) & `categories` (`name_en`).
  6. `schedules.blade.php`: Branch fields & `schedule_exceptions` (`reason_en`).
  7. `staff.blade.php` & `roles.blade.php`: Staff `name_en`, `title_en`, `specialty_en`, `bio_en`, Custom Roles `name_en`.
  8. `video-categories.blade.php`, `videos-upload.blade.php`, `stories-upload.blade.php`: Category `name_en`, Video `title_en`, `description_en`, `hashtags_en`, Story `title_en`.
  9. `qa-management.blade.php`: QA category `name_en`, Question/FAQ `question_en`, `details_en`, `answer_en`, `doctor_note_en`, `tags_en`.
  10. `store-products.blade.php`: Product `name_en`, `category_en`, `description_en`, `features_en`.
  11. `diet-instructions.blade.php`: Care instruction `title_en`, `summary_en`, `tips_en`, `category_en`.
  12. Policies controller/UI (`ClinicPolicyController`): Terms & Privacy Policy `title_en`, `content_en`.
- **Super Admin Web Panel (`resources/views/admin/` & `App\Http\Controllers\Admin\*`):**
  - Always expose nullable `*_en` inputs (optional) cleanly under `resources/views/admin/` for `specialties`, `features`, `packages`, `permissions`, `clinics`, `branches`, `banners`, `push_templates`, `broadcasts`, `app_versions` so platform administrators can populate central bilingual catalogs regardless of an individual clinic toggle.

### 4.4 Patient Mobile Read Layer (`app/Services/Mobile/` & `resources/views/mobile/`)
Update all Patient Mobile read paths to call `->localized(...)` instead of raw column access, and pass expanded columns through `select()`:
- `HomeService` (clinic hero name/description, doctor name/title/specialty, branches, featured services/banners)
- `BookingService` & `BookingFlowService` (branches, services, categories, vacation_message, preparation_instructions, schedule_exceptions)
- `ClinicStoreService` (products name/category/description/features + checkout `product_name_en` snapshot + order history localization)
- `PatientProfileService` & `PatientSubScreensService` (clinic info, policies/terms/privacy, notifications, diet instructions `title_en`/`summary_en`/`tips_en`)
- `TelehealthService` (video consultation labels, Q&A FAQs, videos, stories, doctor profile)
- `AppointmentsService` (service title, category name, branch name & address)
- Direct view bindings (`doctor-profile.blade.php`, `store/`, `services/`, `booking/`, `telehealth/`, `notifications/`) verified to read resolved localized attributes rather than bypassing via raw SQL/unlocalized columns.

---

## 5. Validation, Security & Integrity Controls
1. **Non-Destructive Update Pattern (FormRequests & Services):**
   ```php
   // Only mutate EN columns when explicitly supplied in validated payload
   foreach (['title_en', 'estimated_duration_en', 'description_en', 'instructions_en'] as $enKey) {
       if (array_key_exists($enKey, $validated)) {
           $payload[$enKey] = LocalizationSanitizer::nullableString($validated[$enKey]);
       }
   }
   ```
   Prevents accidental erasure when `bilingual_content_enabled` is `false` or when a partial PATCH request omits `*_en`.
2. **Permission & Cross-Tenant Guards:**
   - Every Doctor Hub action enforces `EnsureDoctorAdminAccess`, `staff.permission:*` (`manage_clinic_settings`, `manage_services`, etc.), `EnsureTokenMatchesClinicWorkspace`, and `clinic_id` scoping (`withoutGlobalScopes()->where('clinic_id', $clinic->id)` where global scopes are bypassed).
   - `ProtectClinicRequestWrites` + `RejectWritesDuringMigration` (`write_frozen_at`) automatically guard all clinic writes including `bilingual_content_enabled` and central `clinics.*_en` updates.
3. **Cache Invalidation Discipline:**
   - Whenever `bilingual_content_enabled` or `clinics.*_en` or `clinic_policies.*_en` change, call `ClinicFeatureService::forgetClinicCaches($clinic->id, $clinic->slug)` + clear banner/config caches so patient/mobile APIs reflect updates immediately.
4. **Anti-Fabrication Rule:**
   - Zero machine-translation mocks or synthetic English strings inserted into DB columns. Empty `*_en` remains `null` in DB and falls back strictly to real Arabic DB data at render/serialization time.

---

## 6. Automated Verification Strategy (`php artisan test`)
Run decoupled PHPUnit test suites (no ADB/APK rebuilds during implementation):
1. **Unit Tests (`tests/Unit/HasLocalizedAttributesTest.php`):**
   - `'en'` with populated `*_en` -> returns English.
   - `'en'` with `null` or whitespace `"   "` `*_en` -> falls back cleanly to Arabic.
   - `'ar'` even when `*_en` exists -> strictly returns Arabic.
   - JSON array localization (`features` / `features_en`, `hashtags` / `hashtags_en`, `preparation_instructions` / `preparation_instructions_en`).
   - `selectLocalized` and `scopeSearchLocalized` (matching Arabic & English terms).
2. **Feature Tests — Settings Toggle & Non-Destructive Edit (`tests/Feature/BilingualContentToggleTest.php`):**
   - Default clinic `bilingual_content_enabled === false`; Doctor Admin pages hide `*_en` inputs.
   - Authorized doctor toggles `bilingual_content_enabled = true` -> persisted per clinic in `clinic_settings`; Doctor Admin forms now display nullable `*_en` inputs.
   - Unauthorized staff (missing `manage_clinic_settings`) or cross-clinic IDOR -> `403`/`404`.
   - Write-freeze active clinic -> `423 Locked`.
   - Non-destructive test: save `Service` with `title_en = "Dental Checkup"`, disable toggle (`false`), update `price` from `200` to `250` -> `title_en` remains `"Dental Checkup"` in DB!
3. **Feature Tests — API & Patient Read Fallback (`tests/Feature/BilingualApiAndPatientViewsTest.php`):**
   - `SetApiLocale`: `?lang=en`, `Accept-Language: en`, and `CLINIC_MULTI_LANGUAGE_ENABLED=false` override (`'ar'`).
   - Patient Web views (`home`, `doctor-profile`, `booking`, `store`, `telehealth`) and API Resources (`ServiceResource`, `CategoryResource`, `BranchResource`, `ClinicAppConfigResource`, `PatientDoctorResource`, `ClinicVideoResource`, `QaQuestionResource`, `MobileBannerResource`) return English translations when populated and fallback cleanly to Arabic when `null`.
4. **Existing Regression Suite:**
   - Re-run `MobileI18nTest`, `MobileFullLocalizationContractTest`, `DoctorAdminSettingsApiTest`, and `ClinicIsolation*` suites to ensure 100% pass rate with zero broken contracts.
