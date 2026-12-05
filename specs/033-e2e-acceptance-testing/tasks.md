# Tasks: E2E Acceptance Testing (Round 4)

**Input**: Design documents from `/specs/033-e2e-acceptance-testing/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/

**Tests**: This feature IS the acceptance test round — the "implementation"
tasks are test/evidence tasks by definition.

**Organization**: Tasks are grouped by user story (environment phase) to enable
independent execution and gating.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (US1–US4)
- Exact file paths included in every task

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Verify the harness is healthy before writing journeys.

- [x] T001 Verify Dusk harness readiness: run `php artisan dusk` smoke against the isolated `database/dusk.sqlite` using the existing `tests/DuskTestCase.php`, `.env.dusk`, and Chrome for Testing under `~/.cache/dusk-chrome/` (auto-detected binary, `--no-sandbox`)
- [x] T002 Create the round-4 run record `tests/evidence/round4-results.md` with a baseline section (current `saber` commit hash + full PHPUnit status) and add a `!round4-results.md` exception to `tests/evidence/.gitignore`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Shared browser-test fixtures every journey depends on.

**⚠️ CRITICAL**: No user story work can begin until this phase is complete.

- [x] T003 Create the clinic fixture trait `tests/Browser/Concerns/SeedsDemoClinics.php` that deterministically seeds the two demo clinics, doctor accounts and patient accounts into `database/dusk.sqlite` (reuse `database/seeders/FullDemoSystemSeeder.php` structures; no fabricated clinical values)
- [x] T004 Create the simulated Paymob webhook helper `tests/Browser/Concerns/SimulatesPaymobWebhook.php` reusing the existing HMAC-signed webhook builder from the Feature suite so browser payment journeys settle invoices locally
- [x] T005 [P] Create the cross-cutting assertion trait `tests/Browser/Concerns/AssertsRtlAndEmptyStates.php` (Arabic RTL rendering + empty-state returns empty collections with clear Arabic messages, per Constitution IV/VI)

**Checkpoint**: Fixtures ready — user story journeys can now be written in parallel.

---

## Phase 3: User Story 1 - Local Browser E2E (Dusk) (Priority: P1) 🎯 MVP

**Goal**: The full journey matrix green in the cheapest environment.

**Independent Test**: `php artisan dusk` passes end-to-end with screenshots; no
Android build or production access needed.

### Journeys for User Story 1 (contract: `contracts/acceptance-scenarios.md` S1–S8)

- [x] T006 [P] [US1] Write onboarding/workspace journey `tests/Browser/OnboardingWorkspaceTest.php` (S1: clinic switch, suspended-clinic block, workspace count banner, RTL)
- [x] T007 [P] [US1] Write OTP auth journey `tests/Browser/PatientAuthOtpTest.php` (S2: register/login with fixed test OTP `000000` — local/testing only, wrong OTP rejected, session persists)
- [x] T008 [P] [US1] Write booking journey `tests/Browser/BookingJourneyTest.php` (S3: doctor → service → slot → confirm; slot cannot be double-booked; payment deadline rendered in Arabic)
- [x] T009 [P] [US1] Write payment lifecycle journey `tests/Browser/PaymentLifecycleTest.php` (S4 simulated: signed webhook flips invoice `pending → paid` and confirms the appointment)
- [x] T010 [P] [US1] Write chat/telehealth journey `tests/Browser/ChatTelehealthTest.php` (S5: message send/receive, media, video-call join in the browser)
- [x] T011 [P] [US1] Write doctor admin hub journey `tests/Browser/DoctorAdminHubTest.php` (S6: appointments, prescriptions, revenue screen; staff without permission gets 403/404)
- [x] T012 [P] [US1] Write security boundary journey `tests/Browser/CrossClinicBoundariesTest.php` (S8: cross-clinic IDOR requests rejected 403/404, no data leakage)
- [x] T013 [US1] Run the full Dusk suite (`php artisan dusk`), triage every failure from `storage/logs/laravel.log` and Dusk browser logs (no tinker probing, Constitution III), and record S1–S8 rows in `tests/evidence/round4-results.md`

**Checkpoint**: All browser rows `pass` — the cheap environment is closed.

---

## Phase 4: User Story 2 - Emulator Run with the Single Debug Build (Priority: P2)

**Goal**: Verify packaging, WebView bridge, cookies and RTL inside the real app
shell via repeatable automation.

**Independent Test**: the ONE approved debug APK installs on the emulator and
the scripted journeys complete against the local backend.

### Execution for User Story 2

- [ ] T014 [US2] Configure the local trusted origin for the NativePHP debug variant (env `NATIVEPHP_ANDROID_TRUSTED_ORIGIN` + `NATIVEPHP_ANDROID_ALLOW_LOCAL_PREVIEW`), produce the **single approved debug Gradle build**, and record the APK path + hash in `tests/evidence/round4-results.md`
- [ ] T015 [US2] Install the debug APK on the Android emulator, run the scripted S1–S6/S8 journeys against `php artisan serve`, and capture screenshots under `tests/evidence/round4-emulator-<date>/` (PNG files are tracked by the existing evidence `.gitignore` exception)
- [ ] T016 [US2] Run `node scripts/verify_android_final_signoff.mjs --snapshot <run-dir>` against the build and store the gate output (source fingerprint + environment rows) in the run record

**Checkpoint**: Emulator rows `pass`; build reference captured once.

---

## Phase 5: User Story 3 - Physical Phone over Wi-Fi (Priority: P3)

**Goal**: Capture hardware-only evidence: real FCM, camera/mic, performance,
TalkBack, cold start.

**Independent Test**: scripted device rows pass on the phone connected to the
local backend over Wi-Fi (bounded ADB use per Constitution II).

### Execution for User Story 3

- [ ] T017 [US3] Point the app origin at the dev host LAN URL (`http://<dev-host-LAN-IP>:8000` via `NATIVEPHP_ANDROID_TRUSTED_ORIGIN`), install the same APK on the phone, and run S1–S3 scripted rows (no repeated `adb am start` spam)
- [ ] T018 [US3] Trigger and capture a real FCM push delivery (S7: chat message → notification on device) with a redacted screenshot and record the row in `tests/evidence/round4-results.md`
- [ ] T019 [US3] Join a video consultation on the device (S5) and capture the camera/microphone permission prompts and media flow evidence
- [ ] T020 [US3] Capture the `specs/032-android-release-readiness` physical-device rows for S10 (cold start, login persistence, back/foreground/restart, PSS attribution) plus a quick TalkBack/RTL pass

