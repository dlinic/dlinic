# Contract: E2E Environment Matrix

One acceptance scenario executes in one or more environments. A scenario is
"done for the round" only in the environments marked for it below.

| Environment | Base URL | Database | OTP | Payment | Evidence home |
|---|---|---|---|---|---|
| `dusk` (local browser) | `http://127.0.0.1:8000` served by Dusk | `database/dusk.sqlite` (isolated, gitignored) | fixed test code `000000` | simulated signed webhooks | `tests/Browser/screenshots` |
| `emulator` (Android debug build) | local backend via emulator host mapping | local MySQL/sqlite dev DB | fixed test code | simulated | `tests/evidence/round4-emulator-*` |
| `device` (physical phone, same Wi-Fi) | `http://<dev-host-LAN-IP>:8000` with `NATIVEPHP_ANDROID_TRUSTED_ORIGIN` set accordingly | same local DB | fixed test code | simulated | `tests/evidence/round4-device-*` |
| `prod` (release smoke) | `https://dlinic.tech` | production DB (central + per-clinic) | real SMS to controlled test SIM | **real Paymob sandbox** (methods gated) | `tests/evidence/round4-prod-*` |

Rules:
1. Phases run strictly in order: `dusk → emulator → device → prod`. A phase with
   any `fail` row blocks the next phase.
2. The fixed OTP must never be attempted outside `local`/`testing`
   (enforced in code by `TestOtpCodeTest` and config default `false`).
3. Production writes are limited to: `E2E-` prefixed test accounts, their own
   bookings/payments, and `clinic_payment_gateways` sandbox columns.
4. Every environment must capture at least one RTL-rendering screenshot
   (Constitution VI) and one empty-state assertion (Constitution IV).
