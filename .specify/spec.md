# Feature Specification: Super Admin Dashboard Query Optimization, Column Projection & Strict Eager Loading

- **Feature Code:** `033-super-admin-query-optimization`
- **Scope:** All Super Admin routes (`routes/web.php` -> `admin.*`), Admin Controllers, Admin Services, and Admin Blade Views (`resources/views/admin/**` & `resources/views/layouts/admin/**`).
- **Constitution Alignment:** Strictly adheres to `.specify/memory/constitution.md` (Decoupled Fast Verification, Zero Fabrication, Multi-Tenant Isolation, RTL Arabic Precision, Exhaustive Delivery Gate).

---

## 1. Problem Statement

Across the Super Admin dashboard (`admin.*`), controllers, services, and shared admin layouts frequently execute unprojected `Model::get()`, `Model::all()`, `with(['relation'])`, and per-row helper calls inside Blade loops:
1. **Unprojected Column Selection (`SELECT *`)**: Dropdowns (`Clinic::orderBy('name')->get()`, `Specialty::active()->get()`, `Package::active()->get()`, `Feature::active()->get()`), listing queries, and eager-loaded relations fetch all table columns—including large `TEXT`/`LONGTEXT` blobs (`build_logs`, `build_artifacts`, `description`, `stack_trace`), encrypted/sensitive fields (`api_key`, `hmac_secret`, `password`, `token`, `workspace_qr_token`), and unused audit columns.
2. **Unused & Unprojected Eager Loading**: Controllers load full relation graphs that are never rendered on that screen (e.g., `staff` on `clinics.index`, `features` on `packages.index`, `staff`/`schedules`/`scheduleExceptions` on `branches.show`, `roles.staff` on `permissions.show`, `user` on `clinics.show`, `specialty`/`activeSubscription` on `clinic-payment-gateways.index`, `patient` on `account-deletion-requests.index`), or eager-load relations with `SELECT *` instead of `relation:col1,col2`.
3. **N+1 Queries & Missing SQL Filtering**:
   - `ClinicPaymentGatewayOverviewController`: `clinic_gateways/index.blade.php` invokes `$clinic->hasFeature('online-payments')` inside `@forelse`, causing 2 extra SQL queries per clinic row.
   - `SmsMonitorService` / `sms_monitor/index.blade.php`: invokes `BlockedPhone::isBlocked($item->phone)` inside `@forelse` per suspicious phone number.
   - `ClinicService::checkExpiringContracts()` & `BillingService::checkExpiringSubscriptions()`: load all active `Clinic` rows into PHP memory, filter in PHP, and issue per-clinic `ClinicBilling`/`ActivityLog` queries inside `foreach`.
   - `BillingController::invoice()`: accesses `$subscription->clinic->specialty->name` without eager-loading `clinic.specialty`.
   - `layouts/admin/_aside.blade.php`: duplicates `unreadNotifications()->count()` already computed in `_header.blade.php`.
   - Separate `COUNT(*)` queries for dashboard/status widgets on `mobile-sessions`, `clinic-payment-gateways`, `sms-monitor`, `doctor-kyc`, and `moderation` where consolidated aggregate queries reduce database round-trips.

---

## 2. Functional Requirements & User Stories

### FR-1: Route-Audited Explicit Column Projection (`select(...)`)
Every query across all Super Admin `admin.*` routes MUST explicitly select only the columns required by its controller, service logic, JSON response, and Blade template—always including primary keys, route keys (`slug` where `getRouteKeyName()` is `'slug'`), and foreign keys required for Eloquent relationship matching.

### FR-2: Strictly Scoped & Projected Eager Loading (`with(['rel:cols'])`)
- Remove all unused eager-loaded relations across Super Admin controllers and services.
- Constrain all retained eager-loaded relations to only the foreign key, primary key, route key, and displayed columns (e.g., `clinic:id,name`, `package:id,name`, `specialty:id,name`).
- Add missing eager loads where Blade views dereference nested relations (`clinic.specialty` on subscription invoice).

