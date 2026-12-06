# Data Model — E2E Acceptance Testing (Round 4)

No application schema changes. This feature operates on existing entities and
introduces only file-based test records.

## Existing entities exercised (read/write behavior verified, not altered)

### ClinicPaymentGateway (production, Phase 4)
- Fields in play: `clinic_id`, `clinic_staff_id`, `is_active`,
  `sandbox_api_key`, `sandbox_secret_key`, `sandbox_public_key`,
  `sandbox_hmac_secret`, `sandbox_integration_id_card|wallet|cash`,
  `sandbox_verified_at` (+ attestation fingerprint).
- State transition (per method): `unconfigured → configured (inactive) →
  sandbox_verified → enabled` — enabling is only allowed after a real sandbox
  checkout + webhook pass. Revert to `inactive` after evidence capture.

### Payment / Appointment / ChatConversation / Prescription (all envs)
- Verified through user journeys; state transitions asserted:
  Payment `pending → paid` (webhook), appointment slot lifecycle, chat
  send/receive, prescription issuance by the doctor account.

### Users (8 demo accounts, 2 clinics)
- Local env: seeded via existing seeders into `database/dusk.sqlite`.
- Production env: fresh `E2E-` prefixed patient accounts created during the
  run; never reuse or mutate real patient identities (Constitution V).

## New file-based records (no DB)

### TestRunRecord — `tests/evidence/<run-id>/`
- Fields: run id (`round4-<phase>-<date>`), phase (dusk|emulator|device|prod),
  base URL, app build reference (commit + APK hash where applicable),
  scenario result rows, screenshot/log paths, start/end timestamps.
- Validation: every row must be `pass|fail|waived`; a `fail` blocks the phase.

### EvidenceArtifact
- Naming: `<phase>-<section>-<step>.png` for screenshots, plus captured
  `laravel.log` excerpt and (device phase) `adb logcat` excerpt per failure.
- Secret policy: never store OTPs, bearer tokens, webhook HMAC keys, or
  Paymob credentials in evidence (mirrors `tests/evidence/README.md`).

## Scenario state machine (acceptance row)

`not_run → running → pass | fail | waived`
- `waived` requires an explicit reason recorded in the run report and is only
  allowed for environment-specific gaps (e.g., wallet method not yet
  confirmed in the Paymob dashboard), never for core flows.
