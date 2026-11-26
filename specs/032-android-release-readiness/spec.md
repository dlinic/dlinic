# Feature Specification: MyClinic Android Release Readiness

**Feature Branch**: `saber`

**Created**: 2026-11-21

**Status**: Approved for implementation. Production sign-off remains blocked pending release evidence.

**Input**: Complete the Android release audit and remediation for all six patient and doctor sections. Verify current backend data, isolated doctor-owned Paymob Sandbox accounts, and the exact release candidate on the user's physical Android phone. Emulator runs may support automated development checks but do not satisfy final device acceptance.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Open the correct clinic workspace (Priority: P1)

Patients and doctors sign in and reach the home or dashboard for their active clinic, branch, and role. The app shows the active account, clinic information, and role-appropriate navigation.

**Why this priority**: A patient or doctor must be able to identify the active workspace before viewing records or taking an action.

**Independent Test**: Onboard or sign in as all eight cohort members across both clinics, switch accounts and roles on the same installation, and verify identities, home content, and session behavior.

**Acceptance Scenarios**:

1. **Given** the two clinic cohorts are configured, **when** each doctor and each of the six patients signs in, **then** the available workspace, specialty, branch, identity, home content, and navigation match that account's access.
2. **Given** a populated session, **when** the user signs out, the session expires, or an authorized account or workspace switch occurs, **then** protected screens and previously displayed private data stop being accessible to the next context.
3. **Given** a first launch or missing backend data, **when** a user opens onboarding, sign-in, or home, **then** the app shows the correct onboarding, empty, loading, or recoverable error state in Arabic.

### User Story 2 - Book and pay for the selected doctor's appointment (Priority: P1)

Patients book an available appointment with the correct doctor and branch, then complete online checkout through that doctor's own Paymob Sandbox account. Eligible cash bookings display an accurate unpaid or cash-due status.

**Why this priority**: A patient must know what they booked and whether payment was recorded against the correct appointment.

**Independent Test**: For each doctor, use distinct patient bookings to confirm genuine Sandbox success, a declined or cancelled attempt, and an authorized retry or cash booking where offered. Verify the booking and payment status shown to the patient against the official provider result and the server's records.

**Acceptance Scenarios**:

1. **Given** an available slot and a configured doctor-owned Sandbox account, **when** a patient chooses a slot and pays the quoted price and currency, **then** the provider identifies the selected doctor's account and the app eventually displays exactly one correctly paid booking after an authenticated provider confirmation.
2. **Given** a declined, cancelled, timed-out, or interrupted attempt, **when** the user returns or retries, **then** the app displays the authoritative pending or unpaid state and permits recovery without a duplicate booking or charge. A browser or app return alone cannot mark a payment as paid.
3. **Given** a verified confirmation for a payment, **when** it is delivered repeatedly, concurrently, or followed by an outdated status notification, **then** the booking and financial effects are recorded once and the confirmed state remains consistent.
4. **Given** an unauthenticated event or a mismatch in the account, booking, amount, or currency, **when** a payment update is received, **then** the booking, payment status, and balances are protected from unauthorized change.
5. **Given** missing, invalid, or inactive credentials for the selected doctor, **when** a patient reaches online checkout, **then** checkout shows an actionable unavailable state and records zero provider charges or paid bookings.
6. **Given** a slot is unavailable or claimed concurrently, **when** a patient submits the booking, **then** the app offers recovery and the slot retains only its valid reservation.
7. **Given** a doctor has verified Card, Wallet, and Paymob Cash integrations, **when** patients discover or use online methods, **then** only that doctor's enabled and verified methods appear and each starts a Sandbox checkout through its own integration ID. Clinic cash-on-arrival is clearly labeled separately; disabling one method affects new discovery and checkout only, not an existing attempt.
8. **Given** Paymob's optional callback fields are blank, **when** an operator tests an integration or creates a short-lived Sandbox checkout, **then** the flow does not inject a fabricated callback or charge a card. Final settlement approval remains blocked until the generated HTTPS callback URLs are registered and genuine callback/reconciliation evidence is verified.

