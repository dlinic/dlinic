# Contract: Acceptance Scenarios (Round 4)

Scenario rows are the unit of sign-off. Source section names follow the
six-section matrix in `archive/emulator/android-app-audit/PLAN.md` and the
existing evidence templates.

| # | Scenario | Env(s) | Must assert |
|---|---|---|---|
| S1 | Onboarding + workspace selection (clinic switch, suspended-clinic block) | dusk, emulator, device, prod | RTL renders, clinic count banner, suspended clinic rejected |
| S2 | Patient register/login (OTP) + profile completion | dusk, emulator, device, prod | OTP consumed once; wrong OTP rejected; session persists |
| S3 | Booking journey: doctor → service → slot → confirm | dusk, emulator, device, prod | slot locks (no double-booking), payment deadline shown in Arabic |
| S4 | Payment lifecycle | dusk, emulator, device (simulated webhook); **prod (real Paymob sandbox)** | invoice `pending → paid`, appointment confirmed, HMAC verified |
| S5 | Chat + telehealth (text, media, video-call join) | dusk, emulator, device | messages bounded, camera/mic prompt on device only |
| S6 | Doctor admin hub: appointments, prescriptions, revenue | dusk, emulator, device | staff permission boundaries (403/404), revenue single hydration |
| S7 | Notifications (FCM) | device, prod | real push delivery to the controlled test device |
| S8 | Security boundaries (IDOR cross-clinic, tenant isolation) | dusk, emulator, device, prod | 403/404 for foreign resources; no leakage |
| S9 | Paymob gateway configuration + sandbox verification | prod | gateway `unconfigured → sandbox_verified`; methods stay disabled until checkout+webhook pass |
| S10 | Release smoke (cold start, login persistence, back/foreground, restart) | device, prod | matches `specs/032` physical-phone rows |

Per-row output: `pass | fail | waived` with screenshot + log paths. A `fail`
anywhere blocks the phase gate (Constitution VII).
