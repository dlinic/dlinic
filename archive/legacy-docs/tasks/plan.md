# Implementation Plan: E2E Simulator Cycles

## Phase 1: Database Baseline & Seeding
1. Create a dedicated seeder `MoSaberE2ESeeder.php`:
   - Specialities: Pediatrics & Dentistry.
   - Doctor 1 (Clinic 1): "د. سارة أحمد حسن" (مجمع الأمل الطبي للأطفال, code: `AMAL01`, QR: `qr_amal01`).
   - Doctor 2 (Clinic 2): "د. طارق محمود المنشاوي" (مركز النخبة لطب الأسنان, code: `NOKHBA02`, QR: `qr_nokhba02`).
   - Doctor 3 (Clinic 3 - for new user addition): "د. كريم سامي الشريف" (عيادة الشريف للعيون, code: `SHERIF03`, QR: `qr_sherif03`).
   - Create Branches, Services (with pricing), and Schedules for all clinics.
   - Seed Patient "Mo Saber" (`01099248764`) with bcrypt password `mosaber305` and link to Clinic 1 and Clinic 2.

## Phase 2: Automated Test Harness (`E2ESimulatorCyclesTest.php`)
1. Test Cycle 1:
   - Login with `01099248764` and `mosaber305`.
   - Verify issued token, global profile, and assigned clinics.
   - Switch active clinic from Clinic 1 (`AMAL01`) to Clinic 2 (`NOKHBA02`).
   - Fetch services, calendar days, and available slots from DB.
   - Create appointment and pay with cash / Paymob.
   - Assert database records in `appointments` and `payments`.
2. Test Cycle 2:
   - Generate unique random new patient phone.
   - Submit registration and verify OTP.
   - Complete medical profile (allergies, chronic diseases, emergency phone).
   - Resolve Doctor 3's QR/code (`SHERIF03`) and join clinic.
   - Book appointment with Doctor 3 and verify database record.

## Phase 3: Android Simulator CDP Verification
1. Launch Android simulator (`LightAVD`) and forward DevTools port 9222.
2. Ensure Laravel runs on `http://127.0.0.1:8002` (accessible from simulator via `http://10.0.2.2:8002`).
3. Run python CDP runner executing the UI clicks and verifying clean headers and dynamic data.
4. Capture final screenshot as verification evidence.