### User Story 3 - Keep medical and operational data within authorized relationships (Priority: P1)

Patients see the medical records they are entitled to access. Each doctor manages only appointments, queue entries, patients, records, and clinic operations within their authorized assignment.

**Why this priority**: Access to a screen, link, record reference, or previous session must never expose someone else's private or clinical data.

**Independent Test**: Use distinct persisted records and operational data for both cohorts. Check authorized reading and writing, then verify authorization outcomes for wrong-role, same-clinic wrong-patient, and cross-clinic access.

**Acceptance Scenarios**:

1. **Given** each cohort has distinct records, **when** its patients open medical history, prescriptions, lab reports, or other supported record views, **then** the app shows only authorized records. Missing records produce a localized empty state.
2. **Given** eligible appointments and patients, **when** each doctor opens the dashboard, schedule, queue, or patient directory and completes a supported workflow, **then** the visible updates persist and match that doctor's authorized workload.
3. **Given** a requester outside the applicable role, clinic, branch, ownership, or clinician-patient permission, **when** a protected read or write is requested, **then** access is denied without private data or state changes. This applies to lists and summaries as well as individual records.

### User Story 4 - Chat and shop in the selected clinic (Priority: P1)

Patients and doctors exchange messages within an authorized conversation. Patients browse the active clinic's catalogue and use its cart and order flows. Doctors see the clinic store controls and order information their role actually permits.

**Why this priority**: Messages, orders, prices, and availability must stay tied to the right clinic and account.

**Independent Test**: In both clinics, exchange messages between an authorized doctor and patient, reopen the conversation from both accounts, complete a store journey, and verify the corresponding persisted state and access boundaries.

**Acceptance Scenarios**:

1. **Given** an authorized doctor-patient conversation, **when** either participant sends a message, **then** both see the message in the correct conversation after reload or reconnect. Existing attachment and telehealth entry points honor the same permissions.
2. **Given** two distinct clinic catalogues, **when** a patient views an item, updates the cart, and places an available order, **then** the catalogue, price, availability, totals, and order status reflect the active clinic and persist after reopening.
3. **Given** an empty catalogue, unavailable item, or interrupted send or checkout, **when** the user opens or retries the action, **then** the app shows accurate Arabic feedback and maintains one valid result per intended action.

### User Story 5 - Approve the release from verifiable evidence (Priority: P1)

The release reviewer can trace every in-scope workflow to a pass, fail, or blocked result and make a sign-off decision for the exact Android build under review.

**Why this priority**: Local functional checks alone cannot establish whether provider payments or Android behavior are ready.

**Independent Test**: Review the backend and UI gate reports, the candidate build/install record, and the exact candidate's physical-phone and provider results. Check that production sign-off is blocked when any required item is missing or fails.

**Acceptance Scenarios**:

1. **Given** the backend or pre-build UI gate is failing or lacks required evidence, **when** the final Android build or installation is requested, **then** the action is withheld and the report identifies the unmet gate.
2. **Given** both pre-build gates pass, **when** the final candidate is built and installed on the user's physical Android phone, **then** the release report binds its version, signer, and artifact identity to that phone's six-section runs, both provider accounts' results, Arabic screenshots, and performance measurements.
3. **Given** Farida's dedicated credentials, proof of secure server-side storage, candidate phone results, or genuine Paymob Sandbox results for either doctor are missing or fail, **when** release readiness is reviewed, **then** the production decision is explicitly **BLOCKED** with the specific missing or failed evidence.

### Edge Cases

