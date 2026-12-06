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

## Full-suite follow-up (2026-12-06)

The two failures left after the merge were fixed:

- `DashboardMultiDatabaseTest` was failing only locally because `.env` sets
  `DEFAULT_TENANT_DATABASE=my_clinic` while the test expects `dlinic_app`; the
  test environment now pins `DEFAULT_TENANT_DATABASE=dlinic_app`.
- `AdminMobileOperationsTest` expected `total()` on a simple paginator; the
  admin mobile-session list intentionally uses bounded `simplePaginate()`
  (asserted by `Section5PaginationAuditTest`), so the test now uses `count()`.

Final full suite: **2047 passed / 13 skipped / 0 failed (19790 assertions)**.

## Phase B — Android emulator (2026-12-06)

- Emulator: `GoogleApiAVD`, Android 14 (API 34), `emulator-5554`.
- APK: `nativephp/android/app/build/outputs/apk/debug/app-debug.apk` (debug, 126 MB), SHA-256 `34543eab76159b811ea2a86664902bba0bb8fc87820e533ce35a55447791c4e5`.
- Backend: local Dusk server exposed through a **cloudflared HTTPS quick tunnel** (ephemeral URL, not committed). NativePHP accepts only a bare HTTPS trusted origin; `http://10.0.2.2:9516` is rejected by `LaravelEnvironment.getTrustedBackendOrigin()` and the WebView hands the page to Chrome.
- Added a conditional `TRUSTED_PROXIES` hook in `bootstrap/app.php` (empty by default, `*` only in the local `.env`) so Laravel generates HTTPS redirects behind the tunnel. Rebuilt the debug APK after this change.
- Runner: `tests/round4_emulator_journeys.py` over WebView CDP (`adb forward tcp:9223`).

Result: **S1, S2, S3, S4, S5, S6, S8 all pass** (S7 FCM is device-only; S9/S10 are production phases).
Screenshots: `tests/evidence/round4-emulator-2026-12-05/round4-emulator-s{1..6}-*.png`
(machine-readable: `tests/evidence/round4-emulator-results.json`).

Signoff snapshot gate (T016):
`node scripts/verify_android_final_signoff.mjs --snapshot /tmp/myclinic-android-release/round4-7WusNV`
→ recorded source SHA-256 `42289784c4ead6f5ea499674af9447243c48311f24148a5d5b043e12d760af3f`
(`source-manifest.json`), exit 0. This is the source snapshot only; the full
release decision still requires the physical-phone and provider gates.

Notes / deviations:
- The debug build stage was retried three times while resolving the HTTPS
  trusted-origin requirement (same approved debug stage, no release/signed
  build was produced).
- Emulator evidence is **not** release acceptance; `specs/032` requires the
  physical phone for that.
- The tunnel URL is ephemeral and must be replaced (new tunnel + rebuild)
  before the physical-phone phase.

Remaining phases (emulator build, physical phone, production Paymob) are
blocked on the single approved build, the phone, and production credentials —
not executed in this run.


