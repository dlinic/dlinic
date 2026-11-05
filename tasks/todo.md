# Tasks: E2E Simulator Cycles

- [ ] Task 1: Create Database Seeder `MoSaberE2ESeeder.php`
  - Acceptance: Seeds 3 clinics with branches/services/schedules and Patient "Mo Saber" (`01099248764` / `mosaber305`)
  - Verify: `php artisan db:seed --class=MoSaberE2ESeeder` succeeds and records exist in MySQL
  - Files: `database/seeders/MoSaberE2ESeeder.php`

- [ ] Task 2: Implement Complete Automated E2E Feature Test `E2ESimulatorCyclesTest.php`
  - Acceptance: Tests Cycle 1 (Mo Saber login, clinic switch, booking, payment) & Cycle 2 (New user register, add doctor, booking)
  - Verify: `php artisan test --filter=E2ESimulatorCyclesTest` passes with 100% assertions
  - Files: `tests/Feature/E2ESimulatorCyclesTest.php`

- [ ] Task 3: Ensure Port 8002 & Simulator DevTools Sync
  - Acceptance: Port 8002 is actively listening and responsive; Android simulator CDP port is forwarded
  - Verify: `curl http://127.0.0.1:8002/mobile/preferences` returns 200; `adb -s emulator-5554 forward tcp:9222 ...` works
  - Files: `tests/simulator_runner.py`

- [ ] Task 4: Run Simulator Live E2E Automation & Capture Evidence
  - Acceptance: Python CDP script drives simulator through both cycles, verifies no header buttons, takes final screenshot
  - Verify: `python3 tests/simulator_runner.py` completes with zero failures
  - Files: `tests/simulator_runner.py`, `brain/.../simulator_verified_screen.png`
