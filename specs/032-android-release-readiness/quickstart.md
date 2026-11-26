# Validation quickstart — MyClinic Android release readiness

Run these gates in order from the repository root or an isolated copy of the gated source. The commands list the existing entry points. Complete the runner and source changes in the implementation plan before using the outputs as sign-off evidence.

## 0. Prepare the environment and cohort

- Record source HEAD, a content manifest or fingerprint of the exact included source (including relevant dirty and untracked inputs), and the trusted server deployment ID. Use a run-scoped output directory outside tracked release evidence. Build from an isolated copy of the gated inputs with separate device build configuration.
- Connect the user's physical Android phone over USB with USB debugging enabled. `adb devices -l` must show the intended physical device as `device`; select its explicit serial and confirm model, Android API, ABI, and WebView version. Do not use an emulator or browser as a substitute for phone acceptance. Keep server account and cryptographic material on the server and use the protected signing environment for the candidate.
- In the authorized non-production backend select Dr. Yassin and Dr. Farida with different clinics, branches and specialties. Select and verify three unique patient accounts for each doctor. Verify persisted service, schedule, availability, EMR, conversation, catalogue and order context. Per cohort, assign one patient to the successful provider journey, one to the unsuccessful or interrupted journey, and a third to retry or eligible cash. Exercise medical records, chat, store and cross-patient access within each cohort as specified. Activate each verified Sandbox account using the operator workflow. Retain sanitized proof of distinct merchants, ciphertext-only reads, key placement, restricted provisioning and callbacks. [Data model](data-model.md) · [Payment contract](contracts/paymob-sandbox.md)
- Paymob's dashboard option labelled `CASH` must be identified from that doctor's account before activation. Do not treat it as Kiosk or clinic cash-on-arrival without provider confirmation. If Paymob does not support Sandbox settlement for that exact integration type, keep it disabled and report settlement as **BLOCKED**; do not create a real-money payment.
- Create a private run directory and take the source snapshot before running the gates. Use the repository root for the sign-off commands.

```sh
mkdir -p /tmp/myclinic-android-release
myclinic_release_run=$(mktemp -d /tmp/myclinic-android-release/run-XXXXXXXX)
node scripts/verify_android_final_signoff.mjs --snapshot "$myclinic_release_run"
```

- Baseline code and route inventory with these read-only checks.

```sh
git status --short --branch
php artisan --version
php artisan route:list --path=mobile --except-vendor
php artisan route:list --path=payment --except-vendor
php artisan native:sync-android-config --check
```

## 1. Backend gate

Run the in-memory automated suites with an isolated test configuration and no cached runtime config or external provider access. Run the relevant additional suites if touched. Record test commands, counts, exit status and uncovered scenarios in the evidence.

```sh
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --compact --filter='Section[1-6].*AuditTest|PaymobEnvironmentProtectionTest|PaymentResilienceAndEdgeCasesTest|MultiTenantPaymentStrategyTest|WorkspaceBackendSecurityTest|Section3ClinicalRecordsAndFamilySecurityTest|EmrPrescriptionsAndRefillsSecurityTest|LiveChatSecurityAndIdorReviewTest|TelehealthAdversarialSecurityTest|StoreAdversarialSecurityTest|DoctorAdminHubAndSmartQueueDeepReviewTest|DoctorAdminPatientReflectionVerificationTest|ClinicFlowQueryBudgetTest'
```

For MySQL, the existing suite below runs migrations against the isolated schema named in its XML. Verify the configured server and disposable schema first. Add the necessary checkout, stock/order and callback/reconciliation overlap coverage on the release-equivalent engine and tenant topology.

```sh
vendor/bin/phpunit -c tests/Support/phpunit.mysql-concurrency.xml tests/Feature/ConcurrentAppointmentBookingMysqlTest.php
```

Expected outcome is all targeted healthy, error and authorization results passing, including wrong account, same-clinic unrelated actor, denied files and channels, and cross-clinic and branch scope. Verify amount and currency mismatch, malformed or invalid signature, replay, stale events, delayed inquiry, safe retry and exact current-state effects. Confirm both credential records and the server storage boundary. Fail or block the gate for any missing scenario or unverified prerequisite.

