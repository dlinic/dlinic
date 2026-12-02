# Specification: Complete Bilingual Database Content Localization (AR / Nullable EN) & Doctor Settings Toggle

- **Feature Code:** `037-bilingual-database-content`
- **Created:** 2026-12-02
- **Status:** Drafted & Planned (Implementation Pending User Approval)
- **Depends On:** `036-mobile-app-full-i18n-ar-en` (Static UI AR/EN Dictionaries, `SetMobileLocale`, `LocaleController`, `ClinicFeatureService::isMultiLanguageEnabled()`)

---

## 1. Problem Statement
Following `036-mobile-app-full-i18n-ar-en`, all static application chrome (buttons, headings, menus, validation messages, JS strings) renders cleanly in Arabic (`ar`) and English (`en`). However, all dynamic clinic, doctor, catalog, and content data stored in MySQL/SQLite (clinic profiles, branches, doctor bios/certificates/awards, services, categories, schedules exceptions, FAQs, clinic videos, stories, store products, clinic policies, vacation messages, and Super Admin platform catalogs) remains single-language Arabic-only.

When a user switches the application to English (`en`), static UI labels appear in English while database-driven cards and titles remain exclusively Arabic. Doctors and clinics who wish to serve bilingual patients need the ability to optionally provide English translations alongside canonical Arabic data, while clinics that prefer Arabic-only operation must continue working seamlessly without visual form clutter or forced English entry.

---

## 2. Core Design Principles & Governance
1. **Arabic Canonical + Nullable English:**
   - Existing Arabic columns (`name`, `title`, `description`, etc.) remain required/canonical as defined today.
   - English translation columns (`*_en`) MUST remain **nullable** everywhere (`->nullable()`). A doctor/clinic can leave any or all English fields empty and rely purely on Arabic.
   - Graceful runtime fallback: When active locale is `'en'`, display resolves `field_en` if non-null and non-empty (after trimming); otherwise it falls back automatically to the base Arabic `field` value—never returning empty strings, `null` placeholders where Arabic exists, or synthetic placeholder text.
2. **Per-Clinic Doctor Settings Feature Toggle:**
   - Inside **Doctor Settings (`/mobile/doctor-admin/settings`)** and Doctor Settings API, add a clinic-level setting: **`bilingual_content_enabled`** (boolean, default `false`, stored per clinic in `clinic_settings`).
   - **When Disabled (`false`, default):**
     - All Doctor Admin & Web management forms (Clinic Profile, Branches, Services, Service Categories, Certificates/Awards, Videos, Video Categories, Stories, Q&A, Store Products, Policies, Vacation Message, Diet/Care Instructions, Roles) show **Arabic-only inputs** with no extra English input fields.
     - Updating a record while the toggle is disabled MUST preserve any previously saved `*_en` database values intact (non-destructive persistence—never overwrite unsubmitted `*_en` columns with `null`).
   - **When Enabled (`true`):**
     - Management forms reveal nullable **English (`EN`)** input fields cleanly paired beside/below each Arabic input with clear RTL/LTR directional attributes (`dir="ltr"` for English inputs) and an explicit optional hint.
     - Doctors can enable/disable bilingual input mode anytime without data loss.
3. **Relationship to Platform Multi-Language Flag (`CLINIC_MULTI_LANGUAGE_ENABLED`):**
   - `ClinicFeatureService::isMultiLanguageEnabled()` governs whether end-user apps expose the **EN/AR language switcher** (`SetMobileLocale`, `LocaleController`).
   - `bilingual_content_enabled` in `clinic_settings` governs whether a clinic's **Doctor/Staff forms expose `*_en` translation inputs**.
   - If the clinic enables `bilingual_content_enabled` while global `multi_language_enabled` is `false`, the Doctor Settings screen allows saving bilingual content (preparing their catalog ahead of launch) while displaying a non-blocking informational notice explaining that public language switching follows platform multi-language activation.
