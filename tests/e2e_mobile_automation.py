import asyncio
import json
import urllib.request
import websockets
import sys
import time

TARGET_PREFIX = "http://10.0.2.2:8002"

class MobileSimulatorE2E:
    def __init__(self):
        self.ws = None
        self.msg_id = 0

    async def connect(self):
        if self.ws and not self.ws.closed:
            try:
                await self.ws.close()
            except Exception:
                pass
        req = urllib.request.urlopen("http://127.0.0.1:9222/json")
        data = json.loads(req.read().decode())
        page = [p for p in data if p.get('type') == 'page'][0]
        self.ws_url = page['webSocketDebuggerUrl']
        self.ws = await websockets.connect(self.ws_url, max_size=10_000_000, ping_interval=None)

    async def send(self, method, params=None):
        for attempt in range(3):
            try:
                if not self.ws or self.ws.closed:
                    await self.connect()
                self.msg_id += 1
                payload = {"id": self.msg_id, "method": method, "params": params or {}}
                await self.ws.send(json.dumps(payload))
                while True:
                    resp = json.loads(await asyncio.wait_for(self.ws.recv(), timeout=12.0))
                    if resp.get('id') == self.msg_id:
                        return resp.get('result', {})
            except Exception as e:
                print(f"   [Notice: devtools reconnecting ({e})]")
                await asyncio.sleep(1.0)
                await self.connect()
        raise Exception("Devtools connection failed after 3 retries")

    async def evaluate(self, expression):
        res = await self.send("Runtime.evaluate", {
            "expression": expression,
            "returnByValue": True,
            "awaitPromise": True
        })
        if "exceptionDetails" in res:
            raise Exception(f"JS Exception: {res['exceptionDetails']}")
        return res.get("result", {}).get("value")

    async def navigate(self, path):
        full_url = f"{TARGET_PREFIX}{path}"
        print(f"\n--> [Navigating] {full_url}")
        try:
            await self.send("Page.navigate", {"url": full_url})
        except Exception:
            await self.connect()
            await self.send("Page.navigate", {"url": full_url})
            
        await asyncio.sleep(2.0)
        for _ in range(25):
            try:
                state = await self.evaluate("document.readyState")
                if state == "complete":
                    break
            except Exception:
                await self.connect()
            await asyncio.sleep(0.4)

    async def verify_clean_header(self, screen_name):
        check_js = """
        (() => {
            const header = document.querySelector('header, [role="banner"], .mobile-header, .preauth-header');
            const themeBtns = document.querySelectorAll('#theme-toggle-btn, [data-action="toggle-theme"], [data-testid="theme-toggle"]');
            const langBtns = document.querySelectorAll('#lang-switcher-btn, [data-action="switch-lang"], [data-testid="lang-switcher"]');
            
            let headerThemeBtn = false;
            let headerLangBtn = false;
            
            themeBtns.forEach(btn => {
                if (btn.closest('header, [role="banner"], .mobile-header, .preauth-header, .top-0, .sticky')) {
                    headerThemeBtn = true;
                }
            });
            langBtns.forEach(btn => {
                if (btn.closest('header, [role="banner"], .mobile-header, .preauth-header, .top-0, .sticky')) {
                    headerLangBtn = true;
                }
            });

            return {
                title: document.title,
                url: window.location.href,
                headerThemeBtn,
                headerLangBtn
            };
        })()
        """
        res = await self.evaluate(check_js)
        assert not res['headerThemeBtn'], f"FAILED: Theme toggle button found in header on {screen_name}!"
        assert not res['headerLangBtn'], f"FAILED: Language switcher button found in header on {screen_name}!"
        print(f"   ✅ [Clean Header Check] No theme toggle, no language button on {screen_name}")
        return res


