# Spec: Mobile Journey Verification & Quality Assurance

## 1. Overview & Objectives
Comprehensive audit and automated verification of the mobile patient journey in **Dlinic / My Clinic**, ensuring:
- **Clean Headers**: Zero language switcher or theme toggle buttons in page headers across all mobile flows.
- **Flawless End-to-End User Journeys**:
  1. Onboarding & Preferences (Language selection & theme setup).
  2. Authentication: Normal Password Login, OTP Login, Forgot Password, New Password, Registration, Complete Profile.
  3. Doctor & Clinic Gateway: Active Doctor landing, Doctor Selection, QR Scan & Manual Clinic Code.
  4. Booking Flow: Service selection, Doctor/Branch selection, Calendar date picker, Time slot allocation, Home Visit vs Clinic Visit.
  5. Payment & Checkout: Cash vs Paymob integration, Transaction confirmation, Booking success.
  6. Post-Booking & Profile: Appointment Details, Live Queue Tracker, Reschedule/Cancel, Patient Profile, Medical Records, Prescriptions.
- **Zero Physical Device Interaction**: Verification strictly executed on developer environment (Laravel Pest/PHPUnit HTTP tests, Node.js E2E test scripts, local database fixtures).

---

## 2. Capability Map

| Module | Route / Component | Primary Actions & Invariants |
| :--- | :--- | :--- |
| **Header Cleanliness** | `preauth-header`, `header`, `inner-header` | `showThemeToggle="false"`, `showLanguageSwitcher="false"` by default. No floating switches in header. |
| **Auth: Preferences** | `/mobile/preferences` | Select Arabic/English, Light/Dark, persists in localStorage/session, redirects to next flow. |
| **Auth: Login** | `/mobile/login` | Phone & Password validation, phone prefill logic, remember me, error handling, redirect to active doctor/workspaces. |
| **Auth: OTP** | `/mobile/login-otp` | 4-digit OTP inputs, auto-advance, resend countdown timer, verification endpoint. |
| **Auth: Forgot/New PW** | `/mobile/forgot-password`, `/mobile/new-password` | Phone verification, password strength meter, password match validation. |
| **Auth: Register** | `/mobile/register`, `/mobile/complete-profile` | Patient registration, medical profile (blood type, chronic diseases, emergency contacts). |
| **Doctor/Workspace Gateway** | `/mobile/choose-doctor`, `/mobile/active-doctor`, `/mobile/scan-qr` | Scan QR camera stream, manual clinic code input, doctor cards, specialty display. |
| **Booking Flow** | `/mobile/booking`, `/mobile/booking/slots`, `/mobile/booking/home-visit` | Service cards, calendar dates, dynamic slot generation, branch selection. |
| **Payment Flow** | `/mobile/booking/payment`, `/mobile/booking/paymob/initiate` | Cash on arrival vs Paymob card/wallet, payment confirmation. |
| **Queue & Success** | `/mobile/booking/success`, `/mobile/booking/queue-tracker`, `/mobile/booking/appointment-details` | Booking summary, live ticket number, estimated wait time, reschedule & cancel actions. |
| **Profile & Records** | `/mobile/profile`, `/mobile/profile/prescriptions`, `/mobile/profile/medical-history` | View records, download prescriptions, switch clinics, clear cache on logout. |

---

## 3. Boundary & Error Conditions
1. Unauthenticated access to protected routes (`/mobile/home`, `/mobile/profile`) properly redirects or resolves patient context.
2. Translation keys (`mobile.*`) must resolve completely in both Arabic and English without raw string leaks.
3. Phone number normalization must support standard Egyptian mobile format (`01xxxxxxxxx` / `+201xxxxxxxxx`).
4. Session cleanup on logout must purge both PHP session and client-side `sessionStorage` (`saved_phone`, `patient_token`).

---

## 4. Test Verification Plan
- **Unit/Feature Tests**: Fix the 9 failing Pest test cases (`MobileWelcomeFlowTest`, `MobileI18nTest`, `MobileVideoCallTest`, `MobileUiKitTest`).
- **Comprehensive Mobile Journey Test**: Add dedicated Feature Test `Tests\Feature\MobileFullJourneyTest` asserting every step, status code, form validation, and header hygiene.
- **Node Contract Runner**: Execute comprehensive Node.js simulated HTTP test against running local backend verifying all JSON APIs and HTML routes.