4. **Strict Non-Translation / Out-of-Scope Boundaries:**
   - Transactional / patient-generated runtime records remain single-stream untouched: patient personal names/phones/emails (`patients`), patient-submitted raw text in `chat_messages`, patient `reviews` / `clinic_store_reviews`, `appointments` transactional notes/visit addresses/cancellation reasons, `prescriptions`, `lab_reports`, `video_calls`, `patient_disputes`, `support_tickets`, `activity_logs`, alphanumeric `clinic_coupons.code`, file paths, URLs, slugs, technical keys, and payment tokens.

---

## 3. Scope Matrix

### 3.1 Tier A — Doctor / Clinic Editable Entities (Controlled by `bilingual_content_enabled` Toggle)
| Domain | Entity / Table | DB Scope | Existing Base Columns (AR) | New Nullable EN Fields / Structure | Doctor Management Entrypoint(s) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Clinic Profile | `clinics` | Central | `name`, `doctor_name`, `description` | `name_en`, `doctor_name_en`, `description_en` | `mobile.doctor-admin.clinic-profile`, `POST /api/v1/clinic/profile` |
| White-Label App | `clinic_apps` | Tenant | `app_name`, `store_description`, `store_keywords` | `app_name_en`, `store_description_en`, `store_keywords_en` | `mobile.doctor-admin.branding`, Super Admin `ClinicAppController` |
| Branches | `branches` | Tenant | `name`, `address` | `name_en`, `address_en` | `mobile.doctor-admin.clinic-profile` / `schedules`, `BranchController`, Admin `BranchController` |
| Doctor & Staff | `clinic_staff` | Tenant | `name`, `title`, `specialty`, `featured_certificate`, `memberships`, `bio` | `name_en`, `title_en`, `specialty_en`, `featured_certificate_en`, `memberships_en`, `bio_en` | `mobile.doctor-admin.staff`, `mobile.doctor-admin.doctor-certificates`, `DoctorStaffManagementController` |
| Doctor Credentials | `doctor_certificates` | Tenant | `name`, `institution` | `name_en`, `institution_en` | `mobile.doctor-admin.doctor-certificates` |
| Doctor Awards | `doctor_awards` | Tenant | `title`, `organization` | `title_en`, `organization_en` | `mobile.doctor-admin.doctor-certificates` |
| Service Categories | `categories` | Tenant | `name` | `name_en` | `mobile.doctor-admin.service-categories`, Appointment `CategoryController` |
| Medical Services | `services` | Tenant | `title`, `estimated_duration`, `description`, `instructions` | `title_en`, `estimated_duration_en`, `description_en`, `instructions_en` | `mobile.doctor-admin.services-pricing`, Appointment `ServiceController` |
| Appointment Settings | `clinic_appointment_settings` | Tenant | `vacation_message`, `preparation_instructions` (json) | `vacation_message_en`, `preparation_instructions_en` (json) | `mobile.doctor-admin.settings`, `ClinicAppointmentSettingController` |
| Schedule Exceptions | `schedule_exceptions` | Tenant | `reason` | `reason_en` | `mobile.doctor-admin.schedules`, `ScheduleController` |
| Clinic Policies | `clinic_policies` | Central & Tenant | `title`, `content` | `title_en`, `content_en` | `ClinicPolicyController` (Web/API terms & privacy) |
| Custom Staff Roles | `roles` | Tenant | `name` | `name_en` | `mobile.doctor-admin.roles` |
| Video Categories | `video_categories` | Tenant | `name` | `name_en` | `mobile.doctor-admin.video-categories`, ClinicVideo API |
| Clinic Videos | `clinic_videos` | Tenant | `title`, `description`, `hashtags` (json) | `title_en`, `description_en`, `hashtags_en` (json) | `mobile.doctor-admin.videos-upload`, ClinicVideo API |
| Stories | `stories` | Tenant | `title` | `title_en` | `mobile.doctor-admin.stories-upload`, Story API |
| Q&A Categories | `qa_categories` | Tenant | `name` | `name_en` | `mobile.doctor-admin.qa-management`, Staff QA API |
| Q&A / FAQs | `qa_questions` | Tenant | `question`, `details`, `answer`, `doctor_note`, `tags` (json) | `question_en`, `details_en`, `answer_en`, `doctor_note_en`, `tags_en` (json) | `mobile.doctor-admin.qa-management`, `StaffQaController` |
| Store Products | `clinic_store_products` | Tenant | `name`, `category`, `description`, `features` (json) | `name_en`, `category_en`, `description_en`, `features_en` (json) | `mobile.doctor-admin.store-products` |
| Store Order Snapshot | `clinic_store_order_items` | Tenant | `product_name` | `product_name_en` (populated at checkout) | `ClinicStoreService` |
| Clinic JSON Settings | `clinic_settings` (`doctor_settings` & `referral_program_settings`) | Central & Tenant | `vacation_message`, `auto_reply_text` | `bilingual_content_enabled` (bool), `vacation_message_en`, `auto_reply_text_en` | `mobile.doctor-admin.settings`, `DoctorSettingsController` |
| Patient Care / Diet Notes | `patients.notes['care_instructions'][]` | Tenant (JSON) | `title`, `summary`, `tips[]`, `category` | Optional `title_en`, `summary_en`, `tips_en[]`, `category_en` | `mobile.doctor-admin.patients.diet-instructions` |

