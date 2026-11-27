# Implementation Plan: Trim Unused Fields from API & Mobile Resources

- **Feature Code:** `035-trim-unused-resource-fields`
- **Constitution Alignment:** Principles I–VII honored (Laravel-native `JsonResource` serialization, minimal clean diffs, zero fabricated data, strict verification via `php artisan test`).

## Stage 4 Consistency & Verification Matrix (Consumer Audit)
Searched across `resources/views/mobile/`, `resources/views/components/`, `resources/js/`, `app/`, `Modules/`, and `tests/Feature/`:

| Resource File | Fields Removed | Verified Retained Exceptions |
|---|---|---|
| `Modules/Appointment/app/Http/Resources/AppointmentResource.php` | `status_icon`, `created_at`, `updated_at` | `status_key`, `status_badge`, `badge_icon`, `service_price` |
| `Modules/Appointment/app/Http/Resources/CategoryResource.php` | `updated_at` | `created_at` (used in `service-categories.blade.php`) |
| `Modules/Appointment/app/Http/Resources/ScheduleExceptionResource.php` | `created_at`, `updated_at` | `branch`, schedule fields |
| `Modules/Appointment/app/Http/Resources/ScheduleResource.php` | `created_at`, `updated_at` | schedule window & active flags |
| `Modules/Appointment/app/Http/Resources/ServiceResource.php` | `created_at`, `updated_at` | `estimated_duration` (used in `services-pricing.blade.php` & `ServiceApiTest`) |
| `Modules/Auth/app/Http/Resources/LegacyPatientAuthResource.php` | `phone_verified_at` | `id`, `name`, `phone`, `clinic_id`, `age`, `date_of_birth`, `gender`, `address` |
| `Modules/Chat/app/Http/Resources/ChatConversationResource.php` | `created_at` | `last_message_at`, `unread_count` |
| `Modules/Clinic/app/Http/Resources/Auth/ClinicStaffResource.php` | `last_login_at` | `created_at` (asserted in `DoctorStaffManagementTest`) |
| `Modules/Clinic/app/Http/Resources/BranchResource.php` | `created_at`, `updated_at` | location/map/phones fields |
| `Modules/Clinic/app/Http/Resources/ClinicProfileResource.php` | `app_store_status`, `google_play_status`, `enabled_at` | `primary_color`, `secondary_color`, `features[].is_read_only` |
| `Modules/Clinic/app/Http/Resources/PatientWorkspaceResource.php` | `joined_at` | workspace membership & patient counts |
| `Modules/ClinicVideo/app/Http/Resources/ClinicVideoResource.php` | `created_at` | `saves_count`, `category_name` (asserted in `PatientClinicVideoTest`) |
| `Modules/ClinicVideo/app/Http/Resources/StoryResource.php` | `created_at` | duration, counts, flags |
| `Modules/ClinicVideo/app/Http/Resources/VideoCategoryResource.php` | `created_at`, `updated_at` | `videos_count`, `videos` |
| `Modules/Notification/app/Http/Resources/MobileBannerResource.php` | Replace `parent::toArray()` — omit `is_active`, `start_date`, `end_date`, `created_at`, `updated_at` | `id`, `clinic_id`, `title`, `subtitle`, `badge_text`, `image_url`, `link_type`, `link_action`, `background_color`, `display_order` |
| `Modules/Patient/app/Http/Resources/ClinicPatientDetailResource.php` | `phone_verified_at`, `created_at` | `is_phone_verified`, appointments, stats |
| `Modules/Patient/app/Http/Resources/ClinicPatientResource.php` | `created_at` | core patient & notes fields |
| `Modules/Patient/app/Http/Resources/LabReportResource.php` | `formatted_file_size`, `created_at` | `file_size`, `file_url`, relation maps |
| `Modules/Patient/app/Http/Resources/PrescriptionResource.php` | `formatted_file_size`, `created_at` | `file_size`, `file_url`, relation maps |
| `Modules/Patient/app/Http/Resources/QaQuestionResource.php` | Replace `parent::toArray()` — omit `moderation_reason`, `created_at`, `updated_at` | Q&A attributes + `category`/`patient` `whenLoaded()` |
| `Modules/Payment/app/Http/Resources/PaymentResource.php` | `created_at` | payment metadata, `paid_at`, relations |
| `Modules/VideoCall/app/Http/Resources/VideoCallResource.php` | `booked_by_type`, `booked_by_id`, `rescheduled_to_date`, `rescheduled_to_start_time`, `rescheduled_to_end_time`, `rescheduled_by`, `started_at`, `ended_at`, `created_at`, `updated_at` | core call identifiers, status, schedule, URL, notes |

## Architecture Notes
- Thin aliases in `app/Http/Resources/Api/*` inherit from `Modules/*/app/Http/Resources/*`, so trimming the Module Resources automatically updates all callers without duplicate edits.
- Pass-through payload Resources (`*PayloadResource.php`) and single-purpose Mobile/Payment Resources (`MobileAuthSessionResource`, `MobileLocaleResource`, `MobileBookingCalendarResource`, `MobilePaymentConfirmationResource`, `MobilePaymobInitiationResource`, `DoctorPaymentGatewayResource`, `PatientPaymentMethodsResource`, `HealthCheckResource`) already serialize minimal keys with zero unused fields.

## Verification Strategy
1. Update/extend `tests/Feature/MobileAndPaymentResourceContractTest.php` with strict negative assertions (`assertJsonMissing`) confirming trimmed keys (`updated_at`, unconsumed `created_at`, `status_icon`, `formatted_file_size`, `last_login_at`, `joined_at`, `phone_verified_at`, `app_store_status`, `google_play_status`, `enabled_at`, VideoCall audit columns, and explicit `MobileBannerResource`/`QaQuestionResource` fields).
2. Run all affected Feature test files in a single `php artisan test --compact` invocation.