**Checkpoint**: Device rows `pass` — release-grade evidence exists.

---

## Phase 6: User Story 4 - Production Domain: Paymob Live + Release Smoke (Priority: P4)

**Goal**: Prove the real payment configuration and run the final smoke on
`https://dlinic.tech`.

**Independent Test**: junk webhook probe returns 403 HMAC failure (not 404),
and one genuine sandbox card checkout settles a payment via a signed webhook.

### Execution for User Story 4

- [ ] T021 [US4] On the production server, create/update the `clinic_payment_gateways` rows for server clinics 1 and 2 bound to the correct `clinic_staff_id`, storing the sandbox keys from `storage/app/private/paymob-doctor-accounts.local.json` via a secure direct transfer (never pasted in chat/logs; integration `6076917` into the card column for clinic 1; clinic-2 integration id into its method column once confirmed), methods remaining `enabled=false`
- [ ] T022 [US4] Probe `POST https://dlinic.tech/api/v1/payments/paymob/webhook/clinic/{1|2}` with a junk payload and record that it now returns **403 HMAC failure** instead of the current 404 "unbound integration"
- [ ] T023 [US4] Run the in-app Sandbox Verification flow per method (card first) until the row reaches `sandbox_verified` with the method still disabled; record `sandbox_verified_at` evidence in `tests/evidence/round4-results.md`
- [ ] T024 [US4] Perform a real sandbox card checkout on `https://dlinic.tech` with the Paymob test card, capture the genuine signed webhook settlement (redacted: HMAC verification log line, payment `pending → paid` transition, response-URL screenshot), and only then enable the method — re-disable immediately if go-live is not ordered
- [ ] T025 [US4] Run the production release smoke S1–S3/S7/S10 with freshly created `E2E-` prefixed test accounts and real-SMS OTP to the controlled test SIM (never attempt the fixed `000000` in production)
- [ ] T026 [US4] Post-run cleanup: leave payment methods in the approved state (disabled unless go-live was ordered), record the `E2E-` account ids for later removal, and confirm no test bookings remain attached to real patients — all noted in `tests/evidence/round4-results.md`