### 3.2 Tier B — Super Admin / Platform Entities (Central & Shared Seed Catalogs)
| Entity / Table | DB Scope | Existing Base Columns (AR) | New Nullable EN Columns | Management Surface |
| :--- | :--- | :--- | :--- | :--- |
| `specialties` | Central | `name`, `description` | `name_en`, `description_en` | `Admin\SpecialtyController` + Views |
| `features` | Central | `name`, `description` | `name_en`, `description_en` | `Admin\FeatureController` + Views |
| `packages` | Central | `name`, `description` | `name_en`, `description_en` | `Admin\PackageController` + Views |
| `permissions` | Tenant (Central seed) | `name`, `description` | `name_en`, `description_en` | `Admin\PermissionController` + Seeders |
| `in_app_banners` | Central | `title`, `subtitle`, `badge_text` | `title_en`, `subtitle_en`, `badge_text_en` | `Admin\InAppBannerController` + Views |
| `push_notification_templates` | Central | `name`, `title_template`, `body_template` | `name_en`, `title_template_en`, `body_template_en` | `Admin\PushTemplateController` + Views |
| `platform_broadcasts` | Central | `title`, `message` | `title_en`, `message_en` | `Admin\PlatformBroadcastController` + Views |
| `app_versions` | Central | `update_title`, `update_message` | `update_title_en`, `update_message_en` | `Admin\AppVersionController` + Views |
| `mobile_patient_notifications` | Central & Tenant | `title`, `message`, `action_label` | `title_en`, `message_en`, `action_label_en` | Notification dispatch / Patient inbox |

---

## 4. Functional Requirements

- **FR-1 (Doctor Bilingual Toggle):** `doctor-admin/settings` and `DoctorAdminHubController::updateSettings` MUST allow an authorized doctor or staff user with `manage_clinic_settings` permission to enable or disable `bilingual_content_enabled`. Default MUST be `false`.
- **FR-2 (Conditional Form Visibility):** When `bilingual_content_enabled` is `false`, all Doctor Admin Blade views and modals MUST render ONLY Arabic inputs. When `true`, paired nullable English (`*_en`) inputs MUST appear across all Tier A management forms.
- **FR-3 (Nullable Validation & Non-Destructive Updates):** All `*_en` fields MUST validate as `nullable|string|max:...` (or `nullable|array` for JSON lists). Updating a record when `bilingual_content_enabled` is `false` MUST NOT clear existing `*_en` database values.
- **FR-4 (Localized Read Resolution with Arabic Fallback):**
  - Models using `HasLocalizedAttributes` MUST expose `localized(string $attribute, ?string $locale = null)` returning `$this->{$attribute . '_en'}` when target locale is `'en'` and trimmed value is non-empty, otherwise returning `$this->{$attribute}`.
  - Array/JSON attributes (`features`, `preparation_instructions`, `hashtags`, `tags`, `tips`) follow the same rule: return `*_en` array if non-empty under `'en'`, else fallback to the Arabic array.
