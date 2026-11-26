# Implementation Plan — MyClinic Android release readiness

**Git branch** `saber` · **Spec Kit feature** `032-android-release-readiness` · **Date** 2026-11-21 · [Feature specification](spec.md)

**Production decision: BLOCKED.** Latest local checks after the seeder hardening pass: Laravel **1,388 passed / 7 skipped / 7,354 assertions**, dedicated MySQL overlap **5 passed / 83 assertions**, Vitest **71 passed across 7 files**, and the Vite build passed. NativePHP Mobile is now **3.3.12**; these results do not establish release acceptance. A **1.0.24 debug** package was installed on the user's Vivo V2237 (Android 15 / API 35) and passed only a basic launch smoke check. It is not signed for release and was not exercised through the six-section cohort. The phone is not currently visible through ADB. There is no current trusted Android HTTPS deployment, authorized eight-account release cohort, verified and separately provisioned Sandbox setup for both doctors, provider-signed public callback result, release signing key, exact signed release candidate, or phone performance evidence. The worktree remains dirty and uncommitted, so a clean-source release provenance record is also absent. No real payment was charged. The earlier emulator reports and the debug phone smoke are diagnostics only and do not satisfy FR-013 or SC-001–SC-006.

## Summary

Audit the six Android sections against one trusted Laravel backend for both roles. Exercise Yassin and Farida in separate clinics, branches, specialties, and Paymob Sandbox accounts, with three unique patient accounts per doctor. Fix defects in the existing controllers, services, and Blade flows. Keep checkout, callbacks, refunds, and reconciliation on the server, scoped to the selected doctor’s account. Preserve the existing dirty worktree and keep the work local.

## Technical Context

- **Language and dependencies** — PHP 8.3, Laravel 12.69, NativePHP Mobile targeted to the `~3.3.12` patch line, Blade, Alpine, Tailwind, Vite, and the existing Paymob Accept checkout integration. Do not approve a candidate containing NativePHP Mobile below 3.3.11; review project-owned Android overrides against the patched upstream source before packaging.
- **Storage** — Trusted server-side relational database using the project’s tenant connections. Use the release database engine for concurrent workflow tests. The Android shell handles presentation and device integration. The server owns clinical, booking, store, and payment records.
- **Testing** — PHPUnit for business rules and isolation, Playwright only as a pre-build diagnostic, and visible interaction or compatible Android UI automation on the user's physical phone for the exact signed candidate. Browser and emulator checks cannot substitute for phone acceptance. Use a dedicated non-production backend and genuine Paymob Sandbox events for the provider gate.
- **Platform** — Android NativePHP WebView. Repository defaults are minimum API 30 and compile/target API 36. The target acceptance device is the user's Vivo V2237 on Android 15 / API 35; record its current ABI and WebView version after USB reconnect. Preserve its app and user data. Historical GoogleApiAVD API 30 x86_64 runs are not final-device evidence.
- **Performance** — Per role, collect at least 20 timings each for warm main-tab switches and cold in-app opens. P95 must be at most 200 ms and 3 seconds respectively. App and attributable WebView memory growth must stay under 75 MB after three six-section journeys. Measure provider wait separately.
- **Scope** — Six sections, two roles, eight unique accounts, two clinics, two branches, two specialties, and two Paymob Sandbox merchant accounts. Retain existing eligible cash and cash-on-delivery flows. Online Android checkout uses doctor-owned Paymob Sandbox exclusively.

## Constitution Check

| Principle | Design gate | Phase 1 result |
| --- | --- | --- |
| I. Decoupled fast verification | Pass the backend and real-data pre-build UI gates before building and installing the final Android candidate. | Defined in the [validation guide](quickstart.md). |
| II. Respect for user devices | The user explicitly authorized full end-to-end testing on their physical Android phone. Limit ADB to device identification, metadata, a compatible data-preserving install, and the requested app flows; never uninstall or clear device/application data. | Justified exception to the constitution's screenshot-only default: user explicitly requested testing on the phone. Phone-only final candidate checks are defined; stop if a signer-compatible update cannot preserve existing data. |
| III. Log-driven diagnostics | Reproduce defects in tests and correlate sanitized server logs and request IDs. | Evidence fields and gate order defined. |
| IV. Clinical and financial integrity | Derive data from the authorized backend. Use transactions and locking for slot, stock, and settlement writes. | Ownership and state transitions defined in the [data model](data-model.md). |
| V. Tenant isolation | Verify role, actor, tenant, branch, and object relationships for reads, mutations, files, and channel access. | Negative cases defined in the [mobile contract](contracts/android-workflows.md) and [payment contract](contracts/paymob-sandbox.md). |
| VI. Arabic RTL | Exercise localized success, empty, and error states on both UI gates. | Screen and device checks defined. |
| VII. Exhaustive delivery | Trace every scenario to a result for the exact source state, backend, and candidate. | Release remains blocked until the execution evidence passes. |

The design meets the planning gates. One justified exception to Principle II is required because the user explicitly requested end-to-end app testing on their physical phone; the scope is limited to the authorized acceptance flows and safe package update. Runtime security and release gates still require execution evidence.

## Implementation sequence

