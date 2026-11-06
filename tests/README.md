# Clinic flow verification commands

```bash
php artisan test tests/Unit tests/Feature
npx vitest run tests/js
node tests/playwright_audit.cjs
python3 tests/simulator_runner.py
CLINICFLOWS_ANDROID_NAVIGATION_TIMEOUT=45 python3 tests/native_android_e2e_runner.py
```

Set `CLINICFLOWS_FIXTURES=true` for the deterministic local fixture. Android uses the host server at `10.0.2.2:8002`; `CLINICFLOWS_ANDROID_CDP_PORT` defaults to `9223`.

The Android evidence file records the selected `GoogleApiAVD` API 30
`x86_64` image, the arm64 debug artifact, install/launch status, and any
environment-limited CDP run. Keep generated screenshots, logs, cookies, and
tokens out of version control.
