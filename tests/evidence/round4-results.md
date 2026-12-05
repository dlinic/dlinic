# Round 4 — E2E Acceptance Run Record

Feature: `specs/033-e2e-acceptance-testing`
Branch: `saber`
Started: 2026-12-05

## Baseline

- Commit at start: `bd44cb96` (merge of `origin/main`; full suite green: 1978 passed / 11 skipped).
- Environment: local Dusk server `http://127.0.0.1:9516`, database `database/dusk.sqlite`, Chrome for Testing headless.

## Scenario Matrix

Status values: `pass`, `fail`, `waived` (with reason).

| # | Scenario | dusk | emulator | device | prod |
|---|---|---|---|---|---|
| S1 | Onboarding + workspace selection | **pass** | pending | pending | pending |
| S2 | Auth (password login + OTP screen) | **pass** | pending | pending | pending |
| S3 | Booking wizard | **pass** | pending | pending | pending |
| S4 | Payment lifecycle | **pass**\* | pending | pending | pending |
| S5 | Chat + telehealth | **pass** | pending | pending | pending |
| S6 | Doctor admin hub | **pass** | pending | pending | pending |
| S7 | FCM notifications | n/a | n/a | pending | pending |
| S8 | Cross-clinic security boundaries | **pass** | pending | pending | pending |
| S9 | Paymob gateway verification | n/a | n/a | n/a | pending |
| S10 | Release smoke | n/a | n/a | pending | pending |

\* S4 in Dusk covers the pending-invoice payment screen, Arabic RTL, and the
running webhook endpoint rejecting an unsigned payload. The signed
`pending → paid` settlement is covered by the PHPUnit Feature suite
(`PaymobEnvironmentProtectionTest`, `PaymentResilienceAndEdgeCasesTest`,
`ConcurrentPaymobSettlementMysqlTest`); browser-driven signed settlement was not
duplicated.

## Phase A — Local Dusk (2026-12-05)

Command: `php artisan dusk --without-tty`

Result: **12 passed / 51 assertions**, duration 120.49s.

Server for Dusk must run with `APP_ENV=local` and the dusk database overridden
explicitly:

```bash
APP_ENV=local DB_CONNECTION=sqlite \
DB_DATABASE=/home/mosaber/laravel_projects/my_clinic/database/dusk.sqlite \
TENANCY_MULTI_DATABASE=false php artisan serve --host=127.0.0.1 --port=9516
```

Why: `--env=dusk` makes `app()->environment()` resolve to `dusk`, which trips
`EnsureNativeAppRequest` and returns 404 for every mobile screen. Explicit DB
overrides keep `local` behaviour while pointing at `database/dusk.sqlite`.

Suites:
- `tests/Browser/OnboardingWorkspaceTest.php` — onboarding Arabic/RTL + workspace gateway.
- `tests/Browser/PatientAuthOtpTest.php` — real patient login, wrong-password guard, six-digit OTP screen.
- `tests/Browser/BookingJourneyTest.php` — branch/service → date → slot → review step.
- `tests/Browser/PaymentLifecycleTest.php` — pending invoice payment screen + unsigned webhook rejection.
- `tests/Browser/ChatTelehealthTest.php` — chat screen + pre-call check.
- `tests/Browser/DoctorAdminHubTest.php` — doctor dashboard/patients + patient denied the hub (403).
- `tests/Browser/CrossClinicBoundariesTest.php` — own appointment 200, clinic-2 appointment 403/404.

Infrastructure notes:
- `tests/DuskTestCase.php` now flushes the shared file cache before each test so repeated runs do not accumulate the `/mobile/auth/session` 12/min throttle (observed as HTTP 429).
- `tests/Browser/Concerns/SeedsDemoClinics.php` resets the patient **global profile** password (aggregator login path), doctor KYC approval, and enables online-booking / video-consultations / medical-chat per clinic.

Remaining phases (emulator build, physical phone, production Paymob) are
blocked on the single approved build, the phone, and production credentials —
not executed in this run.