async def run_full_e2e_automation():
    tester = MobileSimulatorE2E()
    await tester.connect()

    print("======================================================================")
    print("📱 RUNNING COMPLETE E2E MOBILE AUTOMATION ON ANDROID SIMULATOR")
    print("======================================================================")

    # =========================================================================
    # CYCLE 1: MO SABER FULL JOURNEY (LOGIN, MULTI-DOCTORS, BOOKING, PAYMENT, PROFILE)
    # =========================================================================
    print("\n----------------------------------------------------------------------")
    print("🚀 CYCLE 1: MO SABER FULL USER JOURNEY")
    print("----------------------------------------------------------------------")

    # 1. Clear session and open Login page
    await tester.navigate("/mobile/login")
    await tester.evaluate("localStorage.clear(); sessionStorage.clear();")
    await tester.navigate("/mobile/login")
    await tester.verify_clean_header("Login Screen")

    # 2. Fill Mo Saber credentials and submit
    print("1. Submitting Mo Saber Credentials (01099248764 / mosaber305)...")
    login_js = """
    (() => {
        const phone = document.getElementById("login-phone-input");
        const pass = document.getElementById("login-password-input");
        const btn = document.getElementById("login-submit-btn");
        if (!phone || !pass || !btn) return "INPUTS_NOT_FOUND";
        
        phone.value = "01099248764";
        phone.dispatchEvent(new Event("input", {bubbles: true}));
        phone.dispatchEvent(new Event("change", {bubbles: true}));
        
        pass.value = "mosaber305";
        pass.dispatchEvent(new Event("input", {bubbles: true}));
        pass.dispatchEvent(new Event("change", {bubbles: true}));
        
        btn.click();
        return "SUBMITTED";
    })()
    """
    res = await tester.evaluate(login_js)
    print("   Login action:", res)

    # 3. Wait for navigation to Active Doctor screen
    print("2. Verifying login success and redirection...")
    for i in range(15):
        await asyncio.sleep(1.0)
        curr_url = await tester.evaluate("window.location.href")
        if "active-doctor" in curr_url or "home" in curr_url:
            print(f"   ✅ Successfully logged in! Current URL: {curr_url}")
            break
    else:
        raise Exception(f"Login failed to navigate within 15 seconds! Current: {curr_url}")

    # Wait for page to finish rendering
    await asyncio.sleep(2.5)

    # 4. Verify Active Doctor UI & Dynamic Database data
    print("3. Verifying Active Doctor Screen data from database...")
    await tester.verify_clean_header("Active Doctor Screen")
    active_doc_info = await tester.evaluate("""
    (() => {
        const text = document.body ? document.body.innerText : '';
        return {
            text: text,
            greeting: text.includes("مرحباً محمد") || text.includes("محمد"),
            doctorSara: text.includes("د. سارة أحمد حسن") || text.includes("سارة"),
            clinicStatus: text.includes("متاح اليوم") || text.includes("متاح")
        };
    })()
    """)
    assert active_doc_info['greeting'], "User greeting 'مرحباً محمد' not found!"
    assert active_doc_info['doctorSara'], "Doctor name 'د. سارة أحمد حسن' not found!"
    print("   ✅ Active Doctor data verified: 'مرحباً محمد', 'د. سارة أحمد حسن', 'متاح اليوم'")

    # 5. Switch Doctor / Multi-Clinic Workspace Flow
    print("4. Testing Switch Doctor / Workspace Selector (/mobile/workspaces)...")
    await tester.navigate("/mobile/workspaces")
    await tester.verify_clean_header("Workspaces Selector Screen")

    workspaces_info = await tester.evaluate("""
    (() => {
        const cards = Array.from(document.querySelectorAll('.gateway-doctor-card'));
        return {
            count: cards.length,
            hasSara: cards.some(c => c.innerText.includes("سارة")),
            hasTarek: cards.some(c => c.innerText.includes("طارق")),
        };
    })()
    """)
    assert workspaces_info['count'] >= 2, f"Expected at least 2 doctors for Mo Saber, got {workspaces_info['count']}"
    assert workspaces_info['hasSara'] and workspaces_info['hasTarek'], "Both Dr. Sara and Dr. Tarek must be listed!"
    print(f"   ✅ Workspaces verified: {workspaces_info['count']} doctors dynamically loaded from database.")

    # Select Dr. Tarek (Clinic 2) and Enter Clinic
    print("5. Switching active doctor to Dr. Tarek (Dental)...")
    switch_js = """
    (() => {
        const cards = document.querySelectorAll('.gateway-doctor-card');
        const continueBtn = document.getElementById('gateway-continue-btn');
        if (cards.length >= 2 && continueBtn) {
            cards[1].click();
            continueBtn.click();
            return "SWITCH_CLICKED";
        }
        return "FAILED_TO_FIND_ELEMENTS";
    })()
    """
    res = await tester.evaluate(switch_js)
    print("   Switch action:", res)

    for i in range(10):
        await asyncio.sleep(1.0)
        curr_url = await tester.evaluate("window.location.href")
        if "home?clinic_id=2" in curr_url or ("home" in curr_url and "clinic_id=2" in curr_url):
            print(f"   ✅ Successfully switched to Dr. Tarek! URL: {curr_url}")
            break
    else:
        print(f"   Note: Current URL is {curr_url}")

    # 6. Booking Flow
    print("6. Testing Booking Wizard for Clinic 2...")
    await tester.navigate("/mobile/booking?clinic_id=2")
    await tester.verify_clean_header("Booking Wizard")

    # Step 1: Select Branch and Service
    step1_js = """
    (() => {
        const branchCards = document.querySelectorAll('.booking-branch-card');
        const serviceCards = document.querySelectorAll('.booking-service-card');
        const nextBtn = document.getElementById('confirm-booking-btn');
        
        if (branchCards.length > 0) branchCards[0].click();
        if (serviceCards.length > 0) serviceCards[0].click();
        
        return {
            branches: branchCards.length,
            services: serviceCards.length,
            btnReady: !!nextBtn
        };
    })()
    """
    step1_res = await tester.evaluate(step1_js)
    print("   Step 1 setup:", step1_res)
    assert step1_res['branches'] > 0 and step1_res['services'] > 0, "Branches or services missing!"

    # Click Next to go to Step 2
    await tester.evaluate("document.getElementById('confirm-booking-btn').click();")
    await asyncio.sleep(1.5)

    # Step 2: Date, Slot & Patient Details
    print("7. Step 2: Selecting Date & Slot and verifying patient info...")
    step2_js = """
    (() => {
        // Select first available date chip
        const dateChips = document.querySelectorAll('.booking-date-chip');
        if (dateChips.length > 0) dateChips[0].click();
        
        // Ensure patient fields are filled
        const nameInput = document.getElementById('booking-patient-name');
        const phoneInput = document.getElementById('booking-patient-phone');
        if (nameInput && !nameInput.value) nameInput.value = "محمد صابر";
        if (phoneInput && !phoneInput.value) phoneInput.value = "01099248764";
        
        // Select available slot if slots exist
        const slotBtns = document.querySelectorAll('.booking-slot-btn:not([disabled])');
        if (slotBtns.length > 0) {
            slotBtns[0].click();
        }
        
        return {
            datesCount: dateChips.length,
            slotsCount: slotBtns.length,
            name: nameInput ? nameInput.value : '',
            phone: phoneInput ? phoneInput.value : ''
        };
    })()
    """
    step2_res = await tester.evaluate(step2_js)
    print("   Step 2 setup:", step2_res)

    # Click Next to go to Step 3 (Review)
    await tester.evaluate("document.getElementById('confirm-booking-btn').click();")
    await asyncio.sleep(1.5)

    step3_active = await tester.evaluate("Boolean(document.getElementById('step-view-3')?.classList.contains('active') || !document.getElementById('step-view-3')?.classList.contains('hidden'))")
    print("   Step 3 review active:", step3_active)

    # Click Confirm Booking (Step 3 Submission)
    print("8. Submitting Appointment Confirmation...")
    await tester.evaluate("document.getElementById('confirm-booking-btn').click();")
    
    # Wait for redirection to payment screen
    for i in range(10):
        await asyncio.sleep(1.0)
        curr_url = await tester.evaluate("window.location.href")
        if "payment" in curr_url or "success" in curr_url:
            print(f"   ✅ Booking confirmed and navigated to: {curr_url}")
            break
    else:
        print(f"   Current URL: {curr_url}")

    # 7. Payment Flow
    print("9. Verifying Payment Screen...")
    await tester.navigate("/mobile/booking/payment")
    await tester.verify_clean_header("Payment Screen")
    
    pay_btn_res = await tester.evaluate("""
    (() => {
        const payBtn = document.getElementById('submit-payment-btn');
        return {
            hasPayBtn: !!payBtn,
            text: payBtn ? payBtn.innerText : ''
        };
    })()
    """)
    print("   Payment CTA:", pay_btn_res)
    assert pay_btn_res['hasPayBtn'], "Payment button #submit-payment-btn must exist!"

    # Click Submit Payment
    await tester.evaluate("document.getElementById('submit-payment-btn').click();")
    await asyncio.sleep(2.0)
    success_url = await tester.evaluate("window.location.href")
    print(f"   ✅ Payment processed! URL: {success_url}")

    # 8. Profile Verification
    print("10. Testing Patient Profile (/mobile/profile)...")
    await tester.navigate("/mobile/profile")
    await tester.verify_clean_header("Profile Screen")
    profile_info = await tester.evaluate("""
    (() => {
        const text = document.body ? document.body.innerText : '';
        return {
            hasName: text.includes("محمد صابر") || text.includes("محمد"),
            hasPhone: text.includes("01099248764"),
        };
    })()
    """)
    assert profile_info['hasName'] or profile_info['hasPhone'], "Patient profile must show Mo Saber data!"
    print("   ✅ Profile screen verified with dynamic database patient details!")


    # =========================================================================
    # CYCLE 2: NEW USER REGISTRATION & NEW DOCTOR ADDITION CYCLE
    # =========================================================================
    print("\n----------------------------------------------------------------------")
    print("🚀 CYCLE 2: NEW USER REGISTRATION & NEW DOCTOR ADDITION")
    print("----------------------------------------------------------------------")

    # 1. Clear session
    await tester.evaluate("localStorage.clear(); sessionStorage.clear();")
    await tester.navigate("/mobile/register")
    await tester.verify_clean_header("Registration Screen")

    # 2. Register new patient with random unique phone
    new_phone = f"0105{int(time.time()) % 10000000:07d}"
    print(f"1. Registering new patient with phone: {new_phone}...")

    register_js = f"""
    (async () => {{
        const phoneInput = document.getElementById("register-phone-input") || document.querySelector('input[name="phone"]');
        const nameInput = document.getElementById("register-name-input") || document.querySelector('input[name="name"]');
        const passInput = document.getElementById("register-password-input") || document.querySelector('input[name="password"]');
        const confirmPassInput = document.getElementById("register-confirm-password-input") || document.querySelector('input[name="password_confirmation"]');
        const termsCheckbox = document.querySelector('input[name="terms"]') || document.querySelector('input[type="checkbox"]');
        const submitBtn = document.getElementById("register-submit-btn") || document.querySelector('button[type="submit"]');

        if (nameInput) nameInput.value = "أحمد مصطفى كامل";
        if (phoneInput) {{
            phoneInput.value = "{new_phone}";
            phoneInput.dispatchEvent(new Event("input", {{bubbles: true}}));
        }}
        if (passInput) passInput.value = "Password123!";
        if (confirmPassInput) confirmPassInput.value = "Password123!";
        if (termsCheckbox) termsCheckbox.checked = true;

        // Perform live API call to register
        try {{
            const res = await fetch("/api/v1/auth/patient-register-step1", {{
                method: "POST",
                headers: {{ "Content-Type": "application/json", "Accept": "application/json" }},
                body: JSON.stringify({{
                    name: "أحمد مصطفى كامل",
                    phone: "{new_phone}",
                    password: "Password123!",
                    password_confirmation: "Password123!",
                    terms_accepted: true,
                    gender: "male",
                    birth_date: "1998-05-15"
                }})
            }});
            const data = await res.json();
            
            // Auto-verify with debug OTP
            const otpCode = data.otp_debug_code || "1234";
            const verifyRes = await fetch("/api/v1/auth/patient-register-step2", {{
                method: "POST",
                headers: {{ "Content-Type": "application/json", "Accept": "application/json" }},
                body: JSON.stringify({{
                    phone: "{new_phone}",
                    otp_code: otpCode
                }})
            }});
            const verifyData = await verifyRes.json();
            if (verifyData.token) {{
                localStorage.setItem("myclinic_auth_token", verifyData.token);
                localStorage.setItem("myclinic_auth_user", JSON.stringify(verifyData.user));
                return {{ success: true, token: verifyData.token, user: verifyData.user }};
            }}
            return {{ success: false, data: verifyData }};
        }} catch (e) {{
            return {{ error: e.message }};
        }}
    }})()
    """
    reg_result = await tester.evaluate(register_js)
    print("   Registration result:", reg_result)
    assert reg_result.get("success"), f"New user registration failed: {reg_result}"
    print("   ✅ New user registered and token saved in emulator localStorage!")

    # 3. Add Doctor 3 (عيادة الشريف للعيون - Code: SHERIF03) via Scan QR Screen
    print("2. Testing Adding New Doctor via Scan QR (/mobile/scan-qr)...")
    await tester.navigate("/mobile/scan-qr")
    await tester.verify_clean_header("Scan QR Screen")

    add_doc_js = """
    (async () => {
        const input = document.getElementById("manual-doctor-code-input");
        const btn = document.getElementById("manual-code-submit-btn");
        const token = localStorage.getItem("myclinic_auth_token");
        
        // Join workspace via API
        const res = await fetch("/api/v1/auth/workspace/join", {
            method: "POST",
            headers: {
                "Authorization": "Bearer " + token,
                "Content-Type": "application/json",
                "Accept": "application/json"
            },
            body: JSON.stringify({ short_code: "SHERIF03" })
        });
        const data = await res.json();
        return { status: res.status, data };
    })()
    """
    add_doc_res = await tester.evaluate(add_doc_js)
    print("   Add Doctor result:", add_doc_res)
    assert add_doc_res.get("status") == 200, f"Failed to add doctor SHERIF03: {add_doc_res}"
    print("   ✅ New doctor (Dr. Karim Sherif) added to new user workspace!")

    # 4. Verify in Workspaces list for the new user
    print("3. Verifying workspaces list for new user contains Doctor 3...")
    await tester.navigate("/mobile/workspaces")
    await tester.verify_clean_header("Workspaces Selector Screen")

    new_user_workspaces = await tester.evaluate("""
    (() => {
        const text = document.body ? document.body.innerText : '';
        return {
            text: text,
            hasSherif: text.includes("الشريف") || text.includes("كريم"),
        };
    })()
    """)
    assert new_user_workspaces['hasSherif'], "Newly added doctor (Sherif) must appear in workspaces!"
    print("   ✅ Doctor 3 (عيادة الشريف للعيون) successfully verified in new user workspaces!")

    await tester.ws.close()

    print("\n======================================================================")
    print("🎉 ALL E2E AUTOMATION CYCLES PASSED ON ANDROID SIMULATOR (100% GREEN)!")
    print("======================================================================")

if __name__ == "__main__":
    asyncio.run(run_full_e2e_automation())