1. **Inventory and baseline.** Record Git HEAD and scoped dirty-source fingerprints. Map existing routes, screens, and actions to the six-section matrix. Classify prior evidence by source, backend, build, and payment mode. Identify the app/server transport and trusted role and tenant context.
2. **Secure the data, payment path, and Android runtime.** Enforce trusted server ownership, ciphertext-only credential readback, and restricted provisioning. Bind attempts to a doctor, credential generation, and server quote. Use the same locked settlement checks for webhook and inquiry. Fix verified authorization, state, and persistence defects. Upgrade NativePHP to the reviewed patched 3.3.12 line in an isolated source copy and merge the four project-owned Android source overrides against upstream; preserve all existing work and verify the effective packaged Kotlin, PHPWebViewClient asset handler, bridge policy, and cookie/request-log redactions.
3. **Provision the release rehearsal.** Use authorized non-production backend records for the two cohorts. Configure both doctors through the server operator workflow and verify redacted storage and merchant separation. Generate and register each doctor’s callback URLs with Paymob before genuine settlement testing; blank optional provider callback fields may be used for initiation-only checks, not settlement approval.
4. **Pass the backend and pre-build UI gates.** Run targeted tests and real-database overlap checks. Validate six sections across the role and cohort matrix through the trusted backend in the development UI. Resolve failures and repeat both gates for the final source and server revisions.
5. **Build, inspect, and install the final candidate.** After both pre-build gates and the NativePHP patched-source gate pass, package the intended release profile. Verify signer, version, hash, patched native sources, and secret exclusions. Install that exact artifact on the physical phone with a data-preserving update only. Android requires an update to match the installed application's identity and signing certificate (or a valid signing-key rotation); an incompatible signature must stop installation, never trigger an uninstall or data clear. [Android app updates](https://developer.android.com/google/play/app-updates) · [App signing](https://developer.android.com/studio/publish/app-signing)
6. **Verify the installed candidate and decide.** Prove both roles and cohorts, lifecycle and RTL, measured performance, and genuine Paymob Sandbox success and unsuccessful or interrupted scenarios for each doctor on that phone. Record **BLOCKED** for any failed or absent mandatory evidence, explicitly including Farida’s credentials, secure server-side storage, safe signed-candidate installation, phone evidence, and genuine provider evidence.

## Project Structure

### Documentation

- [Research and decisions](research.md)
- [Data model and state transitions](data-model.md)
- [Android screen and evidence contract](contracts/android-workflows.md)
- [Paymob Sandbox contract](contracts/paymob-sandbox.md)
- [Validation quickstart](quickstart.md)

### Source

| Area | Existing paths |
| --- | --- |
| Mobile routes and UI | `routes/mobile.php`, `app/Http/Controllers/Mobile/`, `app/Services/Mobile/`, `resources/views/mobile/`, `resources/js/mobile/` |
| Identity and protected modules | `app/Http/Middleware/`, `Modules/Auth/`, `Modules/Clinic/`, `Modules/Patient/`, `Modules/Chat/`, `Modules/VideoCall/`, `routes/channels.php` |
| Booking and payments | `Modules/Appointment/`, `Modules/Payment/`, `app/Console/Commands/ReconcilePendingPaymentsCommand.php`, `database/migrations/` |
| Packaging and verification | `config/nativephp.php`, `scripts/verify_android_final_signoff.mjs`, `tests/Feature/`, `tests/js/mobile/`, `tests/playwright_audit.cjs` |

Reuse the server-rendered mobile routes over HTTPS through a dedicated, first-party origin in the NativePHP shell. Adapt WebView navigation and bridge boundaries explicitly. Test this transport in the target WebView, including authenticated sessions and provider return.

## Complexity Tracking

The payment lifecycle needs a shared settlement path because callback and reconciliation can race on the same persisted payment. The HTTPS boundary keeps credentials and authoritative writes outside the packaged runtime.

## Local handoff — 2026-11-24

The release decision remains **BLOCKED**. Historical local regression results are not a substitute for the current source and exact phone candidate. NativePHP was subsequently upgraded to 3.3.12 and a debug smoke build was installed, but the trusted-server, cohort, per-doctor credential, release-equivalent database, release-signing, safe exact-package update, genuine provider and phone performance evidence remain absent. Build and installation remain gated on successful pre-build, dependency, and source review checks.

Two verified payment paths were tightened locally. Status polling now limits clinicians to assigned appointments and delegated finance staff to permitted branches. Callbacks reject credential-generation mismatches. Submitted gateway secrets are no longer flashed into session input, and MySQL overlap tests cover duplicate callbacks, concurrent checkout initiation, callback/reconciliation, and superseded late capture. Remaining payment work includes legacy attempt recovery, refund authorization/recovery, rotation with outstanding attempts, and merchant/Test integration attestation. Trusted-backend and browser pre-build runs, doctor-owned Sandbox verification, and exact-candidate physical-phone execution remain open.

### Physical-phone acceptance update — 2026-11-26

- User-directed final device is the user's Vivo V2237 / Android 15 (API 35), connected over USB when available. The last ADB inventory during planning showed no connected device; wait for the phone and select its explicit serial. Do not route final acceptance through an emulator or website.
- A 1.0.24 / versionCode 9 debug package was previously installed over the existing app and passed only launch and basic RTL/form smoke checks. This is not a signed release candidate and does not pass any of the six-section acceptance gates.
- Preserve the existing installation and all phone data. Use `adb install -r` only after verifying that the candidate's application ID matches, its version code is greater, and its signer is compatible with the installed package. If the signer differs, stop and mark the candidate install blocked; never uninstall or clear data to work around it. Android's update checks bind package identity and signer; `-r` does not bypass an incompatible signature. [Android app updates](https://developer.android.com/google/play/app-updates) · [ADB](https://developer.android.com/tools/adb)
- Current blockers include the missing trusted HTTPS release backend/cohort access, independently verified doctor-specific Paymob Sandbox integrations and encrypted provisioning evidence, public callback delivery, authorized release signing key, clean source provenance, exact signed candidate, and candidate-bound phone performance and six-section evidence. No real charge or phone data wipe is permitted.
