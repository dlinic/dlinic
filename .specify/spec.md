# Feature Specification: Android Audit Production Readiness & Reviewer Remediation (Round 7)

- **Feature Code:** `035-android-production-readiness-round7`
- **Scope:** Dynamic Gateway Environment Binding (Test/Sandbox vs Production Live), Exact 20-Field HMAC Documentation, and Git Tracking for SDD Artifacts.
- **Status:** Approved / Implementing

---

## 1. Problem Statement & Reviewer Feedback Analysis (Round 6 Review)
In Round 6 review, the reviewer confirmed that all 4 previous issues (genuine unlinked order with valid HMAC, duplicate webhook idempotency with database state immutability, complete token redaction, and simulated settlement labeling) passed 100%.

One core engineering note and two documentation notes were raised:
1. **Core Gateway Mode Classification Binding to Gateway Environment:**
   - In `AppointmentService.php`, any response missing `sandbox_mock` or `is_sandbox` previously fell back to `production_live`.
   - In `PaymobGateway.php`, the non-mock path (when actual Paymob HTTP calls are made) did not pass `is_sandbox`, `sandbox_mock`, or `mode` in `rawData`.
   - As a result, a non-mock test/sandbox Paymob integration could erroneously be described as `production_live`.
   - *Requirement:* Bind classification directly to the gateway's actual environment configuration:
     - Implement `PaymobGateway::isSandbox(): bool` evaluating `mode`, `api_key`, `extra_settings`, and `app()->isProduction()`.
     - In `PaymobGateway::initiatePayment()`, pass explicit `'is_sandbox'`, `'sandbox_mock'`, and `'mode'` in `rawData` for both mock (`sandbox_simulation`) and real (`sandbox_test` or `production_live`) paths.
     - In `AppointmentService.php`, accurately determine `is_sandbox` and `gateway_mode` using gateway methods and application environment, ensuring non-production environments never claim `production_live`.
     - In `BookingFlowController.php`, enforce `'is_live' => $mode === 'production_live' && ! empty($payment['redirect_url'])`.

2. **HMAC 20-Field Documentation Alignment:**
   - The HMAC concatenation function in `scripts/verify_android_final_signoff.mjs` concatenates exactly 20 values (`amount_cents`, `created_at`, `currency`, `error_occured`, `has_parent_transaction`, `id`, `integration_id`, `is_3d_secure`, `is_auth`, `is_capture`, `is_refunded`, `is_standalone_payment`, `is_voided`, `order.id`, `owner`, `pending`, `source_data.pan`, `source_data.sub_type`, `source_data.type`, `success`).
   - *Requirement:* Align all documentation, comments, and reports to state **20 standard transaction fields**.

3. **SDD Artifacts Git Tracking:**
   - `.specify/` was excluded by `.gitignore:33`.
   - *Requirement:* Whitelist and track `.specify/` artifacts (`spec.md`, `plan.md`, `tasks.md`, `memory/constitution.md`) in Git commits for reviewer auditing.

---

## 2. Acceptance Criteria
- [x] **AC 1:** `PaymobGateway::isSandbox()` correctly returns `true` for mock, test keys, test mode, or non-production environment.
- [x] **AC 2:** `PaymobGateway::initiatePayment()` passes explicit `is_sandbox`, `sandbox_mock`, and `mode` for both mock and live paths.
- [x] **AC 3:** `AppointmentService::initiatePatientPayment()` sets `gateway_mode` accurately (`sandbox_simulation`, `sandbox_test`, or `production_live`).
- [x] **AC 4:** `BookingFlowController.php` guarantees `is_live === false` whenever mode is not `production_live`.
- [x] **AC 5:** HMAC computation is formally documented across all 20 standard transaction fields.
- [x] **AC 6:** `.specify/` SDD artifacts are tracked and committed into Git on `saber` and `main`.