## 2. Pre-build UI gate

Compile web assets and run the frontend tests. Exercise the Arabic role/cohort matrix in an existing browser/development runtime against the trusted HTTPS server. `tests/playwright_audit.cjs --release-us1` covers first-launch Arabic onboarding, eight role/cohort logins in one browser context, explicit UI logout and protected-content cleanup between accounts, backend identity and clinic-scope readback, session rotation, patient home entry, and expired-token cleanup. The full unqualified release command remains blocked until authenticated Sections 2–6 coverage is available against the approved origin. All release actions use ordinary navigation and verifiable server records.

Prepare an owner-only (`0600`) JSON account file outside the repository. It contains exactly eight records: one doctor and three distinct patients for each of cohorts `A` and `B`, using distinct persisted clinic IDs. Each record has `cohort`, `clinicId`, `role` (`doctor` or `patient`), `phone`, and `password`. Keep this file in the authorized secret store; never add it to source control or copy its contents into evidence. Set the Android-pinned origin and Playwright target to the exact same HTTPS origin, plus the deployment ID, source fingerprint, and file path, then run:

```sh
export CLINICFLOWS_BASE_URL="https://<trusted-nonproduction-origin>"
export NATIVEPHP_ANDROID_TRUSTED_ORIGIN="https://<trusted-nonproduction-origin>"
export CLINICFLOWS_AUDIT_ACCOUNTS_FILE="/secure/path/us1-accounts.json"
export CLINICFLOWS_BACKEND_DEPLOYMENT_ID="<deployment-id>"
export CLINICFLOWS_SOURCE_FINGERPRINT="<source-fingerprint>"
node tests/playwright_audit.cjs --release-us1
```

The runner rejects HTTP and loopback origins, any target that differs from the pinned Android trusted origin, unpinned source fingerprints, repository-local or permissively readable account files, duplicate phones, and incomplete cohorts. During acceptance it blocks requests to any other origin and fails the run if one is attempted. It writes sanitized scenario evidence to a new directory under `/tmp/myclinic-android-release/`. It records identity-match booleans and correlation metadata only; it does not record passwords, phone numbers, profile values, tokens, or session cookies. Do not use the existing `--diagnostic` mode as release evidence.

```sh
npm run build
npm run test:vitest
npm run test:playwright
```

Expected outcome is a passing diagnostic [workflow matrix](contracts/android-workflows.md) for the final pre-build source and backend revisions. Confirm correct role data and request origin, persisted writes after reopening, localized errors and empty states, RTL in mobile viewports, session expiry and cache isolation. Browser results alone do not pass Android device acceptance. Record timestamp and result for both pre-build gates, then recheck their source and backend fingerprints. A fail, skip, or missing result withholds the build and install.

## 3. Build, inspect and install

Run `node scripts/verify_android_final_signoff.mjs --authorize-build "$myclinic_release_run"` from the repository root immediately before packaging. Continue only on exit zero. This requires both pre-build gates and the approved signing certificate, application ID and version. Recheck the packaging setup and use the authorized signing configuration from the protected environment. Run the package command in the isolated build copy with a new output directory. Bind the actual new APK path to `myclinic_release_apk` after inspecting the package output.

```sh
php artisan native:sync-android-config --check
php artisan native:package android --build-type=release --output="$myclinic_release_output" --no-tty --no-interaction
apksigner verify --print-certs "$myclinic_release_apk"
sha256sum "$myclinic_release_apk"
aapt dump badging "$myclinic_release_apk"
```

Confirm the new candidate is signed, has the intended application ID and a higher version code than the installed app, and is non-debuggable. Check the nested package and runtime bundle for server Paymob credentials, server decryption keys, database access material, copied data and seed fixtures. Confirm release logging and provider/WebView origin boundaries. Record artifact and signer fingerprints.

