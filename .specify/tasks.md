# Tasks: Trim Unused Fields from API & Mobile Resources

- **Feature Code:** `035-trim-unused-resource-fields`

## Phase 1: Appointment, Auth & Chat Resources
- [x] T001 Trim `status_icon`, `created_at`, `updated_at` from `Modules/Appointment/app/Http/Resources/AppointmentResource.php`
- [x] T002 Trim `updated_at` from `Modules/Appointment/app/Http/Resources/CategoryResource.php` while keeping `created_at`
- [x] T003 Trim `created_at` and `updated_at` from `ScheduleResource.php`, `ScheduleExceptionResource.php`, and `ServiceResource.php` in `Modules/Appointment/app/Http/Resources/`
- [x] T004 Trim `phone_verified_at` from `Modules/Auth/app/Http/Resources/LegacyPatientAuthResource.php` and `created_at` from `Modules/Chat/app/Http/Resources/ChatConversationResource.php`

## Phase 2: Clinic, Video & Notification Resources
- [x] T005 Trim `last_login_at` from `Modules/Clinic/app/Http/Resources/Auth/ClinicStaffResource.php` and `joined_at` from `Modules/Clinic/app/Http/Resources/PatientWorkspaceResource.php`
- [x] T006 Trim `created_at`, `updated_at` from `Modules/Clinic/app/Http/Resources/BranchResource.php` and `app_store_status`, `google_play_status`, `enabled_at` from `Modules/Clinic/app/Http/Resources/ClinicProfileResource.php`
- [x] T007 Trim `created_at` and `updated_at` from `ClinicVideoResource.php`, `StoryResource.php`, and `VideoCategoryResource.php` in `Modules/ClinicVideo/app/Http/Resources/`
- [x] T008 Define explicit minimal fields (omitting `created_at`, `updated_at`, `is_active`, `start_date`, `end_date`) in `Modules/Notification/app/Http/Resources/MobileBannerResource.php`

## Phase 3: Patient, Payment & VideoCall Resources
- [x] T009 Trim `created_at` (and `phone_verified_at`, `formatted_file_size` where present) from `ClinicPatientResource.php`, `ClinicPatientDetailResource.php`, `LabReportResource.php`, and `PrescriptionResource.php` in `Modules/Patient/app/Http/Resources/`
- [x] T010 Define explicit minimal fields (omitting `created_at`, `updated_at`, `moderation_reason`) in `Modules/Patient/app/Http/Resources/QaQuestionResource.php`
- [x] T011 Trim `created_at` from `Modules/Payment/app/Http/Resources/PaymentResource.php`
- [x] T012 Trim unconsumed audit/timestamp fields from `Modules/VideoCall/app/Http/Resources/VideoCallResource.php`

## Phase 4: Contract Tests & Verification
- [x] T013 Add negative payload assertions in `tests/Feature/MobileAndPaymentResourceContractTest.php` verifying removed keys are absent and no Resource delegates raw `parent::toArray($request)`
- [x] T014 Run `php artisan test --compact` across all affected API and Mobile test suites and confirm 100% pass