**Checkpoint**: Production rows `pass` (or `waived` with recorded reason).

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Consolidate evidence and close the round.

- [ ] T027 [P] Consolidate every phase's scenario rows (`pass|fail|waived`, screenshot/log paths) into `tests/evidence/round4-results.md` following `contracts/e2e-environments.md`
- [ ] T028 Append the Round 4 sign-off section (environment matrix results + Paymob evidence summary) to `FINAL_DELIVERY_AUDIT_REPORT.md`
- [ ] T029 Run `vendor/bin/pint` on every PHP file created/edited this round (all `tests/Browser/**/*.php` files and `tests/evidence/.gitignore`-adjacent changes)
- [ ] T030 Re-run the validation checklist in `specs/033-e2e-acceptance-testing/quickstart.md` end-to-end and confirm every "Expected" outcome is met
- [ ] T031 Update the completed checkboxes in `specs/033-e2e-acceptance-testing/tasks.md` and commit all round-4 artifacts on branch `saber` (no `git push` without an explicit user order)

---

## Dependencies & Execution Order

### Phase Dependencies

- **Phase 1 (Setup)**: no dependencies — start immediately.
- **Phase 2 (Foundational)**: depends on Phase 1; **blocks all user stories**.
- **Phase 3 (US1/Dusk)**: depends on Phase 2 only. MVP.
- **Phase 4 (US2/Emulator)**: depends on Phase 3 being green (cheap bugs first; also Constitution I — the one build happens after local suites pass).
- **Phase 5 (US3/Device)**: depends on Phase 4 (same APK, emulator-first triage).
- **Phase 6 (US4/Production)**: depends on Phase 5 (never write to production before hardware evidence exists).
- **Phase 7 (Polish)**: depends on all executed stories.

### Within Each User Story

- US1: T006–T012 are parallel (one file each, shared fixtures); T013 runs after all.
- US2/US3/US4: strictly sequential (single build, single phone, single production window).

### Parallel Opportunities

- T005 can run beside T003/T004 (different files).
- T006–T012 can all be written in parallel (7 independent files).
- T027–T030 in Phase 7 are parallelizable except where they read each other's output.

---

## Parallel Example: User Story 1

```text
Task: T006 OnboardingWorkspaceTest.php
Task: T007 PatientAuthOtpTest.php
Task: T008 BookingJourneyTest.php
Task: T009 PaymentLifecycleTest.php
Task: T010 ChatTelehealthTest.php
Task: T011 DoctorAdminHubTest.php
Task: T012 CrossClinicBoundariesTest.php
# Then: T013 run the full Dusk suite once all seven exist.
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Setup (T001–T002) and Foundational (T003–T005).
2. Write and green the seven Dusk journeys (T006–T013).
3. **STOP and VALIDATE**: `php artisan dusk` fully green.
4. Only then proceed to the single-build phases.

### Incremental Delivery

1. US1 green → browser acceptance closed (MVP).
2. US2 → app-shell acceptance on emulator.
3. US3 → hardware acceptance (FCM/camera/performance).
4. US4 → real Paymob sandbox proof + release smoke.
5. Phase 7 → sign-off report; round 4 done.

---

## Notes

- The fixed OTP `000000` is only valid in `local`/`testing` — never attempt it in production (T025 uses real SMS).
- Payment methods stay disabled on production until T024 passes, and are re-disabled unless go-live is explicitly ordered.
- No new application code or schema is expected this round; any bug found becomes a fix task on `saber` with a regression test, then the failed scenario row re-runs.
- Commit after each phase; no `git push` without an explicit user order.
