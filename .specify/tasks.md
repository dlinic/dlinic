# Tasks: Super Admin Query Optimization, Column Projection & Strict Eager Loading

- **Feature Code:** `033-super-admin-query-optimization`

## Phase 1: Core Admin Dashboard, Clinics, Branches, Packages, Features, Specialties, Permissions, KYC
- [x] Task 1: Optimize `DashboardService.php` (project `Clinic`, `Feature`, `Package`, `ActivityLog`, and `overdueClinicsList` columns + constrained relations)
- [x] Task 2: Optimize `ClinicController.php` & `ClinicService.php` (remove unused `staff` on index and `user` on show; project dropdowns, paginated clinics, show relations, and optimize `checkExpiringContracts()` with SQL date filter + batched `ActivityLog` check)
- [x] Task 3: Optimize `BranchController.php` & `BranchService.php` (remove unused `staff`/`schedules`/`scheduleExceptions` on show; project branch index/show queries and clinic dropdowns)
- [x] Task 4: Optimize `PackageController.php`, `PackageService.php`, `FeatureController.php`, `FeatureService.php`, `SpecialtyService.php`, `PermissionController.php`, `PermissionService.php` (remove unused `features` on packages index and `roles.staff` on permissions show; project all columns & relations)
- [x] Task 5: Optimize `DoctorKycService.php` & `SuperAdminManagementService.php` (project columns, remove unused `role` on KYC index, consolidate KYC counts, exclude `password`/`remember_token` on admin listing)

## Phase 2: Billing, Payments, Clinic Gateways, Features Matrix & Clinic Apps
- [x] Task 6: Optimize `BillingController.php` & `BillingService.php` (project clinic/package dropdowns, subscriptions, patient payments; add `clinic.specialty` eager load in `invoice()`; eliminate N+1 `ClinicBilling` and `ActivityLog` queries in `checkExpiringSubscriptions()`)
- [x] Task 7: Optimize `ClinicPaymentGatewayOverviewController.php` & `resources/views/admin/clinic_gateways/index.blade.php` (remove unused `specialty`/`activeSubscription`, project clinic & gateway columns, eliminate N+1 `hasFeature('online-payments')` via `withExists`, consolidate gateway counts)
- [x] Task 8: Optimize `ClinicFeatureController.php` & `ClinicFeatureService.php` (project columns on clinics, features, clinic_features index and matrix)
- [x] Task 9: Optimize `ClinicAppController.php` & `ClinicAppService.php` (exclude `build_logs`/`build_artifacts` blobs from index and telemetry; project columns on apps, crash logs, and clinics)

## Phase 3: Sessions, Notifications, Broadcasts, Monitors, Moderation, Banners, Versions, Layouts
- [x] Task 10: Optimize `MobileSessionService.php` & `SmsMonitorService.php` + `resources/views/admin/sms_monitor/index.blade.php` (exclude `token` hash, project user/clinic cols, consolidate counts, eliminate N+1 `BlockedPhone::isBlocked` in Blade)
- [x] Task 11: Optimize `NotificationController.php`, `AdminNotificationService.php`, `PlatformBroadcastService.php`, `PlatformBroadcastController.php`, `PlatformMonitorService.php` (project columns, exclude raw `DeviceToken.token`, consolidate aggregate counts)
- [x] Task 12: Optimize `ContentModerationService.php`, `AccountDeletionRequestService.php`, `InAppBannerService.php`, `AppVersionService.php`, `PushTemplateService.php`, and shared Admin layouts (`_header.blade.php`, `_aside.blade.php`)

## Phase 4: Verification & Regression Testing
- [x] Task 13: Create `tests/Feature/Admin/SuperAdminQueryOptimizationTest.php` verifying HTTP 200 parity, column projection (sensitive/blob exclusion), unused relation removal, and N+1 elimination across Super Admin routes
- [x] Task 14: Run all Super Admin test suites (`tests/Feature/Admin/`, `AdminMobileOperationsTest`, `AdminNotificationTest`, `AdminPlatformPaymentGatewayTest`, `ClinicAppTelemetryTest`, `BranchDeactivationNotificationTest`) and confirm 100% green