Before authorizing install, capture a read-only preflight for the explicitly selected physical phone. Verify the serial is present as `device`, `ro.kernel.qemu` equals `0`, and the installed app uses the same application ID. Pull only the installed APK for signature inspection; do not uninstall or clear anything. Hash the device serial for `deviceRef` and keep the raw serial out of evidence. Write `phone-install-preflight.json` with the source/deployment binding, timestamp, `isPhysical`, `qemuFlag`, hashed `deviceRef`, model/API/ABI/WebView, installed app ID/version/signer, candidate application ID/version/APK SHA-256/signer, `sameSigner`, `dataPreserved: true`, `installMethod: "adb-install-r"`, `uninstallAttempted: false`, `dataClearAttempted: false`, and an evidence path. If the device is absent, is an emulator, the app identity differs, the installed signer differs, or the candidate version is not higher, stop and mark installation **BLOCKED**. Android updates preserve data only when package identity, version progression and signer are compatible. [Android update rules](https://developer.android.com/google/play/app-updates) · [ADB](https://developer.android.com/tools/adb)

Place the inspected APK and its metadata inside the run directory. Run `node scripts/verify_android_final_signoff.mjs --authorize-install "$myclinic_release_run"` from the repository root and continue only on exit zero. The evaluator requires both the inspected candidate and the safe physical-phone preflight.

```sh
adb devices -l
adb -s "$myclinic_android_serial" shell getprop ro.product.model
adb -s "$myclinic_android_serial" shell getprop ro.build.version.sdk
adb -s "$myclinic_android_serial" shell getprop ro.product.cpu.abi
adb -s "$myclinic_android_serial" install -r "$myclinic_release_apk"
```

Record build and installation times after both gate timestamps, then verify the installed package, version, signer and APK SHA-256 match the inspected candidate. Save only a hashed device reference in `physical-phone.json`; the raw ADB serial must not be written to the evidence.

## 4. Verify the installed candidate and decide

1. Use the NativePHP app on the user's physical phone through visible taps or compatible Android UI automation. Perform first launch, all eight logins, both role journeys, account/workspace changes, back, background/foreground, restart, network recovery and all in-scope Arabic states. Check the actual user-facing Paymob Sandbox handoff and return. Confirm persistence on the trusted server. Website/Playwright and emulator/CDP/SQLite results are supporting diagnostics only and cannot pass this gate.
2. For each doctor, complete a genuine Paymob Sandbox success and at least one unsuccessful or interrupted attempt, with no real-money charge. Match the distinct merchant, provider transaction and authenticated Processed callback to the server attempt, appointment and one financial effect. The Response callback only displays outcome; it cannot settle. Inspect correlation and outcomes through redacted evidence. Verify retries and pending recovery as specified.
3. For each role, hold phone/backend/network conditions fixed. Use normal taps and capture at least 20 timings per class with an agreed usable destination marker. Cold is an in-app screen opened without a warm view cache. Warm is a main-tab switch in an existing authenticated context. Record nearest-rank p95 (rank 19 of 20), with limits of 200 ms warm and 3 seconds cold. Time checkout/provider waiting separately, including time to server-confirmed status. Following a warmed baseline, run three identical six-section role journeys. Capture total attributable app and WebView PSS, deduplicating processes, from the same profile at baseline and after the repeats. Growth must be below 75 MB. Capture zero crashes, ANRs and fatal UI errors. [Android memory diagnostics](https://developer.android.com/topic/performance/memory/guide/webview-memory)
4. Bind the evidence report to source, server, physical phone profile, exact candidate hash and signature. Record and retain **BLOCKED** for a failed or absent required scenario. Name any missing Farida credentials, unknown trusted server-side credential storage, unsafe/missing candidate phone installation, missing phone results, and absent genuine Paymob evidence for either doctor independently.

Run `node scripts/verify_android_final_signoff.mjs --evaluate "$myclinic_release_run"` from the repository root to write the final decision and links to the gate reports. A run that stops before packaging still records build and install authorization, the candidate and provider blockers, and the source fingerprint. Candidate APK identity fields stay empty until the gated artifact exists.
