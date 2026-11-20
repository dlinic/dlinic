# Implementation Plan: Android Audit Production Readiness (Round 7)

- **Feature Code:** `035-android-production-readiness-round7`
- **Target:** Android Emulator `emulator-5554` (Package: `com.mosaber.frostforestkeencom.mosaber.myclinic`)

---

## 1. Technical Design & Architecture

### A. Gateway Environment Binding (`PaymobGateway.php`)
- Implement `isSandbox(): bool`:
  - Inspect `this->credentials['mode']` / `extra_settings['mode']` / `config('services.paymob.mode')`.
  - Check for `test` or `sandbox` in `api_key`.
  - Check `! app()->isProduction()`.
- Mock path returns:
  - `'sandbox_mock' => true`, `'is_sandbox' => true`, `'mode' => 'sandbox_simulation'`
- Real Paymob API path returns:
  - `'sandbox_mock' => false`, `'is_sandbox' => $isSandbox`, `'mode' => $isSandbox ? 'sandbox_test' : 'production_live'`

### B. Appointment Service Layer (`AppointmentService.php`)
- Resolve `isSandboxMock = !empty($paymentResponse->rawData['sandbox_mock'])`.
- Resolve `isSandbox = $isSandboxMock || !empty($paymentResponse->rawData['is_sandbox']) || (method_exists($gateway, 'isSandbox') && $gateway->isSandbox()) || !app()->isProduction()`.
- Resolve `gatewayMode = $paymentResponse->rawData['mode'] ?? ($isSandboxMock ? 'sandbox_simulation' : ($isSandbox ? 'sandbox_test' : 'production_live'))`.
- Pass `is_sandbox_mock`, `is_sandbox`, and `gateway_mode` in returned data for new and reused payment sessions.

### C. Controller Layer (`BookingFlowController.php`)
- Consume `is_sandbox_mock`, `is_sandbox`, and `gateway_mode` directly from service data.
- Return `'is_live' => $mode === 'production_live' && ! empty($payment['redirect_url'])`.
- Return `'is_sandbox' => $isSandbox`.

### D. Documentation & Artifacts Tracking
- Update HMAC documentation in `verify_android_final_signoff.mjs` to state 20 standard transaction fields.
- Update `.gitignore` to track `.specify/spec.md`, `.specify/plan.md`, `.specify/tasks.md`, and `.specify/memory/constitution.md`.

---

## 2. Deployment & Verification Plan
- Push updated PHP files to emulator app storage.
- Restart app process on emulator to reload persistent PHP runtime.
- Update ADB port forward `tcp:9223`.
- Execute verification runner `node scripts/verify_android_final_signoff.mjs`.
- Execute test suite `php artisan test`.
- Commit code, evidence, and SDD artifacts, merge `saber` into `main`, and push to remote.
