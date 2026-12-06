# Feature Specification: E2E Acceptance Testing (Round 4)

**Feature Branch**: `saber` (feature id `033-e2e-acceptance-testing`)

**Created**: 2026-12-05

**Status**: Draft

**Input**: User request to E2E test the application, asking whether to test live
on the main domain, locally on an emulator, or on a physical phone. The strategy
discussion resolved this into a four-phase staged acceptance run (see
`research.md` R3).

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Local Browser E2E (Dusk) (Priority: P1) 🎯 MVP

Run the full user-journey matrix (onboarding, OTP auth, booking, simulated
payment, chat/telehealth, doctor hub, IDOR boundaries) as Laravel Dusk browser
tests against the isolated dusk SQLite database, with the fixed test OTP and
simulated signed Paymob webhooks.

**Why this priority**: cheapest and fastest environment; every bug found here
costs seconds to fix, and all later phases require this suite green
(Constitution I: decoupled fast verification first).

**Independent Test**: `php artisan dusk` passes end-to-end with screenshots;
no Android build or production access needed.

**Acceptance Scenarios**:

1. **Given** a freshly seeded `database/dusk.sqlite`, **When** a patient
   completes onboarding → OTP login → booking, **Then** the appointment is
   confirmed with Arabic RTL rendering intact.
2. **Given** a simulated signed Paymob webhook, **When** it is delivered for a
   pending invoice, **Then** the payment flips `pending → paid` and the
   appointment settles.
3. **Given** a patient of clinic A, **When** they request a resource of
   clinic B, **Then** the app returns 403/404 with no data leakage.

### User Story 2 - Emulator Run with the Single Debug Build (Priority: P2)

Package exactly ONE approved debug APK, install it on the Android emulator,
point it at the local backend, and run the scripted journey loops capturing
evidence.

**Why this priority**: verifies packaging, the WebView bridge, cookies and RTL
in the real app shell — repeatable automation without touching the user's
phone (Constitution I: one release-time build).

**Independent Test**: the APK installs on the emulator and the scripted
journeys S1–S6/S8 complete against `php artisan serve`.

**Acceptance Scenarios**:

1. **Given** the debug APK on the emulator, **When** a booking payment runs,
   **Then** the simulated webhook completes the lifecycle inside the WebView.
2. **Given** `scripts/verify_android_final_signoff.mjs --snapshot`, **When**
   it runs against the build, **Then** the gate records source fingerprint and
   environment rows.

### User Story 3 - Physical Phone over Wi-Fi (Priority: P3)

Install the same APK on the real phone, connect it to the local backend over
Wi-Fi, and capture what only hardware can prove: real FCM push, camera/mic for
the video call, real performance, TalkBack, cold start.

**Why this priority**: `specs/032` forbids emulator-only release evidence;
hardware is required for sign-off, but it comes after cheap environments
catch the easy bugs.

**Independent Test**: scripted device rows pass on the phone; a real FCM
notification arrives and a video call joins with camera preview.

**Acceptance Scenarios**:

1. **Given** the phone on the same Wi-Fi as the dev host, **When** a chat
   message triggers a push, **Then** the FCM notification is delivered to the
   device (bounded ADB use per Constitution II).
2. **Given** a started video consultation, **When** the patient joins, **Then**
   camera/mic permission prompts appear and media flows.

### User Story 4 - Production Domain: Paymob Live + Release Smoke (Priority: P4)

On `https://dlinic.tech`, register the sandbox gateway rows for server
clinics 1 and 2, run the in-app sandbox verification, prove a genuine signed
Paymob webhook (403 HMAC probe instead of today's 404), complete one real
sandbox card checkout, and run the final release smoke with `E2E-` accounts
and real-SMS OTP.

**Why this priority**: Paymob callbacks require public HTTPS; this is the only
environment where the real payment configuration can be proven, and it is
last because it writes to the production database.

**Independent Test**: junk-payload webhook probe returns 403 HMAC failure
(integration recognized), and a real sandbox checkout flips a payment
`pending → paid` via a genuine webhook; methods stay disabled until then.

**Acceptance Scenarios**:

1. **Given** configured `clinic_payment_gateway` rows (sandbox keys,
   integration `6076917` for clinic 1, clinic-2 integration id confirmed),
   **When** a junk POST hits the clinic webhook, **Then** the response is 403
   HMAC failure, not 404 unbound integration.
2. **Given** a sandbox-verified card method, **When** a real sandbox checkout
   completes with the Paymob test card, **Then** the signed webhook settles
   the invoice and the method may only then be enabled.
3. **Given** `E2E-` prefixed test accounts, **When** the release smoke runs
   (S1–S3, S7, S10), **Then** every row is green with RTL and empty-state
   evidence captured.

## Non-Goals

- No new application features or schema changes.
- Platform billing (`/api/v1/billing/paymob/webhook`) stays simulated.
- No production go-live of payment methods without an explicit user order
  after evidence review.
