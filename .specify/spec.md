# Specification: Trim Unused Fields from API & Mobile Resources

- **Feature Code:** `035-trim-unused-resource-fields`
- **Created:** 2026-11-27
- **Status:** Ready for Implementation

## 1. Problem Statement
Several Laravel `JsonResource` classes under `Modules/*/app/Http/Resources/` serialize database columns and derived metadata fields (most notably `updated_at`, unconsumed `created_at` timestamps, redundant `formatted_file_size` aliases, unreferenced operational timestamps such as `last_login_at`, `enabled_at`, `joined_at`, `phone_verified_at`, `started_at`, `ended_at`, store review status strings `app_store_status` / `google_play_status`, internal booking/reschedule audit fields, and UI icon duplicates such as `status_icon`) that are not consumed by any mobile view, frontend JS integration, or API consumer. Additionally, two active Resources (`MobileBannerResource` and `QaQuestionResource`) still use `parent::toArray($request)`, leaking raw Eloquent attributes including `created_at` and `updated_at`.

## 2. User Stories & Functional Requirements
- **US-1 (Remove `updated_at` and Unconsumed Timestamps):** Every `JsonResource` whose serialized `updated_at` or `created_at` (and related audit timestamps such as `last_login_at`, `enabled_at`, `joined_at`, `phone_verified_at`, `started_at`, `ended_at`) has zero active consumers in mobile Blade views, JS services, or API integration contracts MUST remove those keys from `toArray()`.
- **US-2 (Preserve Actively Consumed Fields):** Fields verified as actively consumed by mobile/frontend code or contractual API tests MUST be retained without breaking compatibility—including `CategoryResource.created_at` (`service-categories.blade.php`), `ChatMessageResource.created_at` (`chat-inbox.blade.php`, `telehealth/chat.blade.php`), `ClinicStaffResource.created_at` (`DoctorStaffManagementTest`), `ServiceResource.estimated_duration`, `ClinicAppConfigResource.onboarding_slides` & `build_number`, and `ClinicVideoResource.saves_count` & `category_name`.
- **US-3 (Eliminate `parent::toArray()` Attribute Leaks):** `MobileBannerResource` and `QaQuestionResource` MUST declare explicit `toArray()` field lists instead of delegating to `parent::toArray($request)`, omitting unconsumed attributes such as `updated_at`, `created_at`, `moderation_reason`, and raw toggle/schedule internal columns.
- **US-4 (Remove Unconsumed Redundant/Metadata Keys):** Remove verified unconsumed metadata keys (`status_icon` in `AppointmentResource`; `app_store_status` and `google_play_status` in `ClinicProfileResource`; `formatted_file_size` in `LabReportResource` and `PrescriptionResource`; `booked_by_type`, `booked_by_id`, `rescheduled_to_date`, `rescheduled_to_start_time`, `rescheduled_to_end_time`, `rescheduled_by` in `VideoCallResource`).

## 3. Edge Cases & Failure Scenarios
- Preserving `Modules/*/app/Http/Resources/*` backward compatibility for all thin alias subclasses in `app/Http/Resources/Api/*` (which extend the Module Resources).
- Keeping loaded Eloquent relations (`category`, `patient` on `QaQuestionResource`) via `whenLoaded()` without leaking raw model timestamps.
- Ensuring zero unintended side effects on Paymob/Moyasar payment security fixes and prior `034-mobile-api-resource-responses` work already present in the working tree.

## 4. Acceptance Criteria
1. Zero occurrences of `'updated_at'` remain in any `app/Http/Resources/` or `Modules/*/app/Http/Resources/` file, and no Resource uses raw `parent::toArray($request)`.
2. All 23 targeted `JsonResource` classes serialize only actively consumed keys according to the verified integration matrix.
3. A dedicated contract test verifies omitted keys are absent from API payloads across updated Resources.
4. All relevant Laravel feature test suites pass 100% locally via `php artisan test`.