- **FR-5 (Patient Web & Mobile Read Parity):** All Patient Mobile Blade views and view-model services (`HomeService`, `BookingService`, `BookingFlowService`, `ClinicStoreService`, `PatientProfileService`, `PatientSubScreensService`, `TelehealthService`, `AppointmentsService`) MUST render `$entity->localized(...)` instead of raw column access, and search filters MUST match both Arabic and `*_en` columns.
- **FR-6 (API Locale Negotiation & Backward-Compatible Serialization):**
  - Stateless `/api/v1/*` routes MUST honor a dedicated `SetApiLocale` middleware resolving locale via query (`lang`/`locale`) -> `Accept-Language` header -> user's saved `locale`, constrained by `ClinicFeatureService::isMultiLanguageEnabled()`.
  - Patient/display API Resources MUST return the resolved localized string in primary keys (`title`, `name`, `description`, etc.) so mobile clients require zero breaking key changes.
  - Management/edit API endpoints for doctors/staff SHOULD also return explicit `*_en` fields when editing entities (or when `bilingual_content_enabled` is enabled) so Flutter/mobile doctor forms can populate and submit both languages.
- **FR-7 (Multi-Database Tenancy & Rollout Safety):** Tenant migrations MUST reside in each module's `database/migrations/tenant/` folder with idempotent `Schema::hasColumn()` guards so `php artisan tenants:migrate` upgrades every shared and isolated physical clinic database safely.
- **FR-8 (Strict Multi-Tenant Isolation & Permission Enforcement):** Every update to `bilingual_content_enabled` or `*_en` attributes MUST enforce existing tenant clinic scoping (`clinic_id`), `ProtectClinicRequestWrites`, `RejectWritesDuringMigration` (`write_frozen_at`), and role/staff permission checks (`manage_clinic_settings`, `manage_services`, etc.).

---

## 5. Edge Cases & Acceptance Criteria

### 5.1 Edge Cases
1. **Partial Translation:** Doctor fills `service.title_en = "Cardiology Consultation"` but leaves `service.description_en = null` -> Patient browsing in English sees `"Cardiology Consultation"` for title and the Arabic description as fallback for description.
2. **Whitespace-Only Input:** Doctor submits `"   "` in `title_en` -> Normalized to `null` by request/trait sanitization so fallback uses Arabic rather than rendering blank spaces.
3. **Toggle Disabled After Translation:** Doctor translates 10 services, then turns `bilingual_content_enabled = false`, then edits Service #1 price in Arabic-only form -> Service #1 retains its saved `title_en` in the database untouched.
4. **Write Freeze Active During DB Promotion:** Clinic has `write_frozen_at != null` -> Attempts to toggle `bilingual_content_enabled` or save `*_en` fields are rejected with `423 Locked` by existing write-freeze protection.
5. **Select Column Memory Optimization:** Existing queries using explicit `->select(['id', 'title', 'price'])` MUST include `'title_en'` via helper/scope (`localizedSelect`) so `localized('title')` never silently returns Arabic due to unselected `*_en` column.
6. **Clinic Order Snapshot Consistency:** Patient orders a store product in English/Arabic -> `clinic_store_order_items` snapshots both `product_name` and `product_name_en` so historical order items localize accurately even if the product is later edited or removed.

### 5.2 Acceptance Criteria
- Central and tenant migrations run cleanly on both fresh SQLite/MySQL databases (`migrate:fresh`) and already-populated databases (`tenants:migrate`) with zero data loss.
- Doctor Settings page toggles `bilingual_content_enabled` persistently inside `clinic_settings` per clinic without affecting other clinics (verified via multi-tenant test).
- Bilingual inputs remain hidden across all Doctor Admin forms when `bilingual_content_enabled === false`, and appear cleanly when `true`.
- Patient Web & API endpoints return English fields when locale is `'en'` and `*_en` exists, seamlessly fall back to Arabic when `*_en` is `null`/empty, and strictly enforce `'ar'` when `CLINIC_MULTI_LANGUAGE_ENABLED=false`.
- Automated PHPUnit unit, feature, negative, and cross-tenant isolation tests pass 100% green via `php artisan test`.
