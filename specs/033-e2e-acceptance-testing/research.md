# Research — E2E Acceptance Testing (Round 4)

Each unknown from the strategy discussion is resolved below with a decision,
rationale, and rejected alternatives.

## R1 — Where to test Paymob: production domain vs tunnel vs local

**Decision**: Run the real Paymob sandbox flow against `https://dlinic.tech`.

**Rationale**:
- Paymob transaction callbacks require a publicly reachable HTTPS URL; `localhost` can never receive them.
- `dlinic.tech` is already verified live (health 200, webhook endpoints respond 422/403 correctly without signatures).
- The Paymob dashboard callback URLs are already set to `.../api/v1/payments/paymob/webhook/clinic/{1|2}`.
- No real transactions are in flight yet, so pointing sandbox traffic at production costs nothing.

**Alternatives rejected**:
- *cloudflared tunnel to local*: forces editing Paymob callback URLs twice (set + revert), introduces tunnel flakiness, and still doesn't prove the production path (config, HTTPS, WAF/bot-challenge on the real edge).
- *Fully mocked webhooks (status quo)*: already covered by the 1978-test automated suite; it cannot prove Paymob → production delivery.

## R2 — Emulator vs physical phone for release evidence

**Decision**: Emulator for repeatable automation loops; physical phone is
mandatory for release sign-off.

**Rationale**: `specs/032-android-release-readiness` explicitly states browser
and emulator runs do not satisfy release acceptance. FCM delivery, camera/mic
getUserMedia, real PSS memory, TalkBack and real network conditions exist only
on hardware.

**Alternatives rejected**: emulator-only sign-off (spec forbids it);
physical-only (too slow for iteration).

## R3 — Test ordering

**Decision**: local Dusk → emulator → physical phone → production domain.

**Rationale**: cheapest-to-most-expensive and safest-to-riskiest ordering; a
bug found in Dusk costs seconds to fix, the same bug found on production costs a
full rebuild + redeploy cycle. Also satisfies Constitution I (fast local
verification first).

## R4 — OTP strategy per environment

**Decision**: `AUTH_OTP_TEST_CODE=000000` for local Dusk/emulator/device phases
(enforced `local`/`testing` only, per `TestOtpCodeTest`); on production the OTP
is a real SMS to a controlled test SIM already in our possession.

**Rationale**: the fixed OTP is hard-locked outside local/testing; attempting to
use it in production would be a false test. The real SMS path itself needs one
verification on the production domain.

## R5 — Test data on production (Phase 4)

**Decision**: Use only the two known demo clinics (server ids 1 and 2) with
freshly registered test patient accounts created during the run, each with a
recognizable `E2E-` name prefix. Paymob methods stay `enabled=false` on
`clinic_payment_gateways` until the sandbox verification flow passes; they are
re-disabled immediately after evidence capture if not intended for go-live.

**Rationale**: keeps production data auditable and cleanable; Constitution IV
(no fabricated clinical data — payments run through the real sandbox, no fake
amounts or availability).

**Alternatives rejected**: seeding demo fixtures into the production DB
(violates the keep-production-clean rule and the seeder production guard).

## R6 — Webhook authenticity during the production phase

**Decision**: The automated suites keep using locally signed simulated Paymob
webhooks (they already pass). The production phase additionally captures ONE
genuine Paymob-sandbox webhook per method (card first) and verifies the HMAC
check, state-machine transition (`pending → paid`), and invoice settlement
against the real payload.

**Rationale**: simulated webhooks prove code paths; one genuine delivery proves
configuration (URLs, HMAC key, integration ids) — both are needed.

## R7 — Debug build policy

**Decision**: exactly ONE debug Gradle build, produced only after the full
local suites are green, reused for both emulator and physical phone.

**Rationale**: Constitution I forbids iterative builds during development; the
build is already approved for this final stage.
