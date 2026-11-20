# Implementation Tasks: Android Audit Production Readiness (Round 7)

- **Feature Code:** `035-android-production-readiness-round7`
- **Status:** In Progress

---

### Phase 1: Gateway & Service Refactoring
- [x] **Task 1.1:** Add `PaymobGateway::isSandbox(): bool` and populate `is_sandbox`, `sandbox_mock`, and `mode` for both mock and live initiation paths.
- [x] **Task 1.2:** Update `AppointmentService::initiatePatientPayment()` to resolve `is_sandbox_mock`, `is_sandbox`, and `gateway_mode` accurately using gateway methods and environment.
- [x] **Task 1.3:** Update `BookingFlowController::initiatePaymobPayment()` to enforce `is_live === false` whenever mode is not `production_live`.
- [x] **Task 1.4:** Update `.gitignore` to track `.specify/` SDD artifacts.

### Phase 2: Emulator Deployment & Runner Execution
- [ ] **Task 2.1:** Push updated `PaymobGateway.php`, `AppointmentService.php`, and `BookingFlowController.php` to emulator app storage.
- [ ] **Task 2.2:** Restart app process on emulator to refresh persistent PHP runtime and forward CDP port 9223.
- [ ] **Task 2.3:** Commit code and SDD files on branch `saber` so working tree is clean before audit run.
- [ ] **Task 2.4:** Run `node scripts/verify_android_final_signoff.mjs` and confirm 100% green exit code 0.

### Phase 3: Automated Testing & Remote Push
- [ ] **Task 3.1:** Run automated PHP test suite `php artisan test` and update `test-suite-execution.log`.
- [ ] **Task 3.2:** Commit updated evidence artifacts on `saber`.
- [ ] **Task 3.3:** Merge `saber` into `main` and push both branches to remote repository.
- [ ] **Task 3.4:** Deliver comprehensive final Arabic RTL report.