- A cold start or expired session occurs during navigation, a refresh, or a return from Paymob. Reauthenticate as required and recover only the authorized appointment, order, or conversation state.
- Paymob confirmation arrives after a timeout, before the app returns, or after a duplicate delivery. The authenticated confirmation has one financial effect and the displayed state converges on it.
- Credential values are missing, disabled, assigned to the wrong doctor, or unsuitable for Sandbox. Online checkout stays unavailable for that doctor without using another credential set.
- Card, Wallet, Paymob Cash, and clinic cash-on-arrival are distinct choices. A Paymob Cash integration must never be represented as clinic cash due, and the absence of callback registration must not be mistaken for a successful settlement test.
- Cart quantity changes after catalogue stock or pricing changes, a booking slot is no longer available, or a chat send is interrupted. Show the current state and a way to recover.
- The phone loses network access during a read, booking, checkout, medical update, chat send, or order submission. Show an honest pending or unavailable state, preserve only safe retry references, and converge on the server's persisted result after reconnect without duplicate writes or false success.
- A role changes or another patient signs in on the same physical phone after opening private screens. Back navigation, cached content, and app restart cannot expose the prior account's data.
- Installing or updating a candidate must preserve unrelated phone data. Never uninstall the existing app or clear device/application data as part of acceptance; stop and record a blocker if a safe, signature-compatible update is not possible.
- Payment acceptance uses Paymob Sandbox only and must not create a real-money charge.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001** — Audit and fix the six Android sections in the scope table for both roles. Map each reachable screen and supported action to an acceptance result, report role-excluded actions with the expected denial, and close and recheck release-gating defects.
- **FR-002** — All six sections MUST use current, authorized backend records for identities, clinics, branches, specialties, schedules, prices, appointment and payment state, clinical data, chat, products, orders, and dashboard figures. Missing or failed data MUST show an honest localized state. Existing user-interface copy and neutral loading indicators may remain static.
- **FR-003** — Validate two distinct doctors, Dr. Yassin and Dr. Farida, with different clinics, branches, specialties, and Paymob Sandbox accounts. Each doctor MUST have a separate cohort of three unique patient accounts, for six patients total, with distinct persisted booking, record, chat, and store data suitable for the audited journeys.
- **FR-004** — Support currently offered booking and cash workflows using authoritative doctor, clinic, branch, slot, amount, and currency. Booking state MUST remain correct when a slot is taken, a booking submission repeats, or checkout is interrupted.
- **FR-005** — Online doctor checkout MUST use genuine Paymob Sandbox sessions through the selected doctor's verified Card, Wallet, or provider-confirmed `CASH` integration ID. The app MUST expose only that doctor's enabled and verified methods, and must allow the authorized operator to enable or disable each method independently. The exact Paymob type represented by `CASH` MUST be verified from that account; it MUST NOT be assumed to mean Kiosk or clinic cash-on-arrival. Clinic cash-on-arrival remains a separately labeled clinic workflow. Mock and simulated payment flows, Moyasar, shared clinic credentials, platform or `.env` fallback credentials, and cross-doctor credential reuse are prohibited for these Android journeys. Missing, invalid, or Sandbox-unsupported credentials MUST make the affected online method unavailable for that doctor.
- **FR-006** — Authorized operators MUST provision each doctor's own Sandbox credentials and exact verified Card, Wallet, and provider-confirmed `CASH` integration IDs into the trusted server-side database through a restricted write-only workflow. API and HMAC secrets MUST be encrypted at rest; only authorized server-side operations may decrypt or use them. Runtime doctor checkout MUST read the selected doctor's database record and MUST NOT inherit payment credentials from `.env`, platform, clinic, or another doctor. Credentials and decryption material MUST be absent from Android artifacts, device storage, client responses, source-controlled configuration, logs, screenshots, and release reports. Evidence MUST establish account separation, encryption, restricted access, method verification and server use, with account references redacted. A Paymob API-key authentication response alone MUST NOT verify an integration or permit activation; verify each enabled integration with a short-lived Sandbox order and payment-key request, without charging a payment, and discard the generated token. If Paymob does not support a genuine Sandbox settlement for `CASH`, keep that method disabled and report its settlement test as blocked.
- **FR-007** — The system MUST generate separate copyable Paymob Processed (POST) and Response (GET) callback URLs for each doctor-owned integration ID using the approved public HTTPS origin. Operators may initially leave Paymob's optional callback fields blank; connection checks and short-lived checkout creation MUST still work without fabricating or sending callback URLs. Production approval MUST remain blocked until every enabled integration's callbacks are registered and genuine callback delivery is correlated to the server attempt. Paymob webhooks MUST be authenticated and matched to the trusted payment's account, doctor, clinic, integration, booking or order, amount, and currency before a successful state is recorded. Authoritative server-side reconciliation MUST apply the same matching rules. Rejected, duplicated, concurrent, and out-of-order events MUST not change business state or repeat financial effects.
- **FR-008** — Enforce object-level authorization (IDOR protection) on the server for protected lists, reads, changes, and associated files. Verify isolation for wrong roles, different patients in the same clinic, and the two clinics and branches using the applicable relationship rules. Denied operations MUST return an access-denied or unavailable result with zero private data disclosure or unauthorized change.
- **FR-009** — Medical records, dashboard and queue actions, chat, and store transactions MUST persist under the correct account and clinic relationship. After navigating away, reconnecting, or reopening the app, authorized users MUST see the resulting state and unrelated cohorts MUST remain unaffected.
- **FR-010** — All audited screens and their error and empty states MUST support Arabic RTL. Verify reading order, navigation direction, alignment, input and keyboard behavior, mixed-direction dates and monetary values, and readable controls without clipping or horizontal overflow on the user's physical Android phone.
- **FR-011** — Collect cold and warm navigation timing, critical workflow response times, and memory and stability results for both roles under a recorded workload on the physical phone. Repeat comparable runs against the same server, phone, and network configuration so the performance thresholds in SC-005 can be assessed.
- **FR-012** — The backend gate MUST pass all targeted automated happy-path, negative, payment-integrity, and authorization checks. The pre-build UI gate MUST check the six-section role matrix against the trusted backend using an available pre-build UI environment. Browser results are supporting pre-build evidence only and MUST NOT substitute for final NativePHP app testing on the physical phone. Both gates MUST pass before building or installing the final Android candidate.
- **FR-013** — The exact final signed candidate MUST be verified on the user's physical Android phone for installation or safe in-place update, first launch, sign-in and sign-out, workspace changes, back navigation, background and foreground transitions, app relaunch, network recovery, provider handoff and return, RTL, and performance. Record the phone model, Android version, app/WebView versions, package version, signer and artifact hash. Do not uninstall or clear existing app/device data; if the candidate cannot be installed safely, mark this gate **BLOCKED**. Genuine provider evidence for both doctors MUST correlate a redacted account and provider transaction reference with the resulting booking or order and server-side state. No production charge is permitted.
- **FR-014** — Record a pass, fail, or blocked result for each applicable scenario, with the candidate identity, environment, tested role and cohort, expected and observed outcome, and a sanitized evidence reference. Production sign-off MUST remain **BLOCKED** whenever a release gate fails or required evidence is absent, including Farida's dedicated Sandbox credentials, secure server-side credential storage, candidate physical-phone evidence, and genuine provider evidence for either doctor.
- **FR-015** — Keep release work local, preserve all unrelated worktree changes, and leave Git commits and pushes outside the scope of this work.
- **FR-016** — Every actionable screen in the six sections MUST be usable with Android accessibility services on the physical phone. Verify meaningful accessible names for controls, logical TalkBack focus order, readable status/error announcements, keyboard traversal where applicable, and touch targets that do not overlap. Missing accessibility support MUST be recorded as a defect rather than inferred from visual screenshots.