### FR-3: N+1 Elimination & Aggregate Query Consolidation
- Replace per-row Blade queries (`hasFeature('online-payments')` in `clinic_gateways/index.blade.php`, `BlockedPhone::isBlocked()` in `sms_monitor/index.blade.php`, `unreadNotifications()->count()` in `_aside.blade.php`) with precomputed or batched lookups/aggregates.
- Push date filtering into SQL in `ClinicService::checkExpiringContracts()`, batch `ActivityLog` daily reminder existence checks in `ClinicService` and `BillingService`, and replace per-clinic `ClinicBilling` N+1 queries in `checkExpiringSubscriptions()` with preloaded/aggregated billing end dates.

### FR-4: Security & Non-Exposure Invariant
- Sensitive credential/secret/token columns (`password`, `remember_token`, `token`, `api_key`, `hmac_secret`, `publishable_key`, `sandbox_api_key`) MUST NOT be selected into listing/overview queries unless explicitly needed (e.g., `ClinicPaymentGateway::isConfigured()` in gateway overview).

### FR-5: Full Backward Compatibility & Behavioral Parity
- Every Super Admin route (`GET`, `POST`, `PUT`, `DELETE`, AJAX endpoints) MUST render without undefined property notices, broken route generation (`slug` vs `id`), missing counts, or altered UI output/contracts.

---

## 3. Edge Cases & Constraints
1. **Route Model Binding Keys:** `Clinic`, `Package`, `Specialty` use `slug` as `getRouteKeyName()`; any model passed to `route('admin.clinics.*', $clinic)`, `route('admin.packages.*', $package)`, or `route('admin.specialties.*', $specialty)` MUST include `slug` in `select()`.
2. **SQLite & MySQL Compatibility:** `latestOfMany()` (`activeSubscription`) and conditional `COUNT(*)`/`SUM(CASE WHEN ...)` queries MUST work identically on both SQLite (test suite / NativePHP) and MySQL (production).
3. **Mutators & Accessors:** Models with accessors reading underlying attributes (e.g. `User::getSuspendAttribute()` reading `is_suspended`, `Story::getIsExpiredAttribute()`/`getRemainingHoursAttribute()` reading `expires_at`, `Clinic::getLogoUrlAttribute()` reading `logo`) MUST select the backing database columns.
4. **Pagination:** `withQueryString()` and paginator totals/links must remain completely unchanged.

---

## 4. Acceptance Criteria
- **AC-1:** All Super Admin index, show, create, edit, and monitor routes use explicit column `select()` on base queries, dropdown queries, and eager-loaded relations.
- **AC-2:** Zero unused eager loads remain in audited Super Admin controllers/services (`clinics.index`, `clinics.show`, `branches.show`, `packages.index`, `permissions.show`, `clinic-payment-gateways.index`, `account-deletion-requests.index`, `moderation.index`).
- **AC-3:** N+1 queries on `clinic-payment-gateways.index`, `sms-monitor.index`, `subscriptions.index` (`checkExpiringSubscriptions`), `clinics.index` (`checkExpiringContracts`), `subscriptions.invoice`, and `_aside.blade.php` are eliminated.
- **AC-4:** Existing Super Admin test suite (`tests/Feature/Admin/*`, `AdminMobileOperationsTest`, `AdminNotificationTest`, `AdminPlatformPaymentGatewayTest`, `ClinicAppTelemetryTest`) passes 100%.
- **AC-5:** Dedicated Super Admin Query Optimization & Regression Test suite verifies:
  - Reduced SQL query counts (anti-N+1 assertions via `DB::enableQueryLog()`).
  - HTTP 200 rendering with real data across all Super Admin `GET` routes without missing attributes or broken links.
  - Sensitive columns (such as `personal_access_tokens.token`, `device_tokens.token`, `clinic_apps.build_logs`, `users.password`) are NOT fetched on listing routes.
