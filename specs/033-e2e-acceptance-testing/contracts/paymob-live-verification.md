# Contract: Paymob Live Verification (Phase 4)

Preconditions (all currently missing on the production server):
1. A `clinic_payment_gateway` row per doctor account (server clinic ids 1 and 2)
   bound to the correct `clinic_staff_id`.
2. Sandbox keys stored server-side (`sandbox_api_key`, `sandbox_secret_key`,
   `sandbox_public_key`, `sandbox_hmac_secret`) — from
   `storage/app/private/paymob-doctor-accounts.local.json`, never pasted in chat.
3. Integration `6076917` recorded in the correct method column (card per the
   user's note), plus the clinic-2 integration id once confirmed.
4. `APP_URL=https://dlinic.tech` in the server `.env` and callback URLs left
   pointing at `.../webhook/clinic/{id}` and `.../response/clinic/{id}`.
5. If Cloudflare fronts the domain: `POST /api/v1/payments/paymob/*` and
   `/api/v1/billing/paymob/*` must bypass bot challenge.

Flow (per method, card first):
1. Run the in-app **Sandbox Verification** flow → row must reach
   `sandbox_verified` with the method still `enabled=false`.
2. Probe `POST /api/v1/payments/paymob/webhook/clinic/{id}` with a junk
   payload → expect **403 HMAC failure** (proves the integration is now
   recognized; today it returns 404 "unbound integration").
3. Perform a real sandbox checkout with the Paymob test card → expect browser
   redirect to the response URL and a genuine signed webhook → payment flips
   `pending → paid`, appointment confirms, invoice settles.
4. Only after step 3 passes may the method be `enabled=true`.
5. Capture evidence (redacted): webhook HMAC verification log line, payment
   state transition, response-URL screenshot. No secrets in evidence.

Gate: platform billing webhooks (`/api/v1/billing/paymob/webhook`) are out of
scope for this round and remain simulated (platform gateway is a separate
account).