| Android section | Patient acceptance scope | Doctor acceptance scope |
| --- | --- | --- |
| 1. Onboarding, authentication, and workspace | Language, onboarding, clinic selection, sign-in, and current clinic home | Doctor sign-in, authorized workspace, and clinic context |
| 2. Booking and payment | Doctor, service, branch, slot, booking, checkout, and status | Own availability, bookings, and authorized payment visibility |
| 3. Medical records | Own history, prescriptions, reports, and permitted records | Authorized patient records, clinical updates, and issuer attribution |
| 4. Telehealth and chat | Eligible conversations, message persistence, and supported telehealth entry points | Assigned conversations, replies, and supported consultation entry points |
| 5. Clinic store and orders | Active catalogue, product details, cart, checkout, and order status | Supported catalogue and order views or controls within granted permissions |
| 6. Doctor dashboard and operations | Patient navigation and denial of doctor-only pages and actions | Dashboard, queue, schedule, patient directory, and supported clinic operations |

### Key Entities *(include if feature involves data)*

- **Clinic, branch, and specialty** — Define the context of a doctor's services and of the active workspace.
- **Doctor and patient** — Authenticated identities linked through eligible bookings, clinical records, and conversations.
- **Appointment and payment** — Link the selected service, doctor, clinic and branch to a patient, authoritative amount and currency, and financial status.
- **Doctor payment account and provider event** — A doctor's distinct Sandbox configuration and the provider's evidence of a payment outcome.
- **Clinical record and conversation** — Private information accessible only through the corresponding permissions and relationships.
- **Catalogue, cart, and order** — Clinic-owned inventory and the patient's selection and order state.
- **Release candidate and verification result** — The versioned artifact, environments, scenario outcomes, and sign-off evidence.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001** — All six sections have a recorded outcome for both roles on the exact candidate NativePHP app installed on the physical phone. All applicable cases pass, including the expected result for role-restricted workflows. The eight-account cohort verifies two doctors across different clinics, branches, and specialties and six unique patients, three per doctor.
- **SC-002** — For both doctors, Card and Wallet Test integrations and the exact provider-confirmed `CASH` integration are independently verified. Each enabled Sandbox-capable method creates a session tied to its own integration ID and has a genuine successful and an unsuccessful/interrupted Sandbox attempt with matching provider evidence; enable/disable behavior is verified independently per doctor and method. Do not claim `CASH` settlement acceptance unless Paymob confirms that exact channel is Sandbox-settleable and genuine evidence exists; otherwise keep it disabled and record the provider limitation as **BLOCKED**. Clinic cash-on-arrival is tested separately. Every required invalid, replayed, mismatched, or out-of-order payment scenario leaves booking and financial state as expected, with zero duplicate charges or credits and no real-money charge.
- **SC-003** — All isolation checks pass with zero unauthorized reads or changes, including same-clinic patient separation, cross-clinic access, and wrong-role access. All successful writes in the representative booking, medical record, chat, store, and dashboard journeys remain visible to the correct users after reopening.
- **SC-004** — Every audited screen and exercised empty or error state passes Arabic RTL and accessibility review on the physical phone, including TalkBack labels/focus order and keyboard operation for applicable forms. Both role journeys complete on the exact candidate with zero crashes, unresponsive states, or fatal UI errors.
- **SC-005** — Per role, with at least 20 samples in each timing class under the recorded test conditions, 95% of warm main-tab switches display the destination within 200 ms and 95% of cold in-app screen opens reach usable content within 3 seconds. Report provider wait time separately. After three repetitions of the same journey through all six sections, total app memory grows by less than 75 MB from the warmed baseline.
- **SC-006** — Both pre-build gates have complete passing evidence before the recorded build and install times. Every required release case has a result tied to the candidate, and the release decision is **BLOCKED** in each scenario where required evidence is missing or a gate fails.

## Assumptions

- The existing sign-off inventory identifies Dr. Yassin and Dr. Farida as the two validation doctors. The cohorts use authorized, non-production identities and backend records. Individual screen fixtures and payment simulations are excluded from sign-off evidence.
- Existing roles, screen inventory, and supported actions define the audit scope. The project continues to distinguish legitimate cash workflows from online checkout. New store payment methods, new clinical features, and broader web or admin releases are outside this Android audit.
- The pre-build UI gate may use an existing development runtime against the trusted backend. Final device evidence must come from the exact signed candidate installed on the user's physical Android phone after that gate. A compatible update path must preserve existing app and phone data; no uninstall or data clear is allowed.
- The 200 ms warm target and 75 MB total memory budget carry forward existing project checks. The 3-second cold-screen target, sample counts, and repeat count are spec defaults for a reproducible gate. Cold timing covers usable in-app screens, with provider-hosted waiting reported independently.
- Provisioning depends on authorized access to Paymob Sandbox for both doctors and to the trusted server-side database. Candidate verification depends on the user's physical Android phone being connected and able to reach the trusted backend and Paymob Sandbox. The existing report records simulated payment and no external Paymob verification. [Existing Android evidence](../../tests/evidence/android-environment.json)
