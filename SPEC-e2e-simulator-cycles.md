# Spec: End-to-End Testing on Simulator (Mo Saber & New User Journey)

## Objective
Provide exhaustive, automated, and verified End-to-End (E2E) execution on the Android Simulator over port 8002 for:
1. **Cycle 1 (Mo Saber)**:
   - Login with phone `01099248764` and password `mosaber305`.
   - Start as an existing patient who has multiple linked doctors/clinics in the database.
   - Verify the auth cycle, tokens, and session persistence.
   - Verify doctor switching between Doctor 1 and Doctor 2.
   - Execute a full booking cycle (branch, service, calendar day, slot).
   - Execute the payment cycle (cash / paymob) and verify database record creation.
   - Verify post-booking screens (confirmation, queue tracker, appointment details).
2. **Cycle 2 (New Patient & New Doctor Addition)**:
   - Create a brand new user via registration flow.
   - Complete medical profile demographics.
   - Add a new doctor manually via QR code / clinic short code.
   - Execute the complete booking and payment cycle for this new doctor.
   - Verify all data is dynamic and strictly retrieved from the database.
3. **Negative Invariant**:
   - Zero language or theme buttons in any header across all screens.

## Tech Stack & Architecture
- Framework: Laravel 12.x + NativePHP Mobile
- Database: MySQL (`my_clinic`)
- Server: `php artisan serve --port=8002`
- Client: Android Simulator (`LightAVD`) via Chrome DevTools Protocol (CDP) & automated headless HTTP test harness (`tests/Feature/E2ESimulatorCyclesTest.php`)
- Test Runners: PHPUnit/Pest + Python CDP WebSockets automation script

## Capability Map
| Module ID | Responsibility | Depends On |
|---|---|---|
| `db-seeding` | Seed clinics, doctors, branches, services, and Mo Saber profile | — |
| `cycle1-auth` | Mo Saber login (`01099248764` / `mosaber305`) and token verification | `db-seeding` |
| `cycle1-switch` | Doctor switching between multiple clinics | `cycle1-auth` |
| `cycle1-booking` | Booking appointment and payment for Mo Saber | `cycle1-switch` |
| `cycle2-register` | Brand new patient registration and profile completion | `db-seeding` |
| `cycle2-add-doc` | Join new doctor via QR/code resolution | `cycle2-register` |
| `cycle2-booking` | Booking and payment with new doctor | `cycle2-add-doc` |
| `simulator-run` | Automated CDP execution on Android simulator port 8002 | All modules |

## Boundaries
- **Always do:** Verify database assertions after each mutation; test on simulator / headless harness; ensure port 8002 is active.
- **Never do:** Run any commands against user's physical phone (`192.168.1.3:5555`).

## Success Criteria
1. Mo Saber successfully logs in with `01099248764` / `mosaber305`.
2. Mo Saber can switch between multiple assigned clinics dynamically.
3. Appointments and payments are saved with proper foreign keys in MySQL.
4. New user registers, verifies OTP, adds a clinic doctor, and books an appointment.
5. All tests pass with zero failures.
