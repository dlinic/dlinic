# Implementation Plan: E2E Acceptance Testing (Round 4)

**Branch**: `saber` | **Date**: 2026-12-05 | **Spec**: drafted from the E2E strategy discussion (formal `spec.md` to be generated via `/speckit-specify` when out of Plan mode)

**Note**: This plan was authored under OpenCode Plan mode, so artifacts live in
`/home/mosaber/.opencode/plan/033-e2e-acceptance-testing/` instead of the repo
`specs/` directory. Copy them to `specs/033-e2e-acceptance-testing/` when
execution mode is available.

## Summary

Round 4 closes delivery sign-off with a staged E2E acceptance run across four
environments, ordered by cost and risk: (1) local browser E2E via Laravel Dusk
against an isolated SQLite database, (2) one approved debug APK on the Android
emulator against a local backend, (3) the same APK on a physical phone over
Wi-Fi against a local backend, and (4) a production-domain smoke on
`https://dlinic.tech` limited to the flows that cannot be tested anywhere else:
real Paymob sandbox checkout + signed webhook delivery and the final release
smoke. No new application features are added; this plan only exercises existing
behavior and records evidence.

## Technical Context

**Language/Version**: PHP 8.3 / Laravel 12 (Laravel Dusk 8.9, PHPUnit 11)

**Primary Dependencies**: Laravel Dusk + Chrome for Testing (`~/.cache/dusk-chrome`), NativePHP Android (WebView) with one approved debug Gradle build, Paymob sandbox (EGP), optional cloudflared tunnel (rejected as primary, kept as fallback)

**Storage**: No schema changes. Test state lives in `database/dusk.sqlite` (local), `tests/evidence/` (artifacts), and the existing `clinic_payment_gateways` sandbox columns on the production server during Phase 4.

**Testing**: `php artisan dusk` (browser), existing PHPUnit suites (1978 passed baseline after `bd44cb96`), `verify_android_final_signoff.mjs` gates, manual scripted scenarios on the physical device.

**Target Platform**: Linux dev host; Android emulator + one physical Android phone; production VPS at `dlinic.tech` (Hostinger).

**Project Type**: Web + mobile (NativePHP WebView app over Laravel Blade/API).

**Performance Goals**: Per `specs/032-android-release-readiness` (UI activation to usable content, PSS attribution, cold/warm separation). Not re-defined here.

**Constraints**: Constitution I — exactly ONE debug Gradle build for this round (already approved); Constitution II — no ADB spam on the user's phone, physical interactions limited to scripted final verification; temporary OTP `000000` works ONLY in `local`/`testing`; Paymob methods stay disabled on production until a sandbox checkout + webhook genuinely passes.

**Scale/Scope**: 8 demo accounts across 2 clinics (server clinic ids 1 and 2), six user-journey sections already defined in `archive/emulator/android-app-audit/PLAN.md`.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| # | Principle | Status | Notes |
|---|---|---|---|
| I | Decoupled Fast Verification | PASS | Phases 1–3 verify via local backend; only ONE release-time debug build is performed, after all Dusk suites are green. |
| II | Zero Device & ADB Abuse | PASS | Physical-device steps are scripted, bounded, and user-initiated; no repeated `adb am start` loops. |
| III | Log-Driven Diagnostics | PASS | Failures are diagnosed from `storage/logs/laravel.log`, Dusk browser logs, and `adb logcat` captures — no tinker probing. |
| IV | Anti-Fabrication & Clinical Integrity | PASS | Paymob runs use the real sandbox (Paymob test cards), never mocked amounts; empty states asserted as empty. |
| V | Multi-Tenant Isolation & Anti-IDOR | PASS | Cross-clinic IDOR scenarios are part of the Dusk/API acceptance matrix. |
| VI | Arabic RTL Precision | PASS | RTL rendering assertions included in browser and device scenarios. |
| VII | Exhaustive Delivery Gate | PASS | Round is DONE only when every scenario row is green in all four environments or explicitly waived. |

**Violations**: none to justify. Constitution I is respected, not violated (single approved build).

## Project Structure

### Documentation (this feature — current Plan-mode location)

```text
/home/mosaber/.opencode/plan/033-e2e-acceptance-testing/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
└── contracts/
    ├── e2e-environments.md
    ├── acceptance-scenarios.md
    └── paymob-live-verification.md
```

Final home (once out of Plan mode): `specs/033-e2e-acceptance-testing/` with the
same layout plus `tasks.md` from `/speckit-tasks`.

### Source Code (repository root — existing, no new code required)

```text
tests/
├── Browser/            # Dusk E2E suite (extend ExampleTest into journey tests)
├── evidence/           # run artifacts: screenshots, logs, release reports
└── Support/            # phpunit configs incl. MySQL-concurrency suite

scripts/
└── verify_android_final_signoff.mjs   # release gates (snapshot/authorize/evaluate)

nativephp/android/     # generated Android project for the ONE debug build

storage/logs/laravel.log   # primary diagnostic source per Constitution III
```

**Structure Decision**: reuse existing test infrastructure; the feature adds
test scenarios and evidence, not application code.

## Complexity Tracking

None — no constitution violations to justify.
